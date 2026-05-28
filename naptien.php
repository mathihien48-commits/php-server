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
$DEPOSIT_FILE = 'pending_deposits.json';
$balance = 0;
$vip_level = 1;

// Load thông tin người dùng
$all_users = [];
if (file_exists($USER_FILE)) {
    $jsonContent = file_get_contents($USER_FILE);
    $all_users = json_decode($jsonContent, true);
    
    if ($all_users !== null && is_array($all_users)) {
        foreach ($all_users as $user) {
            if (isset($user['username']) && $user['username'] === $username) {
                $vip_level = $user['vip_level'] ?? 1;
                $avatar = $user['avatar'] ?? $avatar;
                $user_id = $user['id'] ?? $user_id;
                $balance = $user['balance'] ?? 0;
                break;
            }
        }
    }
}

// Format balance for display
$display_balance = number_format($balance, 0, '', '');

// Lấy lịch sử nạp tiền của người dùng hiện tại
$deposit_history = [];
if (file_exists($DEPOSIT_FILE)) {
    $deposit_data = file_get_contents($DEPOSIT_FILE);
    $all_deposits = json_decode($deposit_data, true) ?: [];
    
    // Lọc theo username và sắp xếp theo thời gian mới nhất
    $user_deposits = array_filter($all_deposits, function($deposit) use ($username) {
        return isset($deposit['username']) && $deposit['username'] === $username;
    });
    
    // Sắp xếp theo thời gian giảm dần (mới nhất trước)
    usort($user_deposits, function($a, $b) {
        return strtotime($b['created_at'] ?? '') - strtotime($a['created_at'] ?? '');
    });
    
    $deposit_history = $user_deposits;
}

$is_admin = ($username === 'tiendat');

// ========== CẤU HÌNH API GACHTHE1S.COM ==========
$PARTNER_ID = '12458174723';
$PARTNER_KEY = 'cc';
$API_URL = 'https://gachthe1s.com/chargingws/v2';

// ========== HÀM GHI LOG ==========
function writeLog($message) {
    $logFile = 'api_log.txt';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

// ========== HÀM CẬP NHẬT SỐ DƯ NGƯỜI DÙNG ==========
function updateUserBalance($username, $amount) {
    global $USER_FILE, $all_users;
    
    if (empty($all_users)) {
        return false;
    }
    
    $updated = false;
    foreach ($all_users as &$user) {
        if (isset($user['username']) && $user['username'] === $username) {
            // Cập nhật số dư
            $user['balance'] = ($user['balance'] ?? 0) + $amount;
            
            // Cập nhật tổng đã nạp
            $user['total_deposited'] = ($user['total_deposited'] ?? 0) + $amount;
            
            // Cập nhật thời gian nạp cuối
            $user['last_deposit'] = date('Y-m-d H:i:s');
            $updated = true;
            break;
        }
    }
    
    if ($updated) {
        // Lưu lại file nguoidung.json
        file_put_contents($USER_FILE, json_encode($all_users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Cập nhật session
        $_SESSION['balance'] = $all_users[array_search($username, array_column($all_users, 'username'))]['balance'];
        
        // Cập nhật biến $balance hiện tại
        global $balance;
        $balance = $_SESSION['balance'];
    }
    
    return $updated;
}

// ========== HÀM CẬP NHẬT TRẠNG THÁI NẠP TIỀN ==========
function updateDepositStatus($deposit_id, $status, $admin_notes = '') {
    global $DEPOSIT_FILE;
    
    if (!file_exists($DEPOSIT_FILE)) {
        return false;
    }
    
    $deposit_data = file_get_contents($DEPOSIT_FILE);
    $all_deposits = json_decode($deposit_data, true) ?: [];
    
    $updated = false;
    foreach ($all_deposits as &$deposit) {
        if (isset($deposit['id']) && $deposit['id'] === $deposit_id) {
            $deposit['status'] = $status;
            $deposit['updated_at'] = date('Y-m-d H:i:s');
            if (!empty($admin_notes)) {
                $deposit['admin_notes'] = $admin_notes;
            }
            $updated = true;
            break;
        }
    }
    
    if ($updated) {
        file_put_contents($DEPOSIT_FILE, json_encode($all_deposits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    return $updated;
}

// ========== XỬ LÝ NẠP TIỀN (GỬI THẺ TỰ ĐỘNG) ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    $amount = isset($_POST['amount']) ? intval($_POST['amount']) : 0;
    $card_serial = trim($_POST['card_serial'] ?? '');
    $card_code = trim($_POST['card_code'] ?? '');
    $card_type = $_POST['card_type'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    
    $valid_amounts = [20000, 50000, 100000, 200000, 500000, 1000000];
    
    // Kiểm tra dữ liệu đầu vào
    if (!in_array($amount, $valid_amounts)) {
        echo json_encode([
            'success' => false,
            'message' => "❌ Số tiền không hợp lệ. Vui lòng chọn một trong các mệnh giá: 20,000, 50,000, 100,000, 200,000, 500,000, 1,000,000 VND"
        ]);
        exit;
    }
    
    if (empty($card_serial) || !preg_match('/^[0-9]{10,20}$/', $card_serial)) {
        echo json_encode([
            'success' => false,
            'message' => "❌ Số seri thẻ không hợp lệ (cần 10-20 số)"
        ]);
        exit;
    }
    
    if (empty($card_code) || !preg_match('/^[0-9]{10,20}$/', $card_code)) {
        echo json_encode([
            'success' => false,
            'message' => "❌ Mã thẻ không hợp lệ (cần 10-20 số)"
        ]);
        exit;
    }
    
    if (empty($card_type)) {
        echo json_encode([
            'success' => false,
            'message' => "❌ Vui lòng chọn loại thẻ"
        ]);
        exit;
    }
    
    // Kiểm tra xem thẻ đã được sử dụng chưa
    $card_already_used = false;
    if (file_exists($DEPOSIT_FILE)) {
        $deposit_data = file_get_contents($DEPOSIT_FILE);
        $all_deposits = json_decode($deposit_data, true) ?: [];
        
        foreach ($all_deposits as $deposit) {
            if (isset($deposit['card_code']) && $deposit['card_code'] === $card_code) {
                $card_already_used = true;
                break;
            }
        }
    } else {
        $all_deposits = [];
    }
    
    if ($card_already_used) {
        echo json_encode([
            'success' => false,
            'message' => "❌ Mã thẻ này đã được sử dụng. Vui lòng kiểm tra lại!"
        ]);
        exit;
    }
    
    // Tạo ID cho giao dịch
    $deposit_id = 'DEP_' . time() . '_' . substr(md5(uniqid()), 0, 8);
    $created_at = date('Y-m-d H:i:s');
    
    // ========== GỬI THẺ ĐẾN GACHTHE1S.COM ==========
    $api_result = null;
    
    // Map card_type sang định dạng API (VIETTEL, VINAPHONE, MOBIFONE)
    $telco_map = [
        'viettel' => 'VIETTEL',
        'mobifone' => 'MOBIFONE',
        'vinaphone' => 'VINAPHONE'
    ];
    
    $telco = $telco_map[$card_type] ?? 'VIETTEL';
    
    // Tạo request_id và chữ ký ĐÚNG THEO API GACHTHE1S
    // SIGN = md5(partner_key + code + serial) - THEO DOCS
    $request_id = time() . rand(1000, 9999);
    $sign = md5($PARTNER_KEY . $card_code . $card_serial);
    
    // Ghi log để debug
    writeLog("=== BẮT ĐẦU GỬI THẺ ===");
    writeLog("User: {$username}");
    writeLog("Amount: {$amount}");
    writeLog("Telco: {$telco}");
    writeLog("Serial: {$card_serial}");
    writeLog("Code: {$card_code}");
    writeLog("Request ID: {$request_id}");
    writeLog("Sign: {$sign}");
    writeLog("Partner ID: {$PARTNER_ID}");
    
    // Dữ liệu gửi đi - ĐÚNG FORMAT API GACHTHE1S
    $postData = [
        'command'    => 'charging',
        'partner_id' => $PARTNER_ID,
        'request_id' => $request_id,
        'telco'      => $telco,
        'amount'     => $amount,
        'serial'     => $card_serial,
        'code'       => $card_code,
        'sign'       => $sign
    ];
    
    // Log dữ liệu gửi đi (ẩn mã thẻ)
    $logData = $postData;
    $logData['code'] = substr($card_code, 0, 4) . '***' . substr($card_code, -4);
    writeLog("Data gửi đi: " . json_encode($logData));
    
    // Gọi API - Sử dụng đúng format
    $ch = curl_init($API_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData)); // Dùng http_build_query
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    $curl_errno = curl_errno($ch);
    
    // Ghi log response
    writeLog("HTTP Code: {$http_code}");
    writeLog("Curl Error: {$curl_error}");
    writeLog("Curl Errno: {$curl_errno}");
    writeLog("Response: {$response}");
    
    if ($curl_errno) {
        $error = curl_error($ch);
        curl_close($ch);
        
        // Nếu API lỗi, chuyển sang chờ duyệt thủ công
        $status = 'pending';
        $admin_notes = "⏳ Lỗi kết nối API: " . $curl_error . " (Errno: $curl_errno)";
        $api_result = ['error' => $error, 'http_code' => $http_code];
        
        writeLog("Lỗi curl: {$error}");
    } else {
        curl_close($ch);
        
        // Parse response
        $api_result = json_decode($response, true);
        
        if ($api_result === null) {
            // Nếu response không phải JSON
            writeLog("Response không phải JSON: {$response}");
            $api_result = ['raw_response' => $response];
            $status = 'pending';
            $admin_notes = "⏳ API trả về dữ liệu không hợp lệ";
        } else {
            // Log API result
            writeLog("API Result: " . json_encode($api_result));
            
            // Xử lý kết quả từ API
            $status_code = $api_result['status'] ?? 0;
            $message = $api_result['message'] ?? '';
            
            switch($status_code) {
                case 1: // Thẻ thành công đúng mệnh giá
                    $status = 'success';
                    $admin_notes = "✅ Thành công đúng mệnh giá - " . date('H:i:s d/m/Y');
                    updateUserBalance($username, $amount);
                    break;
                    
                case 2: // Thẻ thành công sai mệnh giá
                    $status = 'success';
                    $real_amount = $api_result['amount'] ?? $amount;
                    $admin_notes = "⚠️ Thành công sai mệnh giá - Thực nhận: " . number_format($real_amount) . " VND";
                    updateUserBalance($username, $real_amount);
                    break;
                    
                case 3: // Thẻ lỗi
                    $status = 'error';
                    $admin_notes = "❌ Thẻ lỗi - {$message}";
                    break;
                    
                case 4: // Hệ thống bảo trì
                    $status = 'pending';
                    $admin_notes = "🔧 Hệ thống bảo trì - {$message}";
                    break;
                    
                case 99: // Đang chờ xử lý
                    $status = 'pending';
                    $admin_notes = "⏳ Đang chờ xử lý - {$message}";
                    break;
                    
                case 100: // Gửi thẻ thất bại
                    $status = 'error';
                    $admin_notes = "❌ Gửi thẻ thất bại - {$message}";
                    break;
                    
                default:
                    $status = 'pending';
                    $admin_notes = "⏳ Trạng thái không xác định: {$status_code} - {$message}";
            }
        }
    }
    
    // Lưu thông tin giao dịch
    $new_deposit = [
        'id' => $deposit_id,
        'username' => $username,
        'amount' => $amount,
        'card_serial' => $card_serial,
        'card_code' => $card_code,
        'card_type' => $card_type,
        'status' => $status,
        'created_at' => $created_at,
        'updated_at' => $created_at,
        'notes' => $notes,
        'admin_notes' => $admin_notes,
        'api_result' => $api_result,
        'request_id' => $request_id,
        'partner_id' => $PARTNER_ID
    ];
    
    $all_deposits[] = $new_deposit;
    
    // Lưu vào file
    if (file_put_contents($DEPOSIT_FILE, json_encode($all_deposits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        // Cập nhật lại trạng thái nếu cần
        if ($status === 'success') {
            updateDepositStatus($deposit_id, $status, $admin_notes);
        }
        
        // Thông báo tùy theo kết quả
        if ($status === 'success') {
            $message_html = "✅ Nạp tiền thành công ngay lập tức!<br><br>
                           <strong>Mã giao dịch:</strong> $deposit_id<br>
                           <strong>Số tiền:</strong> " . number_format($amount) . " VND<br>
                           <strong>Loại thẻ:</strong> " . ucfirst($card_type) . "<br>
                           <strong>Trạng thái:</strong> Thành công (Tự động)<br><br>
                           Tiền đã được cộng vào tài khoản của bạn.";
        } elseif ($status === 'pending') {
            $message_html = "✅ Yêu cầu nạp tiền đã được gửi thành công!<br><br>
                           <strong>Mã giao dịch:</strong> $deposit_id<br>
                           <strong>Số tiền:</strong> " . number_format($amount) . " VND<br>
                           <strong>Loại thẻ:</strong> " . ucfirst($card_type) . "<br><br>
                           Hệ thống đang xử lý thẻ...<br>
                           <strong>Trạng thái:</strong> " . ($api_result['message'] ?? 'Đang xử lý') . "<br><br>
                           Bạn có thể theo dõi trạng thái ở mục <strong>Lịch sử nạp tiền</strong> bên dưới.";
        } else {
            $message_html = "❌ Nạp tiền thất bại!<br><br>
                           <strong>Mã giao dịch:</strong> $deposit_id<br>
                           <strong>Số tiền:</strong> " . number_format($amount) . " VND<br>
                           <strong>Loại thẻ:</strong> " . ucfirst($card_type) . "<br>
                           <strong>Lý do:</strong> " . ($api_result['message'] ?? 'Thẻ lỗi') . "<br><br>
                           Vui lòng kiểm tra lại thông tin thẻ hoặc liên hệ hỗ trợ.";
        }
        
        echo json_encode([
            'success' => true,
            'message' => $message_html,
            'status' => $status,
            'deposit_id' => $deposit_id
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => "❌ Lỗi hệ thống khi lưu dữ liệu. Vui lòng thử lại sau!"
        ]);
    }
    
    writeLog("=== KẾT THÚC XỬ LÝ ===\n");
    exit;
}

function format_currency($amount) {
    return number_format(floatval($amount), 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>NẠP TIỀN - XUÂN BÍNH NGỌ 2026</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Dancing+Script:wght@400;500;600;700&family=Inter:wght@400;500;600&family=Be+Vietnam+Pro:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --gold: #FFD700;
            --red: #ff3e3e;
            --orange: #FF6B35;
            --dark: #0a0a0a;
            --dark-card: #1e1e1e;
            --dark-border: #333;
            --dark-text: #f5f5f5;
            --dark-text-secondary: #aaa;
            --gradient-primary: linear-gradient(135deg, var(--red), var(--orange));
            --gradient-gold: linear-gradient(135deg, var(--gold), #ffaa00);
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.5);
            --shadow-md: 0 6px 20px rgba(0, 0, 0, 0.6);
            --shadow-lg: 0 12px 32px rgba(0, 0, 0, 0.7);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #000;
            color: var(--dark-text);
            min-height: 100vh;
            overflow-x: hidden;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(139, 0, 0, 0.3) 0%, transparent 40%),
                radial-gradient(circle at 80% 70%, rgba(255, 107, 53, 0.2) 0%, transparent 40%);
        }

        /* Header - Giống muakey.php */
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
            box-shadow: var(--shadow-sm);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: var(--gradient-primary);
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
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Menu Button - Giống muakey.php */
        .menu-btn {
            background: var(--gradient-primary);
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
            max-width: 1200px;
            margin: 100px auto 30px;
            padding: 0 20px;
        }

        /* User Card - Giống muakey.php */
        .user-card {
            background: rgba(30, 30, 30, 0.9);
            border-radius: 25px;
            padding: 25px;
            margin-bottom: 25px;
            border: 2px solid var(--gold);
            box-shadow: var(--shadow-md);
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
            background: var(--gradient-primary);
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

        /* Deposit Container */
        .deposit-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 1024px) {
            .deposit-container {
                grid-template-columns: 1fr;
            }
        }

        /* Deposit Form */
        .deposit-form-modern {
            background: rgba(30, 30, 30, 0.9);
            border: 2px solid var(--gold);
            border-radius: 25px;
            padding: 30px;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
        }

        .deposit-form-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .conversion-rate-modern {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin: 20px 0 30px 0;
            padding: 16px;
            background: rgba(255, 62, 62, 0.1);
            border-radius: 20px;
            border: 1px solid rgba(255, 62, 62, 0.2);
        }

        .rate-text-modern {
            font-weight: 600;
            color: var(--gold);
        }

        .amount-options-modern {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        @media (max-width: 768px) {
            .amount-options-modern {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .amount-options-modern {
                grid-template-columns: 1fr;
            }
        }

        .amount-option-modern {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--dark-border);
            border-radius: 15px;
            padding: 20px 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .amount-option-modern:hover {
            border-color: var(--gold);
            transform: translateY(-3px);
            box-shadow: var(--shadow-sm);
        }

        .amount-option-modern.selected {
            background: var(--gradient-primary);
            border-color: var(--gold);
            color: white;
        }

        .amount-value-modern {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .amount-bonus-modern {
            font-size: 12px;
            opacity: 0.8;
        }

        .card-type-options-modern {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        @media (max-width: 480px) {
            .card-type-options-modern {
                grid-template-columns: 1fr;
            }
        }

        .card-type-option-modern {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--dark-border);
            border-radius: 15px;
            padding: 15px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .card-type-option-modern:hover {
            border-color: var(--gold);
            transform: translateY(-2px);
        }

        .card-type-option-modern.selected {
            background: var(--gradient-primary);
            border-color: var(--gold);
            color: white;
        }

        .form-group-modern {
            margin-bottom: 20px;
        }

        .form-label-modern {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--gold);
        }

        .form-input-modern {
            width: 100%;
            padding: 15px;
            border: 2px solid var(--dark-border);
            border-radius: 15px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: rgba(0, 0, 0, 0.3);
            color: var(--dark-text);
        }

        .form-input-modern:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(255, 215, 0, 0.1);
        }

        .submit-btn-modern {
            width: 100%;
            padding: 18px;
            background: var(--gradient-primary);
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .submit-btn-modern:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .submit-btn-modern:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Info Box */
        .payment-info-modern {
            background: rgba(30, 30, 30, 0.9);
            border: 2px solid var(--gold);
            border-radius: 25px;
            padding: 30px;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        .payment-info-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .info-box-modern {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--dark-border);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .info-title-modern {
            font-weight: 600;
            color: var(--gold);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-content-modern {
            color: var(--dark-text-secondary);
            line-height: 1.6;
        }

        /* History Section */
        .history-section-modern {
            margin-top: 40px;
            margin-bottom: 40px;
        }

        .history-container-modern {
            background: rgba(30, 30, 30, 0.9);
            border: 2px solid var(--gold);
            border-radius: 25px;
            padding: 25px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .history-table-modern {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .history-table-modern th {
            background: rgba(255, 215, 0, 0.1);
            color: var(--gold);
            font-weight: 600;
            text-align: left;
            padding: 15px;
            border-bottom: 2px solid var(--dark-border);
            font-size: 14px;
        }

        .history-table-modern td {
            padding: 15px;
            border-bottom: 1px solid var(--dark-border);
            vertical-align: middle;
            font-size: 13px;
            color: var(--dark-text-secondary);
        }

        .history-table-modern tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        .history-table-modern tr:last-child td {
            border-bottom: none;
        }

        .status-badge-modern {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            gap: 5px;
        }

        .status-pending-modern {
            background: rgba(255, 193, 7, 0.15);
            color: #ff9800;
        }

        .status-success-modern {
            background: rgba(76, 175, 80, 0.15);
            color: #4caf50;
        }

        .status-error-modern {
            background: rgba(244, 67, 54, 0.15);
            color: #f44336;
        }

        .btn-detail-modern {
            background: rgba(255, 215, 0, 0.1);
            border: 1px solid rgba(255, 215, 0, 0.3);
            color: var(--gold);
            padding: 8px 15px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-detail-modern:hover {
            background: rgba(255, 215, 0, 0.2);
            transform: translateY(-2px);
        }

        .no-history-modern {
            text-align: center;
            padding: 40px 20px;
            color: var(--dark-text-secondary);
            font-size: 14px;
        }

        .no-history-modern i {
            font-size: 40px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .amount-display-modern {
            font-weight: 600;
            color: var(--gold);
        }

        .time-display-modern {
            color: var(--dark-text-secondary);
            font-size: 12px;
        }

        .search-history-modern {
            margin-bottom: 20px;
        }

        .search-input-modern {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--dark-border);
            border-radius: 15px;
            font-size: 14px;
            background: rgba(0, 0, 0, 0.3);
            color: var(--dark-text);
        }

        /* Section Header */
        .section-header-modern {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .section-title-modern {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--gold);
        }

        .balance-display-modern {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 215, 0, 0.1);
            border: 2px solid rgba(255, 215, 0, 0.3);
            padding: 12px 20px;
            border-radius: 20px;
            color: var(--gold);
            font-weight: 600;
            font-size: 14px;
        }

        /* Menu Sidebar - Giống muakey.php */
        .menu-sidebar {
            position: fixed;
            top: 0;
            left: -300px;
            width: 300px;
            height: 100vh;
            background: rgba(0, 0, 0, 0.95);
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
            background: var(--gradient-primary);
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

        /* Telegram Button - Giống muakey.php */
        .telegram-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background: #229ED9;
            border-radius: 50%;
            color: white;
            font-size: 28px;
            cursor: pointer;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            text-decoration: none;
            animation: float 2.5s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        .telegram-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 10px 30px rgba(34, 158, 217, 0.6);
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
            
            .telegram-btn {
                width: 55px;
                height: 55px;
                font-size: 24px;
                bottom: 15px;
                right: 15px;
            }
            
            .deposit-form-modern, .payment-info-modern {
                padding: 20px;
            }
            
            .section-title-modern {
                font-size: 24px;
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

        /* Loading Spinner */
        .loading-spinner-modern {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.9);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }

        .spinner-modern {
            width: 40px;
            height: 40px;
            border: 3px solid rgba(255, 215, 0, 0.1);
            border-top-color: var(--gold);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="loading-spinner-modern" id="loadingSpinner">
        <div class="spinner-modern"></div>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="logo">
            <div class="logo-icon">💰</div>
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
            
            <a href="muakey.php" class="menu-item">
                <i class="fas fa-key"></i>
                <span>Mua key</span>
            </a>
            
            <a href="naptien.php" class="menu-item active">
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
        
        <!-- Deposit Section -->
        <div class="section-header-modern">
            <h2 class="section-title-modern">Nạp tiền bằng thẻ cào</h2>
            <div class="balance-display-modern">
                <i class="fas fa-wallet"></i>
                <span>Số dư: <?php echo number_format($balance); ?> VND</span>
            </div>
        </div>
        
        <div class="deposit-container">
            <div class="deposit-form-modern">
                <div class="conversion-rate-modern">
                    <i class="fas fa-exchange-alt"></i>
                    <span class="rate-text-modern">1 VND = 1 VND</span>
                    <i class="fas fa-info-circle" title="Ví dụ: Nạp 100.000 VND nhận được 100.000 VND"></i>
                </div>
                
                <form method="POST" action="" id="depositForm">
                    <input type="hidden" name="ajax" value="1">
                    
                    <div class="form-group-modern">
                        <label class="form-label-modern">Chọn số tiền:</label>
                        <div class="amount-options-modern">
                            <div class="amount-option-modern" data-amount="20000">
                                <div class="amount-value-modern">20.000 ₫</div>
                                <div class="amount-bonus-modern">+ 20.000 VND</div>
                            </div>
                            <div class="amount-option-modern" data-amount="50000">
                                <div class="amount-value-modern">50.000 ₫</div>
                                <div class="amount-bonus-modern">+ 50.000 VND</div>
                            </div>
                            <div class="amount-option-modern" data-amount="100000">
                                <div class="amount-value-modern">100.000 ₫</div>
                                <div class="amount-bonus-modern">+ 100.000 VND</div>
                            </div>
                            <div class="amount-option-modern" data-amount="200000">
                                <div class="amount-value-modern">200.000 ₫</div>
                                <div class="amount-bonus-modern">+ 200.000 VND</div>
                            </div>
                            <div class="amount-option-modern" data-amount="500000">
                                <div class="amount-value-modern">500.000 ₫</div>
                                <div class="amount-bonus-modern">+ 500.000 VND</div>
                            </div>
                            <div class="amount-option-modern" data-amount="1000000">
                                <div class="amount-value-modern">1.000.000 ₫</div>
                                <div class="amount-bonus-modern">+ 1.000.000 VND</div>
                            </div>
                        </div>
                        <input type="hidden" name="amount" id="selectedAmount" required>
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">Loại thẻ:</label>
                        <div class="card-type-options-modern">
                            <div class="card-type-option-modern" data-card-type="viettel">
                                <div class="payment-icon">
                                    <i class="fas fa-sim-card"></i>
                                </div>
                                <div class="payment-name">Viettel</div>
                            </div>
                            <div class="card-type-option-modern" data-card-type="mobifone">
                                <div class="payment-icon">
                                    <i class="fas fa-sim-card"></i>
                                </div>
                                <div class="payment-name">Mobifone</div>
                            </div>
                            <div class="card-type-option-modern" data-card-type="vinaphone">
                                <div class="payment-icon">
                                    <i class="fas fa-sim-card"></i>
                                </div>
                                <div class="payment-name">Vinaphone</div>
                            </div>
                        </div>
                        <input type="hidden" name="card_type" id="selectedCardType" required>
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">Số seri thẻ:</label>
                        <input type="text" name="card_serial" class="form-input-modern" placeholder="Nhập số seri thẻ (10-20 số)" required maxlength="20" pattern="[0-9]{10,20}">
                        <small style="color: #666; font-size: 12px; display: block; margin-top: 5px;">VD: 100000000000001 (10-20 số)</small>
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">Mã thẻ:</label>
                        <input type="text" name="card_code" class="form-input-modern" placeholder="Nhập mã thẻ (10-20 số)" required maxlength="20" pattern="[0-9]{10,20}">
                        <small style="color: #666; font-size: 12px; display: block; margin-top: 5px;">VD: 123456789012 (10-20 số)</small>
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">Ghi chú (tùy chọn):</label>
                        <textarea name="notes" class="form-input-modern" rows="3" placeholder="Ghi chú thêm (nếu có)"></textarea>
                    </div>

                    <button type="submit" class="submit-btn-modern" id="submitBtn">
                        <i class="fas fa-coins"></i> Gửi yêu cầu nạp tiền
                    </button>
                </form>
            </div>

            <div class="payment-info-modern">
                <div class="info-box-modern">
                    <div class="info-title-modern">
                        <i class="fas fa-info-circle"></i>
                        Thông báo hệ thống
                    </div>
                    <div class="info-content-modern">
                        <p>✅ <strong>HỆ THỐNG ĐÃ HOẠT ĐỘNG TRỞ LẠI</strong></p>
                        <p>• Thẻ cào điện thoại đã được hỗ trợ</p>
                        <p>• Tự động duyệt qua gachthe1s.com</p>
                        <p>• Thời gian xử lý: 30-60 giây</p>
                    </div>
                </div>

                <div class="info-box-modern">
                    <div class="info-title-modern">
                        <i class="fas fa-credit-card"></i>
                        Thẻ cào điện thoại
                    </div>
                    <div class="info-content-modern">
                        <p>Hỗ trợ các loại thẻ:</p>
                        <p>✅ Viettel (Tự động duyệt)</p>
                        <p>✅ Mobifone (Tự động duyệt)</p>
                        <p>✅ Vinaphone (Tự động duyệt)</p>
                        <p><strong>Lưu ý:</strong></p>
                        <p>• Chỉ nhận thẻ mệnh giá: 20k, 50k, 100k, 200k, 500k, 1tr</p>
                        <p>• Nhập đúng seri và mã thẻ (10-20 số)</p>
                        <p>• Giữ lại thẻ để đối chiếu nếu cần</p>
                    </div>
                </div>

                <div class="info-box-modern">
                    <div class="info-title-modern">
                        <i class="fas fa-bolt"></i>
                        Quy trình xử lý tự động
                    </div>
                    <div class="info-content-modern">
                        <p>1. Nhập đầy đủ thông tin thẻ</p>
                        <p>2. Bấm "Gửi yêu cầu nạp tiền"</p>
                        <p>3. <strong>Hệ thống tự động duyệt</strong> (30-60s)</p>
                        <p>4. Tiền được cộng ngay nếu thẻ đúng</p>
                        <p>5. Nhận thông báo kết quả ngay lập tức</p>
                    </div>
                </div>

                <div class="info-box-modern">
                    <div class="info-title-modern">
                        <i class="fas fa-headset"></i>
                        Hỗ trợ
                    </div>
                    <div class="info-content-modern">
                        <p>⏰ Thời gian hỗ trợ: 24/7</p>
                        <p>📞 Hotline: @tiendataox</p>
                        <p>📧 Email: @tiendataox</p>
                        <p><em>Vui lòng cung cấp mã giao dịch khi cần hỗ trợ</em></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Phần lịch sử nạp tiền -->
        <div class="history-section-modern">
            <div class="section-header-modern">
                <h2 class="section-title-modern">Lịch sử nạp tiền</h2>
                <div class="balance-display-modern">
                    <i class="fas fa-history"></i>
                    <span>Tổng giao dịch: <?php echo count($deposit_history); ?></span>
                </div>
            </div>
            
            <div class="history-container-modern">
                <div class="search-history-modern">
                    <input type="text" id="historySearch" class="search-input-modern" placeholder="Tìm kiếm theo mã GD, số tiền, trạng thái...">
                </div>
                
                <?php if (empty($deposit_history)): ?>
                    <div class="no-history-modern">
                        <i class="fas fa-history"></i>
                        <p>Bạn chưa có giao dịch nạp tiền nào.</p>
                        <p>Hãy thực hiện giao dịch đầu tiên!</p>
                    </div>
                <?php else: ?>
                    <table class="history-table-modern" id="historyTable">
                        <thead>
                            <tr>
                                <th>Mã GD</th>
                                <th>Thời gian</th>
                                <th>Số tiền</th>
                                <th>Loại thẻ</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($deposit_history as $deposit): ?>
                                <?php 
                                $status_class = '';
                                $status_text = '';
                                $status_icon = '';
                                switch ($deposit['status'] ?? 'pending') {
                                    case 'pending':
                                        $status_class = 'status-pending-modern';
                                        $status_text = 'Chờ duyệt';
                                        $status_icon = '⏳';
                                        break;
                                    case 'success':
                                        $status_class = 'status-success-modern';
                                        $status_text = 'Thành công';
                                        $status_icon = '✅';
                                        break;
                                    case 'error':
                                        $status_class = 'status-error-modern';
                                        $status_text = 'Thẻ sai';
                                        $status_icon = '❌';
                                        break;
                                    default:
                                        $status_class = 'status-pending-modern';
                                        $status_text = 'Chờ duyệt';
                                        $status_icon = '⏳';
                                }
                                ?>
                                <tr class="deposit-row" data-id="<?php echo htmlspecialchars($deposit['id'] ?? ''); ?>">
                                    <td><strong><?php echo substr($deposit['id'] ?? '', 0, 12) . '...'; ?></strong></td>
                                    <td>
                                        <div class="time-display-modern">
                                            <?php echo date('d/m/Y', strtotime($deposit['created_at'] ?? '')); ?>
                                            <br>
                                            <?php echo date('H:i', strtotime($deposit['created_at'] ?? '')); ?>
                                        </div>
                                    </td>
                                    <td class="amount-display-modern"><?php echo number_format($deposit['amount'] ?? 0); ?> ₫</td>
                                    <td>
                                        <?php 
                                        $card_type_text = '';
                                        switch ($deposit['card_type'] ?? '') {
                                            case 'viettel': $card_type_text = 'Viettel'; break;
                                            case 'mobifone': $card_type_text = 'Mobifone'; break;
                                            case 'vinaphone': $card_type_text = 'Vinaphone'; break;
                                            default: $card_type_text = $deposit['card_type'] ?? '';
                                        }
                                        echo $card_type_text;
                                        ?>
                                    </td>
                                    <td>
                                        <span class="status-badge-modern <?php echo $status_class; ?>">
                                            <?php echo $status_icon; ?> <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn-detail-modern" onclick="showDepositDetail(<?php echo htmlspecialchars(json_encode($deposit), ENT_QUOTES, 'UTF-8'); ?>)">
                                            <i class="fas fa-eye"></i> Xem
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Telegram Button -->
    <a href="https://t.me/tiendataox" target="_blank" class="telegram-btn">
        <i class="fab fa-telegram-plane"></i>
    </a>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Menu Toggle - Giống muakey.php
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
        
        // Escape key to close menu
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                menuSidebar.classList.remove('active');
                menuOverlay.classList.remove('active');
            }
        });

        // Xử lý form nạp tiền
        const amountOptions = document.querySelectorAll('.amount-option-modern');
        const selectedAmountInput = document.getElementById('selectedAmount');
        const cardTypeOptions = document.querySelectorAll('.card-type-option-modern');
        const selectedCardTypeInput = document.getElementById('selectedCardType');
        const form = document.getElementById('depositForm');
        const submitBtn = document.getElementById('submitBtn');
        const submitBtnOriginalHTML = submitBtn.innerHTML;

        // Xử lý chọn số tiền
        amountOptions.forEach(option => {
            option.addEventListener('click', function() {
                amountOptions.forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
                const amount = this.getAttribute('data-amount');
                selectedAmountInput.value = amount;
            });
        });

        // Xử lý chọn loại thẻ
        cardTypeOptions.forEach(option => {
            option.addEventListener('click', function() {
                cardTypeOptions.forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
                const cardType = this.getAttribute('data-card-type');
                selectedCardTypeInput.value = cardType;
            });
        });

        // Tự động chọn mặc định (20k đầu tiên)
        document.addEventListener('DOMContentLoaded', () => {
            if (amountOptions.length > 0 && !selectedAmountInput.value) {
                amountOptions[0].click(); // Chọn 20k
            }
            if (cardTypeOptions.length > 0 && !selectedCardTypeInput.value) {
                cardTypeOptions[0].click(); // Chọn Viettel
            }
        });

        // Xử lý submit form
        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            // Kiểm tra dữ liệu
            if (!selectedAmountInput.value) {
                Swal.fire({
                    icon: 'error',
                    title: 'Thiếu thông tin',
                    text: 'Vui lòng chọn số tiền!',
                    confirmButtonColor: '#FF6B35',
                    background: '#0a0a0a',
                    color: '#fff'
                });
                amountOptions[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            if (!selectedCardTypeInput.value) {
                Swal.fire({
                    icon: 'error',
                    title: 'Thiếu thông tin',
                    text: 'Vui lòng chọn loại thẻ!',
                    confirmButtonColor: '#FF6B35',
                    background: '#0a0a0a',
                    color: '#fff'
                });
                cardTypeOptions[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            const cardSerial = form.querySelector('[name="card_serial"]').value.trim();
            const cardCode = form.querySelector('[name="card_code"]').value.trim();

            // Kiểm tra với regex 10-20 số
            const numberRegex = /^[0-9]{10,20}$/;
            
            if (!cardSerial || !numberRegex.test(cardSerial)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Số seri không hợp lệ',
                    text: 'Số seri thẻ phải có 10-20 số!',
                    confirmButtonColor: '#FF6B35',
                    background: '#0a0a0a',
                    color: '#fff'
                });
                form.querySelector('[name="card_serial"]').focus();
                return;
            }

            if (!cardCode || !numberRegex.test(cardCode)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Mã thẻ không hợp lệ',
                    text: 'Mã thẻ phải có 10-20 số!',
                    confirmButtonColor: '#FF6B35',
                    background: '#0a0a0a',
                    color: '#fff'
                });
                form.querySelector('[name="card_code"]').focus();
                return;
            }

            // Hiển thị loading
            submitBtn.innerHTML = '<div style="display:inline-block;width:20px;height:20px;border:3px solid rgba(255,255,255,0.3);border-radius:50%;border-top-color:white;animation:spin 1s ease-in-out infinite;margin-right:10px;"></div> Đang xử lý tự động...';
            submitBtn.disabled = true;

            try {
                const formData = new FormData(form);
                
                const response = await fetch('naptien.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    if (result.status === 'success') {
                        // Hiển thị thông báo thành công
                        Swal.fire({
                            title: '✅ Nạp tiền thành công!',
                            html: result.message,
                            icon: 'success',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#FF6B35',
                            background: '#0a0a0a',
                            color: '#fff',
                            width: '600px'
                        }).then(() => {
                            // Reset form
                            form.reset();
                            amountOptions.forEach(opt => opt.classList.remove('selected'));
                            cardTypeOptions.forEach(opt => opt.classList.remove('selected'));
                            selectedAmountInput.value = '';
                            selectedCardTypeInput.value = '';
                            
                            // Chọn lại mặc định (20k)
                            if (amountOptions.length > 0) amountOptions[0].click();
                            if (cardTypeOptions.length > 0) cardTypeOptions[0].click();
                            
                            // Reload trang để cập nhật số dư và lịch sử
                            setTimeout(() => {
                                location.reload();
                            }, 1000);
                        });
                    } else if (result.status === 'pending') {
                        // Hiển thị thông báo đang chờ xử lý
                        Swal.fire({
                            title: '⏳ Đang xử lý',
                            html: result.message,
                            icon: 'info',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#FF6B35',
                            background: '#0a0a0a',
                            color: '#fff',
                            width: '600px'
                        }).then(() => {
                            // Reset form
                            form.reset();
                            amountOptions.forEach(opt => opt.classList.remove('selected'));
                            cardTypeOptions.forEach(opt => opt.classList.remove('selected'));
                            selectedAmountInput.value = '';
                            selectedCardTypeInput.value = '';
                            
                            // Chọn lại mặc định (20k)
                            if (amountOptions.length > 0) amountOptions[0].click();
                            if (cardTypeOptions.length > 0) cardTypeOptions[0].click();
                            
                            // Reload trang để cập nhật lịch sử
                            setTimeout(() => {
                                location.reload();
                            }, 1000);
                        });
                    } else {
                        // Hiển thị thông báo lỗi
                        Swal.fire({
                            title: '❌ Nạp tiền thất bại!',
                            html: result.message,
                            icon: 'error',
                            confirmButtonText: 'Thử lại',
                            confirmButtonColor: '#FF6B35',
                            background: '#0a0a0a',
                            color: '#fff',
                            width: '600px'
                        }).then(() => {
                            // Không reset form để người dùng sửa lại
                            form.querySelector('[name="card_serial"]').focus();
                        });
                    }
                } else {
                    // Hiển thị thông báo lỗi
                    Swal.fire({
                        title: '❌ Lỗi!',
                        html: result.message,
                        icon: 'error',
                        confirmButtonText: 'Thử lại',
                        confirmButtonColor: '#FF6B35',
                        background: '#0a0a0a',
                        color: '#fff'
                    });
                }
            } catch (error) {
                console.error('Lỗi kết nối:', error);
                Swal.fire({
                    title: '❌ Lỗi kết nối!',
                    text: 'Không thể kết nối đến máy chủ. Vui lòng thử lại sau!',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#FF6B35',
                    background: '#0a0a0a',
                    color: '#fff'
                });
            } finally {
                // Khôi phục trạng thái nút
                submitBtn.innerHTML = submitBtnOriginalHTML;
                submitBtn.disabled = false;
            }
        });

        // Tìm kiếm trong lịch sử
        const historySearch = document.getElementById('historySearch');
        if (historySearch) {
            historySearch.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = document.querySelectorAll('#historyTable tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            });
        }

        // Hàm hiển thị chi tiết giao dịch
        function showDepositDetail(deposit) {
            let statusBadge = '';
            let statusColor = '';
            switch(deposit.status) {
                case 'pending':
                    statusBadge = '<span style="background:#fff3cd;color:#856404;padding:4px 10px;border-radius:12px;font-size:12px;font-weight:600;">⏳ Chờ duyệt</span>';
                    statusColor = '#ff9800';
                    break;
                case 'success':
                    statusBadge = '<span style="background:#d4edda;color:#155724;padding:4px 10px;border-radius:12px;font-size:12px;font-weight:600;">✅ Thành công</span>';
                    statusColor = '#4caf50';
                    break;
                case 'error':
                    statusBadge = '<span style="background:#f8d7da;color:#721c24;padding:4px 10px;border-radius:12px;font-size:12px;font-weight:600;">❌ Thẻ sai</span>';
                    statusColor = '#f44336';
                    break;
                default:
                    statusBadge = '<span style="background:#e2e3e5;color:#383d41;padding:4px 10px;border-radius:12px;font-size:12px;font-weight:600;">❓ Không xác định</span>';
            }
            
            // Định dạng loại thẻ
            let cardTypeText = '';
            switch(deposit.card_type) {
                case 'viettel': cardTypeText = 'Viettel'; break;
                case 'mobifone': cardTypeText = 'Mobifone'; break;
                case 'vinaphone': cardTypeText = 'Vinaphone'; break;
                default: cardTypeText = deposit.card_type || 'Không xác định';
            }
            
            // Hiển thị thông tin API nếu có
            let apiInfo = '';
            if (deposit.api_result) {
                let apiStatus = '';
                switch(deposit.api_result.status) {
                    case 1: apiStatus = 'Thành công đúng mệnh giá'; break;
                    case 2: apiStatus = 'Thành công sai mệnh giá'; break;
                    case 3: apiStatus = 'Thẻ lỗi'; break;
                    case 4: apiStatus = 'Hệ thống bảo trì'; break;
                    case 99: apiStatus = 'Đang chờ xử lý'; break;
                    case 100: apiStatus = 'Gửi thẻ thất bại'; break;
                    default: apiStatus = 'Không xác định';
                }
                
                apiInfo = `
                <div style="background: #e8f4fd; padding: 15px; border-radius: 12px; margin-bottom: 15px;">
                    <p style="margin: 0 0 8px 0; font-size: 13px; color: #666; font-weight: 600;">Thông tin từ API gachthe1s.com:</p>
                    <p style="margin: 0; font-size: 12px; font-family: monospace;">
                        <strong>Status:</strong> ${deposit.api_result.status} (${apiStatus})<br>
                        <strong>Message:</strong> ${deposit.api_result.message || 'N/A'}<br>
                        <strong>Request ID:</strong> ${deposit.request_id || 'N/A'}<br>
                        <strong>Partner ID:</strong> ${deposit.partner_id || 'N/A'}
                    </p>
                </div>
                `;
            }
            
            const htmlContent = `
                <div style="text-align: left; padding: 10px;">
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <h4 style="margin: 0; color: #FF6B35;">Chi tiết giao dịch</h4>
                            ${statusBadge}
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Mã giao dịch:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px; font-family: monospace;">${deposit.id || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Thời gian:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px;">${deposit.created_at || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Số tiền:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 16px; color: #FF6B35;">${deposit.amount ? deposit.amount.toLocaleString() : '0'} ₫</p>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Loại thẻ:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px;">${cardTypeText}</p>
                            </div>
                        </div>
                    </div>
                    
                    ${apiInfo}
                    
                    <div style="background: #fff5f5; padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 1px solid #ffcccc;">
                        <h5 style="margin-top: 0; margin-bottom: 15px; color: #FF6B35; font-size: 15px;">
                            <i class="fas fa-credit-card"></i> Thông tin thẻ
                        </h5>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Số seri:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px; font-family: monospace;">${deposit.card_serial || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Mã thẻ:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px; font-family: monospace;">${deposit.card_code || 'N/A'}</p>
                            </div>
                        </div>
                    </div>
                    
                    ${deposit.notes ? `
                    <div style="background: #fff9f5; padding: 15px; border-radius: 12px; margin-bottom: 15px;">
                        <p style="margin: 0 0 8px 0; font-size: 13px; color: #666; font-weight: 600;">Ghi chú của bạn:</p>
                        <p style="margin: 0; font-size: 14px;">${deposit.notes}</p>
                    </div>
                    ` : ''}
                    
                    ${deposit.admin_notes ? `
                    <div style="background: #f0f8ff; padding: 15px; border-radius: 12px; margin-bottom: 15px;">
                        <p style="margin: 0 0 8px 0; font-size: 13px; color: #666; font-weight: 600;">Ghi chú hệ thống:</p>
                        <p style="margin: 0; font-size: 14px;">${deposit.admin_notes}</p>
                    </div>
                    ` : ''}
                    
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 12px; margin-top: 20px;">
                        <p style="margin: 0; font-size: 12px; color: #666; text-align: center;">
                            <i class="fas fa-clock"></i> Cập nhật lần cuối: ${deposit.updated_at || deposit.created_at || 'N/A'}
                        </p>
                    </div>
                </div>
            `;
            
            Swal.fire({
                title: 'Chi tiết giao dịch nạp tiền',
                html: htmlContent,
                width: '600px',
                background: '#fff',
                confirmButtonText: 'Đóng',
                confirmButtonColor: '#FF6B35',
                showCloseButton: true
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