<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Vui lòng đăng nhập để sử dụng tính năng này'
    ]);
    exit();
}

$username = $_SESSION['username'] ?? '';
$email = $_SESSION['email'] ?? '';
$avatar = $_SESSION['avatar'] ?? 'nam';
$user_id = $_SESSION['user_id'] ?? '';

$USER_FILE = 'nguoidung.json';
$CODES_FILE = 'codes.json';
$balance = 0;

// Lấy thông tin số dư người dùng
if (file_exists($USER_FILE)) {
    $jsonContent = file_get_contents($USER_FILE);
    $all_users = json_decode($jsonContent, true);
    
    if ($all_users !== null && is_array($all_users)) {
        foreach ($all_users as $user) {
            if (isset($user['username']) && $user['username'] === $username) {
                $balance = $user['balance'] ?? 0;
                break;
            }
        }
    }
}

// Chỉ xử lý POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => '❌ Phương thức không hợp lệ'
    ]);
    exit;
}

header('Content-Type: application/json');

// Kiểm tra xem có phải chỉ kiểm tra không
$check_only = isset($_POST['check_only']) && $_POST['check_only'] === '1';

// Lấy mã code từ POST
$code = trim($_POST['code'] ?? '');

if (empty($code)) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Vui lòng nhập mã code'
    ]);
    exit;
}

// Kiểm tra file codes.json tồn tại không
if (!file_exists($CODES_FILE)) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Hệ thống codes đang bảo trì'
    ]);
    exit;
}

// Đọc file codes.json
$codes_data = file_get_contents($CODES_FILE);
$all_codes = json_decode($codes_data, true) ?: [];

// Tìm code
$found = false;
$code_info = null;
$code_index = -1;

foreach ($all_codes as $index => $c) {
    if (isset($c['code']) && strtoupper($c['code']) === strtoupper($code)) {
        $found = true;
        $code_info = $c;
        $code_index = $index;
        break;
    }
}

if (!$found) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Mã code không tồn tại'
    ]);
    exit;
}

// Nếu chỉ kiểm tra thông tin code (không sử dụng)
if ($check_only) {
    // Kiểm tra các điều kiện nhưng không cập nhật
    $is_valid = true;
    $message = '';
    
    // Kiểm tra hạn sử dụng
    if (isset($code_info['expiry_date']) && strtotime($code_info['expiry_date']) < time()) {
        $is_valid = false;
        $message = '❌ Mã code đã hết hạn';
    }
    // Kiểm tra số lần sử dụng
    elseif (isset($code_info['max_uses']) && isset($code_info['used_count']) && $code_info['used_count'] >= $code_info['max_uses']) {
        $is_valid = false;
        $message = '❌ Mã code đã hết lượt sử dụng';
    }
    // Kiểm tra đối tượng sử dụng
    elseif (isset($code_info['for_vip_only']) && $code_info['for_vip_only'] === true) {
        // Kiểm tra VIP
        $is_vip = false;
        if (file_exists($USER_FILE)) {
            $jsonContent = file_get_contents($USER_FILE);
            $all_users = json_decode($jsonContent, true);
            
            if ($all_users !== null && is_array($all_users)) {
                foreach ($all_users as $user) {
                    if (isset($user['username']) && $user['username'] === $username) {
                        $vip_level = $user['vip_level'] ?? 0;
                        if ($vip_level >= 2) {
                            $is_vip = true;
                        }
                        break;
                    }
                }
            }
        }
        
        if (!$is_vip) {
            $is_valid = false;
            $message = '❌ Mã code chỉ dành cho thành viên VIP';
        }
    }
    // Kiểm tra người dùng đã sử dụng code này chưa
    else {
        // Tạo file lưu trữ người dùng đã sử dụng code
        $code_users_file = 'code_users/' . strtoupper($code) . '.json';
        if (file_exists($code_users_file)) {
            $used_users = json_decode(file_get_contents($code_users_file), true) ?: [];
            if (in_array($username, $used_users)) {
                $is_valid = false;
                $message = '❌ Bạn đã sử dụng mã code này rồi';
            }
        }
    }
    
    if ($is_valid) {
        echo json_encode([
            'valid' => true,
            'message' => '✅ Mã code hợp lệ',
            'code_info' => [
                'code' => $code_info['code'],
                'name' => $code_info['name'] ?? 'Mã Code',
                'value' => $code_info['value'] ?? 0,
                'type' => $code_info['type'] ?? 'balance'
            ]
        ]);
    } else {
        echo json_encode([
            'valid' => false,
            'message' => $message
        ]);
    }
    exit;
}

// KIỂM TRA ĐẦY ĐỦ TRƯỚC KHI SỬ DỤNG CODE

// Kiểm tra hạn sử dụng
if (isset($code_info['expiry_date']) && strtotime($code_info['expiry_date']) < time()) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Mã code đã hết hạn'
    ]);
    exit;
}

// Kiểm tra số lần sử dụng
if (isset($code_info['max_uses']) && isset($code_info['used_count']) && $code_info['used_count'] >= $code_info['max_uses']) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Mã code đã hết lượt sử dụng'
    ]);
    exit;
}

// Kiểm tra đối tượng sử dụng
if (isset($code_info['for_vip_only']) && $code_info['for_vip_only'] === true) {
    // Kiểm tra người dùng có phải VIP không
    $is_vip = false;
    if (file_exists($USER_FILE)) {
        $jsonContent = file_get_contents($USER_FILE);
        $all_users = json_decode($jsonContent, true);
        
        if ($all_users !== null && is_array($all_users)) {
            foreach ($all_users as $user) {
                if (isset($user['username']) && $user['username'] === $username) {
                    $vip_level = $user['vip_level'] ?? 0;
                    if ($vip_level >= 2) {
                        $is_vip = true;
                    }
                    break;
                }
            }
        }
    }
    
    if (!$is_vip) {
        echo json_encode([
            'success' => false,
            'message' => '❌ Mã code chỉ dành cho thành viên VIP'
        ]);
        exit;
    }
}

// Kiểm tra người dùng đã sử dụng code này chưa
$code_users_file = 'code_users/' . strtoupper($code) . '.json';

// Tạo thư mục nếu chưa tồn tại
if (!is_dir('code_users')) {
    mkdir('code_users', 0777, true);
}

$used_users = [];
if (file_exists($code_users_file)) {
    $used_users = json_decode(file_get_contents($code_users_file), true) ?: [];
}

// Kiểm tra xem người dùng đã sử dụng code này chưa
if (in_array($username, $used_users)) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Bạn đã sử dụng mã code này rồi'
    ]);
    exit;
}

// XỬ LÝ PHẦN THƯỞNG
$reward_amount = $code_info['value'] ?? 0;
$reward_type = $code_info['type'] ?? 'balance';

$message = '';
$updated_balance = $balance;

if ($reward_type === 'balance') {
    // Cập nhật số dư người dùng
    if (file_exists($USER_FILE)) {
        $jsonContent = file_get_contents($USER_FILE);
        $all_users = json_decode($jsonContent, true);
        
        if ($all_users !== null && is_array($all_users)) {
            foreach ($all_users as &$user) {
                if (isset($user['username']) && $user['username'] === $username) {
                    $current_balance = $user['balance'] ?? 0;
                    $user['balance'] = $current_balance + $reward_amount;
                    $updated_balance = $user['balance'];
                    break;
                }
            }
            
            file_put_contents($USER_FILE, json_encode($all_users, JSON_PRETTY_PRINT));
        }
    }
    
    $message = "💰 Bạn đã nhận được " . number_format($reward_amount) . " VND";
    
} elseif ($reward_type === 'vip') {
    // Nâng cấp VIP
    $vip_days = $code_info['vip_days'] ?? $code_info['value'] ?? 30;
    
    if (file_exists($USER_FILE)) {
        $jsonContent = file_get_contents($USER_FILE);
        $all_users = json_decode($jsonContent, true);
        
        if ($all_users !== null && is_array($all_users)) {
            foreach ($all_users as &$user) {
                if (isset($user['username']) && $user['username'] === $username) {
                    // Nâng VIP level lên 2
                    $user['vip_level'] = 2;
                    
                    // Tính toán thời gian hết hạn
                    if (!isset($user['vip_expiry'])) {
                        $user['vip_expiry'] = date('Y-m-d H:i:s', strtotime("+{$vip_days} days"));
                    } else {
                        $current_expiry = strtotime($user['vip_expiry']);
                        $current_time = time();
                        
                        // Nếu đã hết hạn, bắt đầu từ hôm nay
                        if ($current_expiry < $current_time) {
                            $user['vip_expiry'] = date('Y-m-d H:i:s', strtotime("+{$vip_days} days"));
                        } else {
                            // Cộng thêm số ngày vào ngày hết hạn hiện tại
                            $user['vip_expiry'] = date('Y-m-d H:i:s', strtotime($user['vip_expiry'] . " +{$vip_days} days"));
                        }
                    }
                    break;
                }
            }
            
            file_put_contents($USER_FILE, json_encode($all_users, JSON_PRETTY_PRINT));
        }
    }
    
    $message = "👑 Bạn đã được nâng cấp VIP trong {$vip_days} ngày";
}

// ĐÁNH DẤU NGƯỜI DÙNG ĐÃ SỬ DỤNG CODE
$used_users[] = $username;
file_put_contents($code_users_file, json_encode($used_users, JSON_PRETTY_PRINT));

// CẬP NHẬT THÔNG TIN CODE TRONG codes.json
if (!isset($all_codes[$code_index]['used_count'])) {
    $all_codes[$code_index]['used_count'] = 1;
} else {
    $all_codes[$code_index]['used_count']++;
}

// Kiểm tra xem đã đạt max_uses chưa
$max_uses = $all_codes[$code_index]['max_uses'] ?? 1;
$used_count = $all_codes[$code_index]['used_count'] ?? 0;

if ($used_count >= $max_uses) {
    $all_codes[$code_index]['used'] = true;
}

// Cập nhật người dùng gần nhất
$all_codes[$code_index]['used_by'] = $username;
$all_codes[$code_index]['used_at'] = date('Y-m-d H:i:s');

// Lưu lại thông tin code đã sử dụng
file_put_contents($CODES_FILE, json_encode($all_codes, JSON_PRETTY_PRINT));

// Trả về kết quả thành công
echo json_encode([
    'success' => true,
    'message' => "✅ Nhập code thành công!<br>" . $message,
    'new_balance' => $updated_balance,
    'reward_type' => $reward_type,
    'reward_amount' => $reward_amount,
    'code_details' => [
        'code' => $code_info['code'],
        'name' => $code_info['name'] ?? 'Mã Code',
        'value' => $reward_amount,
        'type' => $reward_type,
        'max_uses' => $code_info['max_uses'] ?? 1,
        'used_count' => $all_codes[$code_index]['used_count'] ?? 1,
        'remaining_uses' => ($code_info['max_uses'] ?? 1) - ($all_codes[$code_index]['used_count'] ?? 1)
    ]
]);
exit;
?>