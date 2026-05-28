<?php
/**
 * File callback_gachthe1s.com
 * Xử lý kết quả nạp thẻ từ gachthe1s.com gửi về
 */

// ========== CẤU HÌNH API GACHTHE1S.COM ==========
$PARTNER_ID = '12458174723';
$PARTNER_KEY = '7b7a1daf4c8386c6f4390e6a6a27ecca';
$DEPOSIT_FILE = 'pending_deposits.json';
$USER_FILE = 'nguoidung.json';

// ========== HÀM GHI LOG ==========
function writeLog($message) {
    $logFile = 'callback_log.txt';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

// ========== HÀM XÁC THỰC CHỮ KÝ ==========
function verifyCallbackSignature($code, $serial, $callback_sign) {
    global $PARTNER_KEY;
    
    // Theo docs: callback_sign = md5(partner_key + code + serial)
    $stringToSign = $PARTNER_KEY . $code . $serial;
    $calculatedSign = md5($stringToSign);
    
    writeLog("Chữ ký nhận được: {$callback_sign}");
    writeLog("Chữ ký tính toán: {$calculatedSign}");
    writeLog("Chuỗi ký: partner_key + code + serial");
    writeLog("partner_key: " . substr($PARTNER_KEY, 0, 10) . "...");
    writeLog("code: " . substr($code, 0, 4) . "..." . substr($code, -4));
    writeLog("serial: " . substr($serial, 0, 4) . "..." . substr($serial, -4));
    
    return $calculatedSign === $callback_sign;
}

// ========== HÀM CẬP NHẬT SỐ DƯ NGƯỜI DÙNG ==========
function updateUserBalance($username, $amount) {
    global $USER_FILE;
    
    if (!file_exists($USER_FILE)) {
        writeLog("File người dùng không tồn tại: {$USER_FILE}");
        return false;
    }
    
    $jsonContent = file_get_contents($USER_FILE);
    $all_users = json_decode($jsonContent, true);
    
    if ($all_users === null || !is_array($all_users)) {
        writeLog("Lỗi đọc file người dùng");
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
            writeLog("Đã cập nhật số dư cho user: {$username}, số tiền: {$amount}");
            break;
        }
    }
    
    if ($updated) {
        // Lưu lại file nguoidung.json
        file_put_contents($USER_FILE, json_encode($all_users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        writeLog("Lưu file người dùng thành công");
        return true;
    }
    
    writeLog("Không tìm thấy user: {$username} để cập nhật số dư");
    return false;
}

// ========== HÀM CẬP NHẬT TRẠNG THÁI NẠP TIỀN ==========
function updateDepositFromCallback($request_id, $status, $message, $declared_value, $value, $amount, $code, $serial, $telco, $callback_sign) {
    global $DEPOSIT_FILE;
    
    if (!file_exists($DEPOSIT_FILE)) {
        writeLog("File lịch sử nạp tiền không tồn tại: {$DEPOSIT_FILE}");
        return false;
    }
    
    $deposit_data = file_get_contents($DEPOSIT_FILE);
    $all_deposits = json_decode($deposit_data, true) ?: [];
    
    $updated = false;
    $username = '';
    $deposit_id = '';
    
    foreach ($all_deposits as &$deposit) {
        if (isset($deposit['request_id']) && $deposit['request_id'] == $request_id) {
            $old_status = $deposit['status'] ?? '';
            $username = $deposit['username'] ?? '';
            $deposit_id = $deposit['id'] ?? '';
            
            // Map trạng thái từ gachthe1s.com sang hệ thống
            $status_map = [
                1 => 'success',   // Thành công đúng mệnh giá
                2 => 'success',   // Thành công sai mệnh giá
                3 => 'error',     // Thẻ lỗi
                99 => 'pending'   // Đang chờ
            ];
            
            $new_status = $status_map[$status] ?? 'pending';
            $deposit['status'] = $new_status;
            $deposit['updated_at'] = date('Y-m-d H:i:s');
            $deposit['admin_notes'] = "Callback gachthe1s.com - " . date('H:i:s d/m/Y') . 
                                     " - Mã: {$status} - {$message}";
            
            // Thêm thông tin từ callback
            $deposit['callback_data'] = [
                'status' => $status,
                'message' => $message,
                'declared_value' => $declared_value,
                'value' => $value,
                'amount' => $amount,
                'code' => $code,
                'serial' => $serial,
                'telco' => $telco,
                'callback_sign' => $callback_sign,
                'callback_time' => date('Y-m-d H:i:s')
            ];
            
            // Nếu thành công, cập nhật số dư cho user
            if ($new_status === 'success') {
                $deposit_amount = $amount > 0 ? $amount : ($value > 0 ? $value : $declared_value);
                
                if ($username && $deposit_amount > 0) {
                    updateUserBalance($username, $deposit_amount);
                    $deposit['admin_notes'] .= " - Đã cộng tiền tự động: " . number_format($deposit_amount) . " VND";
                }
            }
            
            $updated = true;
            writeLog("Đã cập nhật trạng thái request_id: {$request_id}, từ {$old_status} sang {$new_status}");
            break;
        }
    }
    
    if ($updated) {
        file_put_contents($DEPOSIT_FILE, json_encode($all_deposits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        writeLog("Lưu file lịch sử thành công");
        return ['success' => true, 'username' => $username, 'deposit_id' => $deposit_id];
    } else {
        writeLog("Không tìm thấy request_id: {$request_id} trong hệ thống");
        return ['success' => false, 'error' => 'Không tìm thấy giao dịch'];
    }
}

// ========== XỬ LÝ CALLBACK ==========
writeLog("\n=== BẮT ĐẦU XỬ LÝ CALLBACK ===");

// Đọc dữ liệu JSON từ input
$json_input = file_get_contents('php://input');
writeLog("Raw input: {$json_input}");

if (empty($json_input)) {
    writeLog("LỖI: Không nhận được dữ liệu");
    echo json_encode([
        'status' => 0,
        'message' => 'Không nhận được dữ liệu'
    ]);
    exit;
}

// Parse JSON
$data = json_decode($json_input, true);

if ($data === null) {
    writeLog("LỖI: Dữ liệu JSON không hợp lệ");
    echo json_encode([
        'status' => 0,
        'message' => 'Dữ liệu JSON không hợp lệ'
    ]);
    exit;
}

// Extract data
$status = $data['status'] ?? 0;
$message = $data['message'] ?? '';
$request_id = $data['request_id'] ?? '';
$declared_value = $data['declared_value'] ?? 0;
$value = $data['value'] ?? 0;
$amount = $data['amount'] ?? 0;
$code = $data['code'] ?? '';
$serial = $data['serial'] ?? '';
$telco = $data['telco'] ?? '';
$callback_sign = $data['callback_sign'] ?? '';

writeLog("Dữ liệu nhận được:");
writeLog("status: {$status}");
writeLog("message: {$message}");
writeLog("request_id: {$request_id}");
writeLog("declared_value: {$declared_value}");
writeLog("value: {$value}");
writeLog("amount: {$amount}");
writeLog("code: " . substr($code, 0, 4) . "..." . substr($code, -4));
writeLog("serial: " . substr($serial, 0, 4) . "..." . substr($serial, -4));
writeLog("telco: {$telco}");
writeLog("callback_sign: {$callback_sign}");

// Kiểm tra dữ liệu bắt buộc
if (empty($request_id) || empty($status) || empty($callback_sign) || empty($code) || empty($serial)) {
    writeLog("LỖI: Thiếu tham số bắt buộc");
    echo json_encode([
        'status' => 0,
        'message' => 'Thiếu tham số bắt buộc'
    ]);
    exit;
}

// Xác thực chữ ký
if (!verifyCallbackSignature($code, $serial, $callback_sign)) {
    writeLog("LỖI: Chữ ký không hợp lệ");
    echo json_encode([
        'status' => 0,
        'message' => 'Chữ ký không hợp lệ'
    ]);
    exit;
}

// Cập nhật trạng thái giao dịch
$result = updateDepositFromCallback($request_id, $status, $message, $declared_value, $value, $amount, $code, $serial, $telco, $callback_sign);

if ($result['success']) {
    writeLog("SUCCESS: Đã xử lý callback thành công");
    writeLog("User: " . ($result['username'] ?? 'N/A'));
    writeLog("Deposit ID: " . ($result['deposit_id'] ?? 'N/A'));
    
    echo json_encode([
        'status' => 1,
        'message' => 'Đã nhận và xử lý callback'
    ]);
} else {
    writeLog("ERROR: " . ($result['error'] ?? 'Không thể cập nhật trạng thái giao dịch'));
    
    echo json_encode([
        'status' => 0,
        'message' => $result['error'] ?? 'Không thể xử lý callback'
    ]);
}

writeLog("=== KẾT THÚC XỬ LÝ CALLBACK ===\n");