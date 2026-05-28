<?php
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'msg' => 'Chưa đăng nhập']);
    exit();
}

$username = $_SESSION['username'] ?? '';

// Nhận dữ liệu từ form
$game_id = $_POST['game_id'] ?? '';
$key = trim($_POST['key'] ?? '');
$activate_all_games = isset($_POST['activate_all_games']) && $_POST['activate_all_games'] === 'true';
$redirect_file = $_POST['redirect_file'] ?? '';

// Kiểm tra key có trống không
if (empty($key)) {
    echo json_encode(['success' => false, 'msg' => 'Key không được để trống']);
    exit();
}

// Đọc file key.json
$key_file = 'key.json';
if (!file_exists($key_file)) {
    echo json_encode(['success' => false, 'msg' => 'Hệ thống key chưa sẵn sàng']);
    exit();
}

$key_data = file_get_contents($key_file);
$keys = json_decode($key_data, true) ?: [];

$found_key = null;
foreach ($keys as &$k) {
    if ($k['key'] === $key && $k['status'] == 'active') {
        // Kiểm tra hạn sử dụng
        if (isset($k['expiry_date'])) {
            $expiry_time = strtotime($k['expiry_date']);
            if ($expiry_time < time()) {
                echo json_encode(['success' => false, 'msg' => 'Key đã hết hạn']);
                exit();
            }
        }
        
        // Kiểm tra key có phải cho tất cả game không
        if ($k['game_id'] != 'ALL' && !$activate_all_games) {
            echo json_encode(['success' => false, 'msg' => 'Key không hợp lệ cho tất cả game']);
            exit();
        }
        
        // Kiểm tra nếu key đã được sử dụng bởi user này
        $used_by = $k['used_by'] ?? [];
        if (!is_array($used_by)) {
            $used_by = $used_by ? [$used_by] : [];
        }
        
        if (in_array($username, $used_by)) {
            // User đã sử dụng key này, trả về thành công nhưng không lưu lại
            echo json_encode([
                'success' => true,
                'msg' => 'Key đã được kích hoạt trước đó!',
                'device_used' => count($used_by),
                'device_limit' => $k['device_limit'] ?? 1,
                'expiry_date' => isset($k['expiry_date']) ? date('d/m/Y', strtotime($k['expiry_date'])) : 'Không hạn',
                'all_games' => true,
                'redirect_file' => $redirect_file
            ]);
            exit();
        }
        
        // Kiểm tra giới hạn thiết bị
        $device_limit = $k['device_limit'] ?? 1;
        if (count($used_by) >= $device_limit) {
            echo json_encode(['success' => false, 'msg' => 'Key đã đạt giới hạn thiết bị']);
            exit();
        }
        
        $found_key = &$k;
        break;
    }
}

if (!$found_key) {
    echo json_encode(['success' => false, 'msg' => 'Key không hợp lệ']);
    exit();
}

// Key hợp lệ, thêm username vào used_by
$used_by = $found_key['used_by'] ?? [];
if (!is_array($used_by)) {
    $used_by = $used_by ? [$used_by] : [];
}
$used_by[] = $username;
$found_key['used_by'] = $used_by;

// Lưu lại file key.json
file_put_contents($key_file, json_encode($keys, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Lưu vào user_key.json
$user_key_file = 'user_key.json';
$user_keys = [];
if (file_exists($user_key_file)) {
    $user_keys = json_decode(file_get_contents($user_key_file), true) ?: [];
}

// Kiểm tra xem user đã có key chưa, nếu có thì cập nhật, nếu không thì thêm mới
$user_key_exists = false;
foreach ($user_keys as &$uk) {
    if ($uk['username'] === $username) {
        $uk['key'] = $key;
        $uk['expiry_date'] = $found_key['expiry_date'] ?? null;
        $uk['activated_at'] = date('Y-m-d H:i:s');
        $uk['device_limit'] = $found_key['device_limit'] ?? 1;
        $uk['device_used'] = count($used_by);
        $uk['all_games'] = true;
        $user_key_exists = true;
        break;
    }
}

if (!$user_key_exists) {
    $user_keys[] = [
        'username' => $username,
        'key' => $key,
        'expiry_date' => $found_key['expiry_date'] ?? null,
        'activated_at' => date('Y-m-d H:i:s'),
        'device_limit' => $found_key['device_limit'] ?? 1,
        'device_used' => count($used_by),
        'all_games' => true
    ];
}

// Lưu file user_key.json
file_put_contents($user_key_file, json_encode($user_keys, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Trả về thông tin key và file chuyển hướng
echo json_encode([
    'success' => true,
    'msg' => 'Kích hoạt thành công cho tất cả game!',
    'device_used' => count($used_by),
    'device_limit' => $found_key['device_limit'] ?? 1,
    'expiry_date' => isset($found_key['expiry_date']) ? date('d/m/Y', strtotime($found_key['expiry_date'])) : 'Không hạn',
    'all_games' => true,
    'redirect_file' => $redirect_file
]);