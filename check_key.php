<?php
// check_key.php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit();
}

if (!isset($_POST['key']) || !isset($_POST['username'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin']);
    exit();
}

$key = strtoupper(trim($_POST['key']));
$username = trim($_POST['username']);

// Đọc file key.json
$keyFile = 'key.json';
if (!file_exists($keyFile)) {
    echo json_encode(['success' => false, 'message' => 'Hệ thống key chưa sẵn sàng']);
    exit();
}

$keysData = json_decode(file_get_contents($keyFile), true);
if ($keysData === null || !is_array($keysData)) {
    echo json_encode(['success' => false, 'message' => 'Lỗi đọc dữ liệu key']);
    exit();
}

// Tìm key trong danh sách
$foundKey = null;
$foundIndex = -1;

foreach ($keysData as $index => $k) {
    if (isset($k['key']) && strtoupper(trim($k['key'])) === $key) {
        $foundKey = $k;
        $foundIndex = $index;
        break;
    }
}

if ($foundKey === null) {
    echo json_encode(['success' => false, 'message' => 'Key không tồn tại']);
    exit();
}

// Kiểm tra trạng thái key - sửa lại để chấp nhận cả 'inactive' và 'Inactive'
$status = isset($foundKey['status']) ? strtolower(trim($foundKey['status'])) : '';
if ($status !== 'inactive') {
    echo json_encode(['success' => false, 'message' => 'Key không khả dụng (đã sử dụng hoặc hết hạn)']);
    exit();
}

// Kiểm tra xem key đã được sử dụng chưa
if (isset($foundKey['used_by']) && !empty($foundKey['used_by'])) {
    echo json_encode(['success' => false, 'message' => 'Key đã được sử dụng bởi người khác']);
    exit();
}

// Tính toán ngày hết hạn dựa trên expiry_days
$expiry_date = null;
if (isset($foundKey['expiry_days'])) {
    if ($foundKey['expiry_days'] == 0) {
        // Key vĩnh viễn
        $expiry_date = 0;
    } else if ($foundKey['expiry_days'] > 0) {
        $expiry_days_in_seconds = $foundKey['expiry_days'] * 24 * 60 * 60;
        $expiry_date = date('Y-m-d H:i:s', time() + $expiry_days_in_seconds);
    }
}

// Nếu không có expiry_days hoặc expiry_days không hợp lệ, đặt là 30 ngày mặc định
if ($expiry_date === null) {
    $expiry_date = date('Y-m-d H:i:s', strtotime('+30 days'));
}

// Cập nhật key thành đã sử dụng
$keysData[$foundIndex]['status'] = 'active';
$keysData[$foundIndex]['used_by'] = $username;
$keysData[$foundIndex]['used_at'] = date('Y-m-d H:i:s');
$keysData[$foundIndex]['activated_at'] = date('Y-m-d H:i:s');
// Cập nhật expiry_date cho key (thời điểm kích hoạt + expiry_days)
$keysData[$foundIndex]['expiry_date'] = $expiry_date;

// Lưu lại file key.json
if (!file_put_contents($keyFile, json_encode($keysData, JSON_PRETTY_PRINT))) {
    echo json_encode(['success' => false, 'message' => 'Lỗi cập nhật key']);
    exit();
}

// Thêm thông tin kích hoạt vào user_key.json
$userKeyFile = 'user_key.json';
$userKeys = [];

if (file_exists($userKeyFile)) {
    $userKeys = json_decode(file_get_contents($userKeyFile), true);
    if ($userKeys === null) {
        $userKeys = [];
    }
}

// Kiểm tra xem user đã có key kích hoạt chưa
$userFound = false;
foreach ($userKeys as &$userKey) {
    if (isset($userKey['username']) && $userKey['username'] === $username) {
        // Cập nhật key mới
        $userKey['key'] = $key;
        $userKey['activated_at'] = date('Y-m-d H:i:s');
        $userKey['expiry_date'] = $expiry_date;
        $userKey['games'] = $foundKey['games'] ?? ['all' => true];
        $userFound = true;
        break;
    }
}

// Nếu chưa có, thêm mới
if (!$userFound) {
    $userKeys[] = [
        'username' => $username,
        'key' => $key,
        'activated_at' => date('Y-m-d H:i:s'),
        'expiry_date' => $expiry_date,
        'games' => $foundKey['games'] ?? ['all' => true]
    ];
}

// Lưu file user_key.json
if (!file_put_contents($userKeyFile, json_encode($userKeys, JSON_PRETTY_PRINT))) {
    echo json_encode(['success' => false, 'message' => 'Lỗi lưu thông tin kích hoạt']);
    exit();
}

echo json_encode(['success' => true, 'message' => 'Kích hoạt thành công! Bạn đã được cấp quyền truy cập tất cả game.']);
?>