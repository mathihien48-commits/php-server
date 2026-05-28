<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$username = $_SESSION['username'] ?? 'Khách';
$email = $_SESSION['email'] ?? '';
$avatar = $_SESSION['avatar'] ?? 'nam';
$user_id = $_SESSION['user_id'] ?? '';

$USER_FILE = 'nguoidung.json';
$KEY_FILE = 'key.json';
$balance = 0;
$vip_level = 1;

// Đọc thông tin người dùng
if (file_exists($USER_FILE)) {
    $jsonContent = file_get_contents($USER_FILE);
    $all_users = json_decode($jsonContent, true);
    
    if ($all_users !== null && is_array($all_users)) {
        foreach ($all_users as $user) {
            if (isset($user['username']) && $user['username'] === $username) {
                $vip_level = $user['vip_level'] ?? 1;
                $avatar = $user['avatar'] ?? $avatar;
                $user_id = $user['id'] ?? $user_id;
                if (isset($user['balance'])) {
                    $balance = $user['balance'];
                } elseif (isset($user['coins'])) {
                    $balance = $user['coins'];
                }
                break;
            }
        }
    }
}

$is_admin = ($username === 'tiendat');

// Đọc lịch sử mua key
$purchase_history = [];
if (file_exists($KEY_FILE)) {
    $keys_data = file_get_contents($KEY_FILE);
    $all_keys = json_decode($keys_data, true) ?: [];
    
    foreach ($all_keys as $key) {
        if (isset($key['created_by']) && $key['created_by'] === $username) {
            $purchase_history[] = $key;
        }
    }
    
    usort($purchase_history, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
}

// Xử lý mua key AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    $key_type = $_POST['key_type'] ?? '';
    
    // Định nghĩa giá key
    $key_prices = [
        '1_hour' => ['price' => 10000, 'name' => 'Key 1 giờ', 'days' => 1/24, 'device_limit' => 9999],
        '1_day' => ['price' => 25000, 'name' => 'Key 1 ngày', 'days' => 1, 'device_limit' => 1],
        '3_day' => ['price' => 50000, 'name' => 'Key 3 ngày', 'days' => 3, 'device_limit' => 1],
        '1_week' => ['price' => 75000, 'name' => 'Key 1 tuần', 'days' => 7, 'device_limit' => 1],
        '1_month' => ['price' => 125000, 'name' => 'Key 1 tháng', 'days' => 30, 'device_limit' => 1],
        'forever' => ['price' => 175000, 'name' => 'Key Vĩnh viễn', 'days' => 0, 'device_limit' => 1]
    ];
    
    if (isset($key_prices[$key_type])) {
        $key_info = $key_prices[$key_type];
        
        // Kiểm tra số dư
        if ($balance < $key_info['price']) {
            echo json_encode([
                'success' => false,
                'message' => "❌ Số dư không đủ! Bạn cần " . number_format($key_info['price']) . " VNĐ, hiện có " . number_format($balance) . " VNĐ."
            ]);
            exit;
        }
        
        // Trừ tiền trong tài khoản
        if (file_exists($USER_FILE)) {
            $jsonContent = file_get_contents($USER_FILE);
            $all_users = json_decode($jsonContent, true);
            
            if ($all_users !== null && is_array($all_users)) {
                $updated = false;
                foreach ($all_users as &$user) {
                    if (isset($user['username']) && $user['username'] === $username) {
                        $current_balance = isset($user['balance']) ? $user['balance'] : (isset($user['coins']) ? $user['coins'] : 0);
                        $user['balance'] = $current_balance - $key_info['price'];
                        $updated = true;
                        break;
                    }
                }
                
                if ($updated) {
                    file_put_contents($USER_FILE, json_encode($all_users, JSON_PRETTY_PRINT));
                    $balance = $balance - $key_info['price']; // Cập nhật biến $balance
                    $_SESSION['balance'] = $balance; // Cập nhật session
                }
            }
        }
        
        // Tạo key theo định dạng NTD-XXX-XXX
        function generateKey() {
            $key = "NTD-" . sprintf('%03d', rand(0, 999)) . "-" . sprintf('%03d', rand(0, 999));
            return $key;
        }
        
        $key = generateKey();
        $created_at = date('Y-m-d H:i:s');
        
        // Key không tự động hết hạn khi mua
        // Thời hạn sẽ được tính từ khi nhập key
        // Nếu là key vĩnh viễn, để expiry_date là 0
        // Nếu là key có thời hạn, để expiry_date là null (sẽ được tính khi nhập key)
        if ($key_type === 'forever') {
            $expiry_date = 0; // 0 = vĩnh viễn
        } else {
            $expiry_date = null; // null = chưa kích hoạt, sẽ tính khi nhập key
        }
        
        // Lưu key vào file
        $keys_data = file_exists($KEY_FILE) ? file_get_contents($KEY_FILE) : '[]';
        $all_keys = json_decode($keys_data, true) ?: [];
        
        // Tìm ID lớn nhất
        $max_id = 0;
        foreach ($all_keys as $k) {
            if (isset($k['id']) && $k['id'] > $max_id) {
                $max_id = $k['id'];
            }
        }
        $new_id = $max_id + 1;
        
        $new_key = [
            'id' => $new_id,
            'key' => $key,
            'key_type' => 'full_access',
            'created_by' => $username,
            'created_at' => $created_at,
            'expiry_date' => $expiry_date,
            'status' => 'inactive', // Chưa kích hoạt
            'used_by' => '',
            'used_at' => '',
            'activated_at' => null, // Thời điểm kích hoạt (khi nhập key)
            'device_limit' => $key_info['device_limit'],
            'expiry_days' => $key_info['days'],
            'price' => $key_info['price'],
            'key_name' => $key_info['name'],
            'games' => ['all' => true]
        ];
        
        $all_keys[] = $new_key;
        file_put_contents($KEY_FILE, json_encode($all_keys, JSON_PRETTY_PRINT));
        
        echo json_encode([
            'success' => true,
            'message' => "✅ Mua key thành công!<br><br><strong>Key của bạn:</strong> <span style='color:#FFD700; font-size:20px;'>$key</span><br><strong>Trạng thái:</strong> Chưa kích hoạt<br><strong>Ghi chú:</strong> Key sẽ bắt đầu tính thời hạn từ khi nhập vào ứng dụng",
            'new_balance' => $balance,
            'key_id' => $new_id,
            'key_details' => [
                'key' => $key,
                'key_name' => $key_info['name'],
                'price' => $key_info['price'],
                'created_at' => $created_at,
                'expiry_date' => $expiry_date
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => "❌ Loại key không hợp lệ"
        ]);
    }
    exit;
}

function format_currency($amount) {
    return number_format(floatval($amount), 0, ',', '.');
}

function format_expiry_date($expiry_date) {
    if ($expiry_date === 0) {
        return '<span style="color: #0f0;">VĨNH VIỄN</span>';
    } elseif ($expiry_date === null) {
        return '<span style="color: #FFD700;">CHƯA KÍCH HOẠT</span>';
    } else {
        $expiry = strtotime($expiry_date);
        $now = time();
        if ($expiry < $now) {
            return '<span style="color: #ff3e3e;">' . date('d/m/Y H:i', $expiry) . '</span>';
        } else {
            return '<span style="color: #0f0;">' . date('d/m/Y H:i', $expiry) . '</span>';
        }
    }
}

function get_key_status($key) {
    $status = $key['status'] ?? 'inactive';
    
    if ($status === 'used') {
        return '<span style="color: #aaa;">Đã sử dụng</span>';
    } elseif ($status === 'active') {
        $expiry_date = $key['expiry_date'] ?? null;
        if ($expiry_date === 0) {
            return '<span style="color: #0f0;">Đang hoạt động (VĨNH VIỄN)</span>';
        } elseif ($expiry_date === null) {
            return '<span style="color: #FFD700;">Chưa kích hoạt</span>';
        } else {
            $expiry = strtotime($expiry_date);
            $now = time();
            if ($expiry < $now) {
                return '<span style="color: #ff3e3e;">Hết hạn</span>';
            } else {
                return '<span style="color: #0f0;">Đang hoạt động</span>';
            }
        }
    } else {
        return '<span style="color: #FFD700;">Chưa kích hoạt</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>VIP TẾT 2026 | MUA KEY</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --gold: #FFD700;
            --red: #ff3e3e;
            --orange: #FF6B35;
            --dark: #0a0a0a;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            color: #fff;
            overflow-x: hidden;
            background: #000;
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(139, 0, 0, 0.3) 0%, transparent 40%),
                radial-gradient(circle at 80% 70%, rgba(255, 107, 53, 0.2) 0%, transparent 40%);
        }
        
        /* Header */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid var(--gold);
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .logo-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--red), var(--orange));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--gold);
            border: 2px solid var(--gold);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .logo-text {
            font-weight: 900;
            font-size: 22px;
            background: linear-gradient(45deg, var(--gold), var(--orange));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        /* Menu Button */
        .menu-btn {
            background: linear-gradient(135deg, var(--red), var(--orange));
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(255, 62, 62, 0.3);
        }
        
        .menu-btn span {
            display: block;
            width: 24px;
            height: 3px;
            background: white;
            border-radius: 3px;
            transition: all 0.3s ease;
        }
        
        .menu-btn:hover {
            transform: rotate(90deg);
            box-shadow: 0 8px 20px rgba(255, 62, 62, 0.5);
        }
        
        /* Main Content */
        .main-content {
            max-width: 1400px;
            margin: 100px auto 30px;
            padding: 0 20px;
        }
        
        /* User Info Card */
        .user-card {
            background: rgba(20, 20, 20, 0.9);
            border-radius: 25px;
            padding: 25px;
            margin-bottom: 25px;
            border: 2px solid var(--gold);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        }
        
        .user-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .user-avatar {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--red), var(--orange));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            border: 3px solid var(--gold);
            box-shadow: 0 5px 15px rgba(255, 62, 62, 0.4);
        }
        
        .user-info {
            flex: 1;
        }
        
        .username {
            font-size: 24px;
            font-weight: 900;
            color: var(--gold);
            margin-bottom: 5px;
        }
        
        .balance-section {
            background: rgba(255, 215, 0, 0.1);
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            border: 1px solid rgba(255, 215, 0, 0.3);
        }
        
        .balance-label {
            font-size: 14px;
            color: var(--gold);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }
        
        .balance-amount {
            font-size: 36px;
            font-weight: 900;
            color: white;
        }
        
        /* Key Packages Grid */
        .key-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 768px) {
            .key-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
        }
        
        @media (max-width: 640px) {
            .key-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }
        
        .key-card {
            background: linear-gradient(135deg, rgba(20, 20, 20, 0.9), rgba(40, 40, 40, 0.9));
            border-radius: 25px;
            padding: 25px;
            text-align: center;
            border: 2px solid var(--gold);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .key-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(255, 215, 0, 0.2);
            border-color: var(--orange);
        }
        
        .key-card.popular {
            border: 3px solid var(--red);
            box-shadow: 0 0 30px rgba(255, 62, 62, 0.3);
        }
        
        .popular-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--red);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .key-icon {
            font-size: 50px;
            color: var(--gold);
            margin-bottom: 15px;
            text-shadow: 0 0 10px rgba(255, 215, 0, 0.5);
        }
        
        .key-title {
            font-size: 22px;
            font-weight: 900;
            color: white;
            margin-bottom: 10px;
        }
        
        .key-price {
            font-size: 32px;
            font-weight: 900;
            color: var(--gold);
            margin-bottom: 15px;
            text-shadow: 0 0 10px rgba(255, 215, 0, 0.5);
        }
        
        .key-duration {
            color: #aaa;
            font-size: 14px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .key-features {
            text-align: left;
            margin-bottom: 25px;
            padding-left: 20px;
        }
        
        .key-feature {
            color: #ddd;
            font-size: 14px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .key-feature i {
            color: var(--gold);
            font-size: 12px;
        }
        
        .buy-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--red), var(--orange));
            border: none;
            border-radius: 15px;
            color: white;
            font-weight: 900;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .buy-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 25px rgba(255, 62, 62, 0.4);
        }
        
        .buy-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Section Title */
        .section-title {
            font-size: 28px;
            font-weight: 900;
            color: var(--gold);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .section-title i {
            font-size: 32px;
        }
        
        /* Instructions */
        .instructions {
            background: rgba(20, 20, 20, 0.9);
            border-radius: 25px;
            padding: 25px;
            margin-top: 40px;
            border: 2px solid var(--gold);
        }
        
        .instructions h3 {
            color: var(--gold);
            margin-bottom: 15px;
            font-size: 20px;
        }
        
        .instructions ol {
            padding-left: 20px;
            color: #ddd;
            line-height: 1.6;
        }
        
        .instructions li {
            margin-bottom: 10px;
        }
        
        /* Purchase Modal */
        .purchase-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.95);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .purchase-modal-box {
            background: rgba(20, 20, 20, 0.98);
            border-radius: 25px;
            border: 3px solid var(--gold);
            padding: 30px;
            width: 90%;
            max-width: 450px;
            text-align: center;
            position: relative;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.8);
            animation: modalAppear 0.3s ease;
        }
        
        @keyframes modalAppear {
            from {
                opacity: 0;
                transform: scale(0.8);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .purchase-title {
            color: var(--gold);
            font-size: 24px;
            margin-bottom: 20px;
        }
        
        .purchase-info {
            background: rgba(255, 215, 0, 0.1);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(255, 215, 0, 0.3);
        }
        
        .purchase-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            color: #ddd;
        }
        
        .purchase-item:last-child {
            margin-bottom: 0;
        }
        
        .purchase-label {
            font-weight: 700;
        }
        
        .purchase-value {
            font-weight: 900;
            color: var(--gold);
        }
        
        .purchase-buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        
        .purchase-btn {
            flex: 1;
            padding: 15px;
            border-radius: 15px;
            font-weight: 900;
            border: none;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .purchase-cancel {
            background: #444;
            color: #fff;
        }
        
        .purchase-confirm {
            background: linear-gradient(135deg, var(--red), var(--orange));
            color: white;
        }
        
        .purchase-btn:hover {
            transform: translateY(-2px);
        }
        
        /* Status Message */
        .purchase-status-message {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.95);
            border-radius: 25px;
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 20px;
            z-index: 10;
            padding: 20px;
        }
        
        .status-icon {
            font-size: 60px;
            margin-bottom: 10px;
        }
        
        .status-success {
            color: #00ff00;
        }
        
        .status-error {
            color: var(--red);
        }
        
        .status-message {
            font-size: 22px;
            font-weight: 900;
            color: white;
            text-align: center;
            padding: 0 20px;
        }
        
        /* Menu Sidebar */
        .menu-sidebar {
            position: fixed;
            top: 0;
            left: -300px;
            width: 300px;
            height: 100vh;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(20px);
            z-index: 1500;
            padding: 30px 20px;
            transition: left 0.4s ease;
            border-right: 3px solid var(--gold);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        
        .menu-sidebar.active {
            left: 0;
        }
        
        .menu-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1499;
            display: none;
        }
        
        .menu-overlay.active {
            display: block;
        }
        
        .menu-header {
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 25px;
            border-bottom: 2px solid rgba(255, 215, 0, 0.4);
            margin-bottom: 30px;
        }
        
        .menu-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--red), var(--orange));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            border: 3px solid var(--gold);
            box-shadow: 0 5px 15px rgba(255, 62, 62, 0.4);
        }
        
        .menu-user h3 {
            color: var(--gold);
            font-size: 22px;
            font-weight: 900;
            margin-bottom: 8px;
        }
        
        .menu-user p {
            color: #ccc;
            font-size: 14px;
        }
        
        .menu-items {
            display: flex;
            flex-direction: column;
            gap: 15px;
            flex: 1;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 15px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 18px;
            border: 2px solid transparent;
        }
        
        .menu-item:hover {
            background: linear-gradient(135deg, rgba(255, 62, 62, 0.25), rgba(255, 107, 53, 0.25));
            transform: translateX(10px);
            border-color: var(--gold);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        
        .menu-item.active {
            background: linear-gradient(135deg, rgba(255, 62, 62, 0.35), rgba(255, 107, 53, 0.35));
            border: 2px solid var(--orange);
            transform: translateX(10px);
        }
        
        .menu-item i {
            font-size: 24px;
            color: var(--gold);
            width: 30px;
            text-align: center;
        }
        
        .menu-item span {
            font-weight: 900;
            font-size: 18px;
            letter-spacing: 0.5px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                padding: 12px 15px;
            }
            
            .logo-text {
                font-size: 18px;
            }
            
            .main-content {
                margin-top: 80px;
                padding: 0 15px;
            }
            
            .user-card {
                padding: 20px;
            }
            
            .username {
                font-size: 20px;
            }
            
            .balance-amount {
                font-size: 28px;
            }
            
            .key-title {
                font-size: 20px;
            }
            
            .key-price {
                font-size: 28px;
            }
            
            .purchase-modal-box {
                padding: 25px 20px;
            }
            
            .menu-sidebar {
                width: 280px;
                left: -280px;
            }
            
            .menu-item {
                padding: 18px;
                font-size: 16px;
            }
            
            .menu-item span {
                font-size: 17px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <div class="logo-icon">🎴</div>
            <div class="logo-text">VIP TẾT 2026</div>
        </div>
        
        <button class="menu-btn" id="menuBtn">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </header>
    
    <!-- Menu Sidebar -->
    <div class="menu-overlay" id="menuOverlay"></div>
    <div class="menu-sidebar" id="menuSidebar">
        <div class="menu-header">
            <div class="menu-avatar">
                <?php echo $is_admin ? '👑' : ($avatar === 'nu' ? '👩' : '👨'); ?>
            </div>
            <div class="menu-user">
                <h3><?php echo htmlspecialchars($username); ?></h3>
                <p><?php echo htmlspecialchars($email); ?></p>
            </div>
        </div>
        
        <nav class="menu-items">
            <a href="home.php" class="menu-item">
                <i class="fas fa-home"></i>
                <span>Trang chủ</span>
            </a>
            
            <a href="muakey.php" class="menu-item active">
                <i class="fas fa-key"></i>
                <span>Mua key</span>
            </a>
            
            <a href="naptien.php" class="menu-item">
                <i class="fas fa-coins"></i>
                <span>Nạp tiền</span>
            </a>
            
            <a href="code.php" class="menu-item">
                <i class="fas fa-ticket-alt"></i>
                <span>Nhập code</span>
            </a>
            
            <?php if ($is_admin): ?>
            <a href="admin.php" class="menu-item">
                <i class="fas fa-shield-alt"></i>
                <span>Quản trị</span>
            </a>
            <?php endif; ?>
            
            <a href="logout.php" class="menu-item">
                <i class="fas fa-sign-out-alt"></i>
                <span>Đăng xuất</span>
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- User Card -->
        <div class="user-card">
            <div class="user-header">
                <div class="user-avatar">
                    <?php echo $is_admin ? '👑' : ($avatar === 'nu' ? '👩' : '👨'); ?>
                </div>
                <div class="user-info">
                    <div class="username"><?php echo htmlspecialchars($username); ?></div>
                    <div style="color: #aaa; font-size: 14px;"><?php echo htmlspecialchars($email); ?></div>
                </div>
            </div>
            
            <div class="balance-section">
                <div class="balance-label">Số dư khả dụng</div>
                <div class="balance-amount"><?php echo format_currency($balance); ?> VNĐ</div>
            </div>
        </div>
        
        <!-- Key Packages -->
        <h2 class="section-title">
            <i class="fas fa-gem"></i> GÓI KEY VIP
        </h2>
        
        <div class="key-grid">
            <!-- 1 Hour Key -->
            <div class="key-card">
                <div class="popular-badge">MỚI</div>
                <div class="key-icon">⏰</div>
                <h3 class="key-title">KEY 1 GIỜ</h3>
                <div class="key-price">10.000 VNĐ</div>
                <div class="key-duration">
                    <i class="far fa-clock"></i> 1 giờ sử dụng
                </div>
                <div class="key-features">
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>ALL thiết bị</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Truy cập tất cả game</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Không giới hạn số lần</span>
                    </div>
                </div>
                <button class="buy-btn" onclick="buyKey('1_hour', 10000)" <?php echo ($balance < 10000) ? 'disabled' : ''; ?>>
                    MUA NGAY
                </button>
            </div>
            
            <!-- 1 Day Key -->
            <div class="key-card">
                <div class="key-icon">🔑</div>
                <h3 class="key-title">KEY 1 NGÀY</h3>
                <div class="key-price">25.000 VNĐ</div>
                <div class="key-duration">
                    <i class="far fa-clock"></i> 24 giờ sử dụng
                </div>
                <div class="key-features">
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>1 thiết bị</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Truy cập tất cả game</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Hỗ trợ 24/7</span>
                    </div>
                </div>
                <button class="buy-btn" onclick="buyKey('1_day', 25000)" <?php echo ($balance < 25000) ? 'disabled' : ''; ?>>
                    MUA NGAY
                </button>
            </div>
            
            <!-- 3 Day Key -->
            <div class="key-card">
                <div class="key-icon">🔑</div>
                <h3 class="key-title">KEY 3 NGÀY</h3>
                <div class="key-price">50.000 VNĐ</div>
                <div class="key-duration">
                    <i class="far fa-clock"></i> 72 giờ sử dụng
                </div>
                <div class="key-features">
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>1 thiết bị</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Truy cập tất cả game</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Tiết kiệm 33%</span>
                    </div>
                </div>
                <button class="buy-btn" onclick="buyKey('3_day', 50000)" <?php echo ($balance < 50000) ? 'disabled' : ''; ?>>
                    MUA NGAY
                </button>
            </div>
            
            <!-- 1 Week Key -->
            <div class="key-card popular">
                <div class="popular-badge">PHỔ BIẾN</div>
                <div class="key-icon">🔑🔑</div>
                <h3 class="key-title">KEY 1 TUẦN</h3>
                <div class="key-price">75.000 VNĐ</div>
                <div class="key-duration">
                    <i class="far fa-clock"></i> 7 ngày sử dụng
                </div>
                <div class="key-features">
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>1 thiết bị</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Truy cập tất cả game</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Tiết kiệm 50%</span>
                    </div>
                </div>
                <button class="buy-btn" onclick="buyKey('1_week', 75000)" <?php echo ($balance < 75000) ? 'disabled' : ''; ?>>
                    MUA NGAY
                </button>
            </div>
            
            <!-- 1 Month Key -->
            <div class="key-card">
                <div class="key-icon">🔑🔑🔑</div>
                <h3 class="key-title">KEY 1 THÁNG</h3>
                <div class="key-price">125.000 VNĐ</div>
                <div class="key-duration">
                    <i class="far fa-clock"></i> 30 ngày sử dụng
                </div>
                <div class="key-features">
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>1 thiết bị</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Truy cập tất cả game</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Tiết kiệm 58%</span>
                    </div>
                </div>
                <button class="buy-btn" onclick="buyKey('1_month', 125000)" <?php echo ($balance < 125000) ? 'disabled' : ''; ?>>
                    MUA NGAY
                </button>
            </div>
            
            <!-- Vĩnh viễn Key -->
            <div class="key-card">
                <div class="key-icon">👑</div>
                <h3 class="key-title">KEY VĨNH VIỄN</h3>
                <div class="key-price">175.000 VNĐ</div>
                <div class="key-duration">
                    <i class="far fa-clock"></i> Vĩnh viễn
                </div>
                <div class="key-features">
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>1 thiết bị</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Truy cập tất cả game</span>
                    </div>
                    <div class="key-feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Hỗ trợ VIP trọn đời</span>
                    </div>
                </div>
                <button class="buy-btn" onclick="buyKey('forever', 175000)" <?php echo ($balance < 175000) ? 'disabled' : ''; ?>>
                    MUA NGAY
                </button>
            </div>
        </div>
        
        <!-- Instructions -->
        <div class="instructions">
            <h3><i class="fas fa-info-circle"></i> HƯỚNG DẪN MUA KEY</h3>
            <ol>
                <li>Chọn gói key phù hợp với nhu cầu của bạn</li>
                <li>Nhấn nút "MUA NGAY" để xác nhận mua</li>
                <li>Thanh toán bằng số dư tài khoản của bạn</li>
                <li>Key sẽ được tự động tạo và hiển thị trên màn hình</li>
                <li>Mỗi key (trừ key 1 giờ) chỉ sử dụng được trên 1 thiết bị</li>
                <li>Key 1 giờ có thể sử dụng trên nhiều thiết bị cùng lúc</li>
                <li><strong>QUAN TRỌNG:</strong> Key sẽ KHÔNG tự động hết hạn khi mua. Thời hạn chỉ bắt đầu tính từ khi nhập key vào ứng dụng</li>
                <li>Key được tạo theo định dạng: <strong>NTD-XXX-XXX</strong> (XXX là 3 chữ số ngẫu nhiên)</li>
            </ol>
        </div>
        
        <!-- Purchase History -->
        <?php if (!empty($purchase_history)): ?>
        <div class="instructions" style="margin-top: 20px;">
            <h3><i class="fas fa-history"></i> LỊCH SỬ MUA KEY</h3>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                    <thead>
                        <tr style="background: rgba(255, 215, 0, 0.1);">
                            <th style="padding: 12px; text-align: left; border-bottom: 1px solid var(--gold);">Key</th>
                            <th style="padding: 12px; text-align: left; border-bottom: 1px solid var(--gold);">Loại</th>
                            <th style="padding: 12px; text-align: left; border-bottom: 1px solid var(--gold);">Ngày mua</th>
                            <th style="padding: 12px; text-align: left; border-bottom: 1px solid var(--gold);">Hết hạn</th>
                            <th style="padding: 12px; text-align: left; border-bottom: 1px solid var(--gold);">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchase_history as $key): ?>
                        <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                            <td style="padding: 12px;">
                                <code style="background: rgba(255, 215, 0, 0.1); padding: 5px 10px; border-radius: 5px;">
                                    <?php echo htmlspecialchars($key['key'] ?? ''); ?>
                                </code>
                            </td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($key['key_name'] ?? ''); ?></td>
                            <td style="padding: 12px;"><?php echo date('d/m/Y H:i', strtotime($key['created_at'] ?? '')); ?></td>
                            <td style="padding: 12px;">
                                <?php echo format_expiry_date($key['expiry_date'] ?? null); ?>
                            </td>
                            <td style="padding: 12px;">
                                <?php echo get_key_status($key); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </main>
    
    <!-- Purchase Modal -->
    <div class="purchase-modal" id="purchaseModal">
        <div class="purchase-modal-box">
            <div class="purchase-status-message" id="purchaseStatusMessage">
                <div class="status-icon" id="purchaseStatusIcon"></div>
                <div class="status-message" id="purchaseStatusText"></div>
            </div>
            
            <h2 class="purchase-title" id="modalPackageTitle">XÁC NHẬN MUA KEY</h2>
            
            <div class="purchase-info">
                <div class="purchase-item">
                    <span class="purchase-label">Gói key:</span>
                    <span class="purchase-value" id="modalPackageName">KEY 1 GIỜ</span>
                </div>
                <div class="purchase-item">
                    <span class="purchase-label">Định dạng:</span>
                    <span class="purchase-value">NTD-XXX-XXX</span>
                </div>
                <div class="purchase-item">
                    <span class="purchase-label">Thời hạn:</span>
                    <span class="purchase-value" id="modalDuration">1 giờ</span>
                </div>
                <div class="purchase-item">
                    <span class="purchase-label">Thiết bị:</span>
                    <span class="purchase-value" id="modalDevice">ALL thiết bị</span>
                </div>
                <div class="purchase-item">
                    <span class="purchase-label">Giá tiền:</span>
                    <span class="purchase-value" id="modalPrice">10.000 VNĐ</span>
                </div>
                <div class="purchase-item">
                    <span class="purchase-label">Số dư hiện có:</span>
                    <span class="purchase-value" style="color: #0f0;" id="currentBalance"><?php echo format_currency($balance); ?> VNĐ</span>
                </div>
                <div class="purchase-item">
                    <span class="purchase-label">Số dư sau mua:</span>
                    <span class="purchase-value" style="color: #ff3e3e;" id="balanceAfter">0 VNĐ</span>
                </div>
                <div class="purchase-item" style="color: #FFD700; font-size: 12px; margin-top: 10px; border-top: 1px dashed rgba(255, 215, 0, 0.3); padding-top: 10px;">
                    <span>📌 Lưu ý: Key sẽ KHÔNG tự động hết hạn. Thời hạn chỉ tính từ khi nhập key vào ứng dụng.</span>
                </div>
            </div>
            
            <div class="purchase-buttons">
                <button class="purchase-btn purchase-cancel" onclick="closePurchaseModal()">HỦY</button>
                <button class="purchase-btn purchase-confirm" id="confirmPurchaseBtn">XÁC NHẬN MUA</button>
            </div>
        </div>
    </div>
    
    <script>
        // Menu Toggle
        const menuBtn = document.getElementById('menuBtn');
        const menuSidebar = document.getElementById('menuSidebar');
        const menuOverlay = document.getElementById('menuOverlay');
        
        menuBtn.addEventListener('click', () => {
            menuSidebar.classList.add('active');
            menuOverlay.classList.add('active');
        });
        
        menuOverlay.addEventListener('click', () => {
            menuSidebar.classList.remove('active');
            menuOverlay.classList.remove('active');
        });
        
        // Purchase Modal
        const purchaseModal = document.getElementById('purchaseModal');
        const purchaseStatusMessage = document.getElementById('purchaseStatusMessage');
        const purchaseStatusIcon = document.getElementById('purchaseStatusIcon');
        const purchaseStatusText = document.getElementById('purchaseStatusText');
        
        let currentPurchase = {
            type: '',
            price: 0,
            name: '',
            duration: '',
            device: ''
        };
        
        function formatCurrency(amount) {
            return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }
        
        function buyKey(type, price) {
            let name = '', duration = '', device = '';
            
            switch(type) {
                case '1_hour':
                    name = 'KEY 1 GIỜ';
                    duration = '1 giờ';
                    device = 'ALL thiết bị';
                    break;
                case '1_day':
                    name = 'KEY 1 NGÀY';
                    duration = '24 giờ';
                    device = '1 thiết bị';
                    break;
                case '3_day':
                    name = 'KEY 3 NGÀY';
                    duration = '72 giờ';
                    device = '1 thiết bị';
                    break;
                case '1_week':
                    name = 'KEY 1 TUẦN';
                    duration = '7 ngày';
                    device = '1 thiết bị';
                    break;
                case '1_month':
                    name = 'KEY 1 THÁNG';
                    duration = '30 ngày';
                    device = '1 thiết bị';
                    break;
                case 'forever':
                    name = 'KEY VĨNH VIỄN';
                    duration = 'Vĩnh viễn';
                    device = '1 thiết bị';
                    break;
            }
            
            currentPurchase = {
                type: type,
                price: price,
                name: name,
                duration: duration,
                device: device
            };
            
            // Cập nhật thông tin modal
            document.getElementById('modalPackageName').textContent = name;
            document.getElementById('modalDuration').textContent = duration;
            document.getElementById('modalDevice').textContent = device;
            document.getElementById('modalPrice').textContent = formatCurrency(price) + ' VNĐ';
            document.getElementById('modalPackageTitle').textContent = 'MUA ' + name;
            
            // Tính số dư sau mua
            const currentBalance = parseFloat('<?php echo $balance; ?>');
            const balanceAfter = currentBalance - price;
            document.getElementById('currentBalance').textContent = formatCurrency(currentBalance) + ' VNĐ';
            document.getElementById('balanceAfter').textContent = formatCurrency(balanceAfter) + ' VNĐ';
            
            // Kiểm tra nếu số dư sau mua âm thì đổi màu
            if (balanceAfter < 0) {
                document.getElementById('balanceAfter').style.color = '#ff3e3e';
            } else {
                document.getElementById('balanceAfter').style.color = '#0f0';
            }
            
            // Hiển thị modal
            purchaseModal.style.display = 'flex';
            purchaseStatusMessage.style.display = 'none';
        }
        
        function closePurchaseModal() {
            purchaseModal.style.display = 'none';
        }
        
        // Click outside modal to close
        purchaseModal.addEventListener('click', function(e) {
            if (e.target === purchaseModal) {
                closePurchaseModal();
            }
        });
        
        // Escape key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePurchaseModal();
                menuSidebar.classList.remove('active');
                menuOverlay.classList.remove('active');
            }
        });
        
        // Confirm purchase button click
        document.getElementById('confirmPurchaseBtn').onclick = function() {
            // Show loading
            purchaseStatusMessage.style.display = 'flex';
            purchaseStatusIcon.className = 'status-icon';
            purchaseStatusIcon.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            purchaseStatusText.innerHTML = 'Đang xử lý...';
            purchaseStatusText.style.color = '#FFD700';
            
            // Gửi yêu cầu mua key
            fetch('muakey.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'ajax=1&key_type=' + encodeURIComponent(currentPurchase.type)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    purchaseStatusIcon.className = 'status-icon status-success';
                    purchaseStatusIcon.innerHTML = '✓';
                    purchaseStatusText.innerHTML = data.message;
                    purchaseStatusText.style.color = '#00ff00';
                    
                    // Cập nhật số dư hiển thị
                    if (data.new_balance !== undefined) {
                        const balanceElements = document.querySelectorAll('.balance-amount');
                        balanceElements.forEach(el => {
                            el.textContent = formatCurrency(data.new_balance) + ' VNĐ';
                        });
                        
                        // Cập nhật trạng thái nút mua
                        updateBuyButtons(data.new_balance);
                        
                        // Cập nhật số dư trong modal
                        document.getElementById('currentBalance').textContent = formatCurrency(data.new_balance) + ' VNĐ';
                    }
                    
                    // Tự động đóng modal sau 8 giây
                    setTimeout(() => {
                        closePurchaseModal();
                    }, 8000);
                    
                } else {
                    purchaseStatusIcon.className = 'status-icon status-error';
                    purchaseStatusIcon.innerHTML = '✗';
                    purchaseStatusText.textContent = data.message;
                    purchaseStatusText.style.color = '#ff3e3e';
                    
                    // Reset sau 3 giây
                    setTimeout(() => {
                        purchaseStatusMessage.style.display = 'none';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                purchaseStatusIcon.className = 'status-icon status-error';
                purchaseStatusIcon.innerHTML = '✗';
                purchaseStatusText.textContent = 'Lỗi kết nối! Vui lòng thử lại.';
                purchaseStatusText.style.color = '#ff3e3e';
                
                setTimeout(() => {
                    purchaseStatusMessage.style.display = 'none';
                }, 3000);
            });
        };
        
        function updateBuyButtons(newBalance) {
            const buttons = document.querySelectorAll('.buy-btn');
            buttons.forEach(btn => {
                const match = btn.getAttribute('onclick')?.match(/\d+/g);
                if (match && match.length >= 2) {
                    const price = parseInt(match[1]);
                    if (price > newBalance) {
                        btn.disabled = true;
                        btn.style.opacity = '0.5';
                    } else {
                        btn.disabled = false;
                        btn.style.opacity = '1';
                    }
                }
            });
        }
        
        // Page load
        window.addEventListener('load', () => {
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.3s ease';
            
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 100);
        });
    </script>
</body>
</html>