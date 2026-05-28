<?php
// Bật lỗi để debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// ========== KIỂM TRA ĐĂNG NHẬP ==========
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'] ?? 'Khách';

// CHỈ tài khoản "tiendat" mới có quyền admin
if ($username !== 'tiendat') {
    header("Location: home.php");
    exit();
}

// ========== HÀM ĐỌC/GHI FILE ĐƠN GIẢN ==========
function loadJson($file) {
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([]));
        return [];
    }
    
    $content = file_get_contents($file);
    if ($content === false || empty($content)) {
        return [];
    }
    
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

function saveJson($file, $data) {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($file, $json) !== false;
}

function generateKey($len = 16) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $max = strlen($characters) - 1;
    $key = '';
    
    for ($i = 0; $i < $len; $i++) {
        if ($i > 0 && $i % 4 == 0) {
            $key .= '-';
        }
        $key .= $characters[random_int(0, $max)];
    }
    return $key;
}

function generateCode($len = 12) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $max = strlen($characters) - 1;
    $code = '';
    
    for ($i = 0; $i < $len; $i++) {
        if ($i > 0 && $i % 4 == 0) {
            $code .= '-';
        }
        $code .= $characters[random_int(0, $max)];
    }
    return $code;
}

// File paths
$USER_FILE = 'nguoidung.json';
$KEY_FILE = 'key.json';
$CODES_FILE = 'codes.json';
$DEPOSIT_FILE = 'pending_deposits.json';
$USER_KEY_FILE = 'user_key.json';

// Đảm bảo tất cả file JSON đều tồn tại
$files = [$USER_FILE, $KEY_FILE, $CODES_FILE, $DEPOSIT_FILE, $USER_KEY_FILE];
foreach ($files as $file) {
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([]));
    }
}

// Load dữ liệu ban đầu
$users = loadJson($USER_FILE);
$keys = loadJson($KEY_FILE);
$codes = loadJson($CODES_FILE);
$pending_deposits = loadJson($DEPOSIT_FILE);
$user_keys = loadJson($USER_KEY_FILE);

// ========== XỬ LÝ POST REQUEST ==========
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ========== DUYỆT NẠP TIỀN ==========
    if (isset($_POST['approve_deposit'])) {
        $deposit_id = $_POST['deposit_id'];
        $updated = false;
        
        foreach ($pending_deposits as $index => $deposit) {
            if (isset($deposit['id']) && $deposit['id'] == $deposit_id && $deposit['status'] == 'pending') {
                // Tìm user
                foreach ($users as &$user) {
                    if (isset($user['username']) && $user['username'] == $deposit['username']) {
                        // Cộng tiền
                        $current_balance = isset($user['balance']) ? (int)$user['balance'] : 0;
                        $deposit_amount = isset($deposit['amount']) ? (int)$deposit['amount'] : 0;
                        $user['balance'] = $current_balance + $deposit_amount;
                        
                        // Cập nhật trạng thái deposit
                        $pending_deposits[$index]['status'] = 'success';
                        $pending_deposits[$index]['updated_at'] = date('Y-m-d H:i:s');
                        $pending_deposits[$index]['admin_processed_by'] = $username;
                        $pending_deposits[$index]['admin_notes'] = 'Đã duyệt thành công bởi admin';
                        
                        $updated = true;
                        break 2;
                    }
                }
            }
        }
        
        if ($updated) {
            if (saveJson($USER_FILE, $users) && saveJson($DEPOSIT_FILE, $pending_deposits)) {
                $message = "✅ Đã duyệt nạp tiền thành công!";
                $message_type = 'success';
            } else {
                $message = "❌ Lỗi khi lưu dữ liệu!";
                $message_type = 'error';
            }
        } else {
            $message = "❌ Không tìm thấy yêu cầu nạp tiền!";
            $message_type = 'error';
        }
    }
    
    // ========== TỪ CHỐI NẠP TIỀN ==========
    if (isset($_POST['reject_deposit'])) {
        $deposit_id = $_POST['deposit_id'];
        $admin_notes = $_POST['admin_notes'] ?? '';
        $updated = false;
        
        foreach ($pending_deposits as $index => &$deposit) {
            if (isset($deposit['id']) && $deposit['id'] == $deposit_id && $deposit['status'] == 'pending') {
                $deposit['status'] = 'error';
                $deposit['updated_at'] = date('Y-m-d H:i:s');
                $deposit['admin_processed_by'] = $username;
                $deposit['admin_notes'] = !empty($admin_notes) ? $admin_notes : 'Thẻ không hợp lệ';
                $updated = true;
                break;
            }
        }
        
        if ($updated) {
            if (saveJson($DEPOSIT_FILE, $pending_deposits)) {
                $message = "✅ Đã từ chối yêu cầu nạp tiền!";
                $message_type = 'success';
            } else {
                $message = "❌ Lỗi khi lưu dữ liệu!";
                $message_type = 'error';
            }
        } else {
            $message = "❌ Không tìm thấy yêu cầu nạp tiền!";
            $message_type = 'error';
        }
    }
    
    // ========== TẠO KEY ==========
    if (isset($_POST['create_key'])) {
        $key_owner = $_POST['key_owner'] ?? 'admin';
        $key_type = $_POST['key_type'] ?? 'day';
        $custom_days = isset($_POST['custom_days']) ? (int)$_POST['custom_days'] : 0;
        
        if ($key_type == 'custom') {
            if ($custom_days <= 0) {
                $message = "❌ Vui lòng nhập số ngày hợp lệ!";
                $message_type = 'error';
            } else {
                $days = $custom_days;
                $price = $custom_days * 1000;
                $key_name = "Key $days ngày (tùy chỉnh)";
            }
        } else {
            // Mặc định các loại key
            $key_types = [
                'day' => ['days' => 1, 'price' => 20000, 'name' => 'Key 1 ngày'],
                'week' => ['days' => 7, 'price' => 50000, 'name' => 'Key 1 tuần'],
                'month' => ['days' => 30, 'price' => 100000, 'name' => 'Key 1 tháng'],
                'forever' => ['days' => 36500, 'price' => 100000, 'name' => 'Key Vĩnh viễn']
            ];
            
            if (isset($key_types[$key_type])) {
                $key_info = $key_types[$key_type];
                $days = $key_info['days'];
                $price = $key_info['price'];
                $key_name = $key_info['name'];
            } else {
                $message = "❌ Loại key không hợp lệ!";
                $message_type = 'error';
            }
        }
        
        if (empty($message)) {
            // Tạo key
            $key = generateKey();
            $created_at = date('Y-m-d H:i:s');
            $expiry_date = date('Y-m-d H:i:s', strtotime("+$days days"));
            
            $new_key = [
                'key' => $key,
                'created_by' => $username,
                'created_for' => $key_owner,
                'created_at' => $created_at,
                'expiry_date' => $expiry_date,
                'status' => 'active',
                'used_by' => $key_owner == 'admin' ? '' : $key_owner,
                'used_at' => '',
                'expiry_days' => $days,
                'price' => $price,
                'key_name' => $key_name
            ];
            
            $keys[] = $new_key;
            
            if (saveJson($KEY_FILE, $keys)) {
                $message = "✅ Đã tạo key thành công!<br>";
                $message .= "<strong>Key:</strong> $key<br>";
                $message .= "<strong>Loại:</strong> $key_name<br>";
                $message .= "<strong>Hết hạn:</strong> " . date('d/m/Y H:i', strtotime($expiry_date));
                $message_type = 'success';
            } else {
                $message = "❌ Lỗi khi lưu key!";
                $message_type = 'error';
            }
        }
    }
    
    // ========== TẠO CODE ==========
    if (isset($_POST['create_code'])) {
        $code_type = $_POST['code_type'] ?? 'balance';
        $code_value = (int)($_POST['code_value'] ?? 0);
        $code_name = trim($_POST['code_name'] ?? '');
        $max_uses = (int)($_POST['max_uses'] ?? 1);
        $expiry_days = (int)($_POST['expiry_days'] ?? 0);
        $for_vip_only = isset($_POST['for_vip_only']) && $_POST['for_vip_only'] === 'on';
        $auto_generate = isset($_POST['auto_generate']) && $_POST['auto_generate'] === 'on';
        $custom_code = trim($_POST['custom_code'] ?? '');
        
        if (empty($code_name)) {
            $message = "❌ Vui lòng nhập tên code!";
            $message_type = 'error';
        } elseif ($code_value <= 0) {
            $message = "❌ Giá trị code phải lớn hơn 0!";
            $message_type = 'error';
        } elseif ($max_uses <= 0) {
            $message = "❌ Số lần sử dụng phải lớn hơn 0!";
            $message_type = 'error';
        } else {
            // Tạo mã code
            if ($auto_generate) {
                $code = generateCode();
            } else {
                $code = strtoupper($custom_code);
                if (empty($code)) {
                    $message = "❌ Vui lòng nhập mã code hoặc chọn tự động tạo!";
                    $message_type = 'error';
                }
            }
            
            if (empty($message)) {
                // Kiểm tra mã code đã tồn tại chưa
                $code_exists = false;
                foreach ($codes as $c) {
                    if (isset($c['code']) && strtoupper($c['code']) === strtoupper($code)) {
                        $code_exists = true;
                        break;
                    }
                }
                
                if ($code_exists) {
                    $message = "❌ Mã code đã tồn tại! Vui lòng chọn mã khác.";
                    $message_type = 'error';
                } else {
                    // Tạo expiry date nếu có
                    $expiry_date = '';
                    if ($expiry_days > 0) {
                        $expiry_date = date('Y-m-d H:i:s', strtotime("+$expiry_days days"));
                    }
                    
                    // Tạo thông tin code
                    $new_code = [
                        'code' => $code,
                        'name' => $code_name,
                        'type' => $code_type,
                        'value' => $code_value,
                        'max_uses' => $max_uses,
                        'used_count' => 0,
                        'used' => false,
                        'for_vip_only' => $for_vip_only,
                        'expiry_date' => $expiry_days > 0 ? $expiry_date : null,
                        'created_at' => date('Y-m-d H:i:s'),
                        'created_by' => $username,
                        'used_by' => '',
                        'used_at' => ''
                    ];
                    
                    // Thêm thông tin cụ thể theo loại code
                    if ($code_type === 'vip') {
                        $new_code['vip_days'] = $code_value;
                    }
                    
                    $codes[] = $new_code;
                    
                    if (saveJson($CODES_FILE, $codes)) {
                        $message = "✅ Đã tạo code thành công!<br>";
                        $message .= "<strong>Mã code:</strong> $code<br>";
                        $message .= "<strong>Tên:</strong> $code_name<br>";
                        $message .= "<strong>Loại:</strong> " . ($code_type === 'balance' ? 'Nạp tiền' : 'VIP') . "<br>";
                        $message .= "<strong>Giá trị:</strong> " . number_format($code_value) . ($code_type === 'balance' ? ' VND' : ' ngày');
                        $message_type = 'success';
                    } else {
                        $message = "❌ Lỗi khi lưu code!";
                        $message_type = 'error';
                    }
                }
            }
        }
    }
    
    // ========== XÓA CODE ==========
    if (isset($_POST['delete_code']) && isset($_POST['code_value'])) {
        $code_value = $_POST['code_value'];
        $new_codes = [];
        $deleted = false;
        
        foreach ($codes as $c) {
            if (isset($c['code']) && $c['code'] == $code_value) {
                $deleted = true;
                continue;
            }
            $new_codes[] = $c;
        }
        
        if ($deleted) {
            if (saveJson($CODES_FILE, $new_codes)) {
                $codes = $new_codes;
                $message = "✅ Đã xóa code thành công!";
                $message_type = 'success';
            } else {
                $message = "❌ Lỗi khi xóa code!";
                $message_type = 'error';
            }
        } else {
            $message = "❌ Không tìm thấy code để xóa!";
            $message_type = 'error';
        }
    }
    
    // ========== RESET CODE ==========
    if (isset($_POST['reset_code']) && isset($_POST['code_value'])) {
        $code_value = $_POST['code_value'];
        $updated = false;
        
        foreach ($codes as &$code) {
            if (isset($code['code']) && $code['code'] == $code_value) {
                $code['used'] = false;
                $code['used_by'] = '';
                $code['used_at'] = '';
                $code['used_count'] = 0;
                $updated = true;
                break;
            }
        }
        
        if ($updated) {
            if (saveJson($CODES_FILE, $codes)) {
                $message = "✅ Đã reset code thành công!";
                $message_type = 'success';
            } else {
                $message = "❌ Lỗi khi reset code!";
                $message_type = 'error';
            }
        } else {
            $message = "❌ Không tìm thấy code!";
            $message_type = 'error';
        }
    }
    
    // ========== CỘNG THÊM NGÀY CHO TẤT CẢ KEY ĐÃ KÍCH HOẠT ==========
    if (isset($_POST['add_days_all'])) {
        $add_days = (int)($_POST['add_days'] ?? 0);
        $target_users = $_POST['target_users'] ?? 'all';
        
        if ($add_days <= 0) {
            $message = "❌ Vui lòng nhập số ngày hợp lệ!";
            $message_type = 'error';
        } else {
            $updated_count = 0;
            $updated_users = [];
            
            if ($target_users === 'active') {
                // Chỉ cộng cho key đang hoạt động (chưa hết hạn)
                $current_time = time();
                foreach ($user_keys as &$user_key) {
                    $expiry_time = isset($user_key['expiry_date']) ? strtotime($user_key['expiry_date']) : 0;
                    
                    // Nếu key chưa hết hạn hoặc chưa có expiry_date
                    if ($expiry_time > $current_time || $expiry_time == 0) {
                        if (isset($user_key['expiry_date']) && !empty($user_key['expiry_date'])) {
                            $new_expiry = date('Y-m-d H:i:s', strtotime($user_key['expiry_date'] . " +$add_days days"));
                        } else {
                            $new_expiry = date('Y-m-d H:i:s', strtotime("+$add_days days"));
                        }
                        $user_key['expiry_date'] = $new_expiry;
                        $user_key['last_updated'] = date('Y-m-d H:i:s');
                        $user_key['days_added'] = $add_days;
                        $user_key['updated_by'] = $username;
                        $updated_count++;
                        $updated_users[] = $user_key['username'] ?? 'N/A';
                    }
                }
            } else {
                // Cộng cho tất cả user đã kích hoạt
                foreach ($user_keys as &$user_key) {
                    if (isset($user_key['expiry_date']) && !empty($user_key['expiry_date'])) {
                        $new_expiry = date('Y-m-d H:i:s', strtotime($user_key['expiry_date'] . " +$add_days days"));
                    } else {
                        $new_expiry = date('Y-m-d H:i:s', strtotime("+$add_days days"));
                    }
                    $user_key['expiry_date'] = $new_expiry;
                    $user_key['last_updated'] = date('Y-m-d H:i:s');
                    $user_key['days_added'] = $add_days;
                    $user_key['updated_by'] = $username;
                    $updated_count++;
                    $updated_users[] = $user_key['username'] ?? 'N/A';
                }
            }
            
            if ($updated_count > 0 && saveJson($USER_KEY_FILE, $user_keys)) {
                // Cập nhật expiry_date trong keys.json nếu key đã được sử dụng
                $keys_updated = 0;
                foreach ($keys as &$key) {
                    if (isset($key['used_by']) && !empty($key['used_by']) && isset($key['expiry_date'])) {
                        foreach ($user_keys as $user_key) {
                            if (isset($user_key['key']) && isset($key['key']) && $user_key['key'] == $key['key']) {
                                $key['expiry_date'] = $user_key['expiry_date'];
                                $keys_updated++;
                                break;
                            }
                        }
                    }
                }
                saveJson($KEY_FILE, $keys);
                
                $message = "✅ Đã cộng thêm $add_days ngày cho $updated_count key đã kích hoạt!<br>";
                $message .= "<strong>Người dùng được cộng:</strong> " . implode(', ', array_unique($updated_users));
                $message_type = 'success';
            } else {
                $message = "❌ Không có key nào được cập nhật hoặc lỗi khi lưu dữ liệu!";
                $message_type = 'error';
            }
        }
    }
    
    // ========== CẬP NHẬT USER ==========
    if (isset($_POST['update_user'])) {
        $user_id = (int)$_POST['user_id'];
        $new_username = trim($_POST['username'] ?? '');
        $new_password = trim($_POST['password'] ?? '');
        $new_email = trim($_POST['email'] ?? '');
        $new_balance = (int)($_POST['balance'] ?? 0);
        $new_vip_level = (int)($_POST['vip_level'] ?? 1);
        $new_avatar = $_POST['avatar'] ?? 'nam';
        
        if (empty($new_username)) {
            $message = "❌ Tên đăng nhập không được để trống!";
            $message_type = 'error';
        } else {
            $user_found = false;
            foreach ($users as &$user) {
                if (isset($user['id']) && $user['id'] == $user_id) {
                    $user['username'] = $new_username;
                    if (!empty($new_password)) {
                        $user['password'] = md5($new_password);
                    }
                    $user['email'] = $new_email;
                    $user['balance'] = $new_balance;
                    $user['vip_level'] = $new_vip_level;
                    $user['avatar'] = $new_avatar;
                    $user['updated_at'] = date('Y-m-d H:i:s');
                    $user['updated_by'] = $username;
                    $user_found = true;
                    break;
                }
            }
            
            if ($user_found) {
                if (saveJson($USER_FILE, $users)) {
                    $message = "✅ Đã cập nhật thông tin người dùng thành công!";
                    $message_type = 'success';
                } else {
                    $message = "❌ Lỗi khi lưu dữ liệu!";
                    $message_type = 'error';
                }
            } else {
                $message = "❌ Không tìm thấy người dùng!";
                $message_type = 'error';
            }
        }
    }
    
    // ========== XÓA USER ==========
    if (isset($_POST['delete_user']) && isset($_POST['user_id'])) {
        $user_id = (int)$_POST['user_id'];
        $new_users = [];
        $deleted = false;
        $deleted_username = '';
        
        foreach ($users as $user) {
            if (isset($user['id']) && $user['id'] == $user_id) {
                if ($user['username'] == 'tiendat') {
                    $message = "❌ Không thể xóa tài khoản admin!";
                    $message_type = 'error';
                    $new_users[] = $user;
                    break;
                }
                $deleted_username = $user['username'];
                $deleted = true;
                continue;
            }
            $new_users[] = $user;
        }
        
        if ($deleted) {
            if (saveJson($USER_FILE, $new_users)) {
                $users = $new_users;
                $message = "✅ Đã xóa người dùng '$deleted_username' thành công!";
                $message_type = 'success';
            } else {
                $message = "❌ Lỗi khi xóa người dùng!";
                $message_type = 'error';
            }
        } elseif (empty($message)) {
            $message = "❌ Không tìm thấy người dùng để xóa!";
            $message_type = 'error';
        }
    }
    
    // ========== XÓA KEY ==========
    if (isset($_POST['delete_key']) && isset($_POST['key_value'])) {
        $key_value = $_POST['key_value'];
        $new_keys = [];
        $deleted = false;
        
        foreach ($keys as $k) {
            if (isset($k['key']) && $k['key'] == $key_value) {
                $deleted = true;
                continue;
            }
            $new_keys[] = $k;
        }
        
        if ($deleted) {
            if (saveJson($KEY_FILE, $new_keys)) {
                $keys = $new_keys;
                $message = "✅ Đã xóa key thành công!";
                $message_type = 'success';
            } else {
                $message = "❌ Lỗi khi xóa key!";
                $message_type = 'error';
            }
        } else {
            $message = "❌ Không tìm thấy key để xóa!";
            $message_type = 'error';
        }
    }
    
    // ========== RESET KEY ==========
    if (isset($_POST['reset_key']) && isset($_POST['key_value'])) {
        $key_value = $_POST['key_value'];
        $updated = false;
        
        foreach ($keys as &$key) {
            if (isset($key['key']) && $key['key'] == $key_value) {
                $key['status'] = 'active';
                $key['used_by'] = '';
                $key['used_at'] = '';
                $updated = true;
                break;
            }
        }
        
        if ($updated) {
            if (saveJson($KEY_FILE, $keys)) {
                $message = "✅ Đã reset key thành công!";
                $message_type = 'success';
            } else {
                $message = "❌ Lỗi khi reset key!";
                $message_type = 'error';
            }
        } else {
            $message = "❌ Không tìm thấy key!";
            $message_type = 'error';
        }
    }
    
    // Reload dữ liệu sau khi xử lý POST
    $users = loadJson($USER_FILE);
    $keys = loadJson($KEY_FILE);
    $codes = loadJson($CODES_FILE);
    $pending_deposits = loadJson($DEPOSIT_FILE);
    $user_keys = loadJson($USER_KEY_FILE);
}

// Hàm kiểm tra người dùng có key đang hoạt động hay không
function checkUserHasActiveKey($username, $user_keys) {
    $current_time = time();
    foreach ($user_keys as $user_key) {
        if (isset($user_key['username']) && $user_key['username'] == $username) {
            // Kiểm tra thời hạn
            if (isset($user_key['expiry_date'])) {
                $expiry_time = strtotime($user_key['expiry_date']);
                if ($expiry_time > $current_time) {
                    return [
                        'has_active' => true,
                        'expiry_date' => $user_key['expiry_date'],
                        'key' => $user_key['key'] ?? '',
                        'days_left' => ceil(($expiry_time - $current_time) / (60 * 60 * 24))
                    ];
                }
            }
        }
    }
    return ['has_active' => false];
}

// Hàm lấy thông tin người dùng đang sử dụng key
function getKeyUserInfo($key_value, $user_keys, $users) {
    foreach ($user_keys as $user_key) {
        if (isset($user_key['key']) && $user_key['key'] == $key_value) {
            $username = $user_key['username'] ?? '';
            $user_info = [];
            
            // Tìm thông tin user từ danh sách users
            foreach ($users as $user) {
                if (isset($user['username']) && $user['username'] == $username) {
                    $user_info = $user;
                    break;
                }
            }
            
            // Kiểm tra thời hạn
            $is_active = false;
            if (isset($user_key['expiry_date'])) {
                $expiry_time = strtotime($user_key['expiry_date']);
                $current_time = time();
                $is_active = ($expiry_time > $current_time);
            }
            
            return [
                'username' => $username,
                'user_info' => $user_info,
                'expiry_date' => $user_key['expiry_date'] ?? '',
                'activated_at' => $user_key['activated_at'] ?? '',
                'is_active' => $is_active,
                'all_games' => $user_key['all_games'] ?? false
            ];
        }
    }
    return null;
}

// Thêm trạng thái active_status cho user (kiểm tra xem đã kích hoạt key chưa và key còn hạn không)
foreach ($users as &$user) {
    $check_result = checkUserHasActiveKey($user['username'] ?? '', $user_keys);
    $user['has_activated'] = $check_result['has_active'];
    $user['key_info'] = $check_result;
}

// Sắp xếp keys mới nhất lên đầu
usort($keys, function($a, $b) {
    $timeA = isset($a['created_at']) ? strtotime($a['created_at']) : 0;
    $timeB = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
    return $timeB - $timeA;
});

// Sắp xếp codes mới nhất lên đầu
usort($codes, function($a, $b) {
    $timeA = isset($a['created_at']) ? strtotime($a['created_at']) : 0;
    $timeB = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
    return $timeB - $timeA;
});

// Sắp xếp deposits mới nhất lên đầu
usort($pending_deposits, function($a, $b) {
    $timeA = isset($a['created_at']) ? strtotime($a['created_at']) : 0;
    $timeB = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
    return $timeB - $timeA;
});

// Sắp xếp user_keys mới nhất lên đầu
usort($user_keys, function($a, $b) {
    $timeA = isset($a['activated_at']) ? strtotime($a['activated_at']) : 0;
    $timeB = isset($b['activated_at']) ? strtotime($b['activated_at']) : 0;
    return $timeB - $timeA;
});

// Đếm pending deposits
$pending_count = 0;
$success_count = 0;
$error_count = 0;
foreach ($pending_deposits as $deposit) {
    if (isset($deposit['status'])) {
        if ($deposit['status'] == 'pending') {
            $pending_count++;
        } elseif ($deposit['status'] == 'success') {
            $success_count++;
        } elseif ($deposit['status'] == 'error') {
            $error_count++;
        }
    }
}

// Đếm số user đã kích hoạt (có key còn hạn)
$activated_count = 0;
foreach ($users as $user) {
    if ($user['has_activated']) {
        $activated_count++;
    }
}

// Đếm số code
$total_codes = count($codes);
$active_codes = count(array_filter($codes, fn($c) => isset($c['used']) && $c['used'] === false));
$used_codes = count(array_filter($codes, fn($c) => isset($c['used']) && $c['used'] === true));

// Helper function để escape dữ liệu
function e($string) {
    if (is_array($string)) {
        return htmlspecialchars(implode(', ', $string), ENT_QUOTES, 'UTF-8');
    }
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#000000">
    <link rel="shortcut icon" href="uploads/logo - Copy.png" type="image/x-icon">
    <title>Admin Panel - Tiendat</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --primary-red: #E63946;
            --primary-gold: #FFD700;
            --primary-orange: #FF6B35;
            --light-red: #FF9AA2;
            --light-gold: #FFF5D6;
            --dark-red: #B71C1C;
            --dark-gold: #D4AF37;
            --white: #FFFFFF;
            --light-bg: #FFF9F5;
            --dark: #1A1A1A;
            --gray-light: #F5F5F5;
            --border-color: rgba(230, 57, 70, 0.15);
            --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 8px 24px rgba(230, 57, 70, 0.12);
            --shadow-lg: 0 16px 48px rgba(230, 57, 70, 0.15);
            --gradient-tet: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-orange) 100%);
            --gradient-gold: linear-gradient(135deg, var(--primary-gold) 0%, #FFB347 100%);
            --gradient-light: linear-gradient(135deg, var(--light-bg) 0%, #FFF0EB 100%);
            --radius-sm: 8px;
            --radius-md: 16px;
            --radius-lg: 24px;
            --radius-xl: 32px;
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .admin-section {
            display: none;
        }
        .admin-section.active {
            display: block;
        }
        .nav-btn-active {
            background: linear-gradient(135deg, #E63946, #FF6B35);
            color: white;
            border-color: #E63946;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1;
        }
        .badge-success {
            background: rgba(16, 185, 129, 0.1);
            color: #047857;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: #D97706;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        .badge-danger {
            background: rgba(239, 68, 68, 0.1);
            color: #DC2626;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        .badge-info {
            background: rgba(59, 130, 246, 0.1);
            color: #2563EB;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }
        .badge-secondary {
            background: rgba(107, 114, 128, 0.1);
            color: #4B5563;
            border: 1px solid rgba(107, 114, 128, 0.2);
        }
        .badge-purple {
            background: rgba(139, 92, 246, 0.1);
            color: #7C3AED;
            border: 1px solid rgba(139, 92, 246, 0.2);
        }
        .key-code {
            font-family: 'Courier New', monospace;
            background: #f8f9fa;
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid #dee2e6;
            cursor: pointer;
            font-weight: 600;
            color: #E63946;
            transition: var(--transition);
        }
        .key-code:hover {
            background: #e9ecef;
            transform: scale(1.02);
        }
        .alert {
            padding: 16px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #047857;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #DC2626;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            border-radius: var(--radius-lg);
            padding: 30px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }
        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
        }
        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
            transition: var(--transition);
        }
        .close-modal:hover {
            color: var(--primary-red);
        }
        .table-container {
            overflow-x: auto;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-color);
            margin-top: 20px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        .table th {
            background: var(--gradient-light);
            padding: 16px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid var(--border-color);
            font-size: 14px;
        }
        .table td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }
        .table tr:hover {
            background: rgba(230, 57, 70, 0.05);
        }
        .user-avatar-small {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--gradient-tet);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            font-weight: 600;
            margin-right: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 14px;
        }
        .form-input {
            width: 100%;
            padding: 14px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 15px;
            transition: var(--transition);
            background: var(--light-bg);
        }
        .form-input:focus {
            outline: none;
            border-color: var(--primary-red);
            box-shadow: 0 0 0 3px rgba(230, 57, 70, 0.1);
        }
    </style>
</head>
<body class="text-slate-900 transition-colors duration-300 bg-slate-50 dark:bg-slate-900">
    <!-- Overlay mobile -->
    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/60 z-40 hidden transition-opacity opacity-0 backdrop-blur-sm"></div>

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed left-0 top-0 h-screen w-64 bg-slate-900 text-slate-300 z-50 transition-all lg:translate-x-0 -translate-x-full border-r border-slate-800">
        <div class="flex flex-col h-full py-6">
            <!-- Logo -->
            <div class="px-6 mb-10 flex items-center space-x-3">
                <img src="logo.png" class="w-24 h-17 rounded-custom object-contain" alt="Logo">
                <span class="text-lg font-bold text-white tracking-tight uppercase">tiendat</span>
            </div>
            <!-- Menu -->
            <nav class="flex-1 space-y-1">
                <p class="px-6 text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">Admin Panel</p>
                
                <!-- Dashboard -->
                <button onclick="showSection('dashboard')"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent nav-btn-dashboard">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tổng quan</span>
                </button>

                <!-- Deposits -->
                <button onclick="showSection('deposits')"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent nav-btn-deposits">
                    <i class="fas fa-money-check-alt"></i>
                    <span>Nạp tiền (<?php echo $pending_count; ?>)</span>
                </button>

                <!-- Keys -->
                <button onclick="showSection('keys')"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent nav-btn-keys">
                    <i class="fas fa-key"></i>
                    <span>Key đã tạo</span>
                </button>

                <!-- Activated Keys -->
                <button onclick="showSection('activated-keys')"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent nav-btn-activated-keys">
                    <i class="fas fa-key"></i>
                    <span>Key đã kích hoạt</span>
                </button>

                <!-- Users -->
                <button onclick="showSection('users')"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent nav-btn-users">
                    <i class="fas fa-users"></i>
                    <span>Người dùng</span>
                </button>

                <!-- Create Key -->
                <button onclick="showSection('create-key')"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent nav-btn-create-key">
                    <i class="fas fa-plus-circle"></i>
                    <span>Tạo key mới</span>
                </button>

                <!-- Create Code -->
                <button onclick="showSection('create-code')"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent nav-btn-create-code">
                    <i class="fas fa-gift"></i>
                    <span>Tạo Code</span>
                </button>

                <!-- View Codes -->
                <button onclick="showSection('view-codes')"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent nav-btn-view-codes">
                    <i class="fas fa-list"></i>
                    <span>Danh sách Code</span>
                </button>

                <!-- Add Days -->
                <button onclick="showSection('add-days')"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent nav-btn-add-days">
                    <i class="fas fa-calendar-plus"></i>
                    <span>Cộng ngày</span>
                </button>

                <!-- Back to Home -->
                <a href="home.php"
                   class="w-full flex items-center space-x-3 px-6 py-3 font-medium transition-all text-sm border-l-4
                   text-slate-400 hover:bg-slate-800 hover:text-white border-transparent">
                    <i class="fas fa-home"></i>
                    <span>Về trang chủ</span>
                </a>
            </nav>

            <!-- Profile Section -->
            <div class="mt-auto px-4 py-4 border-t border-slate-800">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3 min-w-0">
                        <!-- Avatar -->
                        <div class="w-9 h-9 flex-shrink-0 rounded-lg bg-red-600 flex items-center justify-center font-bold text-white text-sm shadow-lg shadow-red-900/20">
                            <?php echo strtoupper(substr($username, 0, 1)); ?>
                        </div>
                        <!-- Info -->
                        <div class="flex-1 min-w-0">
                            <p class="text-[12px] font-bold text-white truncate leading-none uppercase tracking-wide">
                                <?php echo e($username); ?>
                            </p>
                            <p class="text-[10px] text-emerald-400 font-bold mt-1">
                                ADMIN
                            </p>
                        </div>
                    </div>
                    <!-- Logout Button -->
                    <a href="logout.php" 
                       class="p-2 text-slate-500 hover:text-red-400 hover:bg-red-400/10 rounded-lg transition-colors"
                       title="Đăng xuất">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="lg:ml-64 flex flex-col min-h-screen">
        <!-- Header -->
        <header class="sticky top-0 z-40 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-8 py-3 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <button onclick="toggleSidebar()" class="lg:hidden p-2 bg-slate-100 dark:bg-slate-800 rounded-custom">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" x2="21" y1="6" y2="6"/><line x1="3" x2="21" y1="12" y2="12"/><line x1="3" x2="21" y1="18" y2="18"/>
                    </svg>
                </button>
                <div class="flex flex-col">
                    <h2 id="page-title" class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">Admin Panel</h2>
                    <div class="flex items-center space-x-2">
                        <p class="text-[10px] text-slate-400 dark:text-slate-500">Xin chào, <?php echo e($username); ?></p>
                    </div>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <button onclick="toggleTheme()" class="w-8 h-8 flex items-center justify-center rounded-custom border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all">
                    <i class="fas fa-moon dark:hidden"></i>
                    <i class="fas fa-sun hidden dark:inline-block text-amber-500"></i>
                </button>
            </div>
        </header>

        <!-- Message Alert -->
        <?php if ($message): ?>
        <div class="mx-8 mt-4 alert <?php echo $message_type === 'success' ? 'alert-success' : 'alert-error'; ?>" id="messageAlert">
            <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <span><?php echo $message; ?></span>
        </div>
        <?php endif; ?>

        <!-- Content Area -->
        <div class="flex-1 p-6 md:p-8 w-full">
            <!-- Dashboard Section -->
            <div id="dashboard-section" class="admin-section active">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-card">
                    <h3 class="text-lg font-bold mb-6 flex items-center">
                        <span class="w-1 h-5 bg-red-600 mr-2"></span>
                        <i class="fas fa-tachometer-alt mr-2"></i> Tổng quan hệ thống
                    </h3>
                    
                    <!-- Stats -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-7 gap-4 mb-8">
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card text-center cursor-pointer hover:shadow-lg transition-shadow" onclick="showSection('users')">
                            <div class="text-2xl font-bold text-red-600"><?php echo count($users); ?></div>
                            <div class="text-xs text-slate-500 uppercase tracking-widest mt-1">Tổng người dùng</div>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card text-center cursor-pointer hover:shadow-lg transition-shadow" onclick="showSection('keys')">
                            <div class="text-2xl font-bold text-red-600"><?php echo count($keys); ?></div>
                            <div class="text-xs text-slate-500 uppercase tracking-widest mt-1">Key đã tạo</div>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card text-center cursor-pointer hover:shadow-lg transition-shadow" onclick="showSection('activated-keys')">
                            <div class="text-2xl font-bold text-red-600"><?php echo count($user_keys); ?></div>
                            <div class="text-xs text-slate-500 uppercase tracking-widest mt-1">Key đã kích hoạt</div>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card text-center cursor-pointer hover:shadow-lg transition-shadow" onclick="showSection('deposits')">
                            <div class="text-2xl font-bold text-red-600"><?php echo $pending_count; ?></div>
                            <div class="text-xs text-slate-500 uppercase tracking-widest mt-1">Chờ duyệt</div>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card text-center cursor-pointer hover:shadow-lg transition-shadow" onclick="showSection('deposits')">
                            <div class="text-2xl font-bold text-red-600"><?php echo $success_count + $error_count; ?></div>
                            <div class="text-xs text-slate-500 uppercase tracking-widest mt-1">Đã xử lý</div>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card text-center cursor-pointer hover:shadow-lg transition-shadow" onclick="showSection('add-days')">
                            <div class="text-2xl font-bold text-red-600"><?php echo $activated_count; ?></div>
                            <div class="text-xs text-slate-500 uppercase tracking-widest mt-1">Đã kích hoạt</div>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card text-center cursor-pointer hover:shadow-lg transition-shadow" onclick="showSection('view-codes')">
                            <div class="text-2xl font-bold text-purple-600"><?php echo $total_codes; ?></div>
                            <div class="text-xs text-slate-500 uppercase tracking-widest mt-1">Tổng Code</div>
                        </div>
                    </div>

                    <!-- Quick Info -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card">
                            <h4 class="text-sm font-bold text-slate-700 dark:text-slate-300 mb-3"><i class="fas fa-users mr-2"></i> Thống kê người dùng</h4>
                            <div class="space-y-2">
                                <p class="text-sm"><span class="font-bold">Tổng số:</span> <?php echo count($users); ?> người dùng</p>
                                <p class="text-sm"><span class="font-bold">Đã kích hoạt key:</span> <?php echo $activated_count; ?> người</p>
                                <p class="text-sm"><span class="font-bold">Chưa kích hoạt:</span> <?php echo count($users) - $activated_count; ?> người</p>
                            </div>
                        </div>
                        
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card">
                            <h4 class="text-sm font-bold text-slate-700 dark:text-slate-300 mb-3"><i class="fas fa-key mr-2"></i> Thống kê key</h4>
                            <div class="space-y-2">
                                <p class="text-sm"><span class="font-bold">Key đã tạo:</span> <?php echo count($keys); ?> key</p>
                                <p class="text-sm"><span class="font-bold">Key đã kích hoạt:</span> <?php echo count($user_keys); ?> key</p>
                                <p class="text-sm"><span class="font-bold">Key chưa sử dụng:</span> <?php echo count(array_filter($keys, fn($k) => empty($k['used_by']))); ?> key</p>
                            </div>
                        </div>
                        
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card">
                            <h4 class="text-sm font-bold text-slate-700 dark:text-slate-300 mb-3"><i class="fas fa-gift mr-2"></i> Thống kê Code</h4>
                            <div class="space-y-2">
                                <p class="text-sm"><span class="font-bold">Tổng số:</span> <?php echo $total_codes; ?> code</p>
                                <p class="text-sm"><span class="font-bold">Còn hoạt động:</span> <?php echo $active_codes; ?> code</p>
                                <p class="text-sm"><span class="font-bold">Đã sử dụng:</span> <?php echo $used_codes; ?> code</p>
                            </div>
                        </div>
                        
                        <div class="bg-slate-50 dark:bg-slate-800 p-4 rounded-card">
                            <h4 class="text-sm font-bold text-slate-700 dark:text-slate-300 mb-3"><i class="fas fa-money-bill-wave mr-2"></i> Thống kê nạp tiền</h4>
                            <div class="space-y-2">
                                <p class="text-sm"><span class="font-bold">Chờ duyệt:</span> <?php echo $pending_count; ?> giao dịch</p>
                                <p class="text-sm"><span class="font-bold">Thành công:</span> <?php echo $success_count; ?> giao dịch</p>
                                <p class="text-sm"><span class="font-bold">Thẻ sai:</span> <?php echo $error_count; ?> giao dịch</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Deposits Management Section -->
            <div id="deposits-section" class="admin-section">
                <!-- ... (giữ nguyên phần deposists) ... -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-card">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                        <h3 class="text-lg font-bold mb-4 md:mb-0 flex items-center">
                            <span class="w-1 h-5 bg-red-600 mr-2"></span>
                            <i class="fas fa-money-check-alt mr-2"></i> Quản lý nạp tiền
                            <span class="badge badge-info ml-2"><?php echo count($pending_deposits); ?> giao dịch</span>
                        </h3>
                        <div class="flex space-x-2">
                            <button class="px-4 py-2 bg-blue-100 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-200 transition-colors" onclick="filterDeposits('all')">
                                <i class="fas fa-list mr-1"></i> Tất cả
                            </button>
                            <button class="px-4 py-2 bg-amber-100 text-amber-600 rounded-lg text-sm font-medium hover:bg-amber-200 transition-colors" onclick="filterDeposits('pending')">
                                <i class="fas fa-clock mr-1"></i> Chờ duyệt (<?php echo $pending_count; ?>)
                            </button>
                            <button class="px-4 py-2 bg-emerald-100 text-emerald-600 rounded-lg text-sm font-medium hover:bg-emerald-200 transition-colors" onclick="filterDeposits('success')">
                                <i class="fas fa-check mr-1"></i> Thành công (<?php echo $success_count; ?>)
                            </button>
                            <button class="px-4 py-2 bg-red-100 text-red-600 rounded-lg text-sm font-medium hover:bg-red-200 transition-colors" onclick="filterDeposits('error')">
                                <i class="fas fa-times mr-1"></i> Thẻ sai (<?php echo $error_count; ?>)
                            </button>
                        </div>
                    </div>
                    
                    <!-- Search -->
                    <div class="mb-4">
                        <input type="text" id="depositSearch" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" placeholder="Tìm kiếm giao dịch (username, mã thẻ, seri...)">
                    </div>
                    
                    <!-- Table -->
                    <div class="table-container">
                        <table class="table" id="depositsTable">
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Người dùng</th>
                                    <th>Số tiền</th>
                                    <th>Loại thẻ</th>
                                    <th>Thời gian</th>
                                    <th>Trạng thái</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $stt = 1;
                                foreach ($pending_deposits as $deposit): 
                                ?>
                                <tr class="deposit-row" data-status="<?php echo isset($deposit['status']) ? $deposit['status'] : 'pending'; ?>">
                                    <td><?php echo $stt++; ?></td>
                                    <td>
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 rounded-lg bg-red-600 flex items-center justify-center text-white font-bold text-sm mr-2">
                                                <?php 
                                                $user_avatar = '👨';
                                                foreach ($users as $u) {
                                                    if (isset($u['username']) && isset($deposit['username']) && $u['username'] == $deposit['username']) {
                                                        $user_avatar = (isset($u['avatar']) && $u['avatar'] == 'nu') ? '👩' : '👨';
                                                        break;
                                                    }
                                                }
                                                echo $user_avatar;
                                                ?>
                                            </div>
                                            <?php echo isset($deposit['username']) ? e($deposit['username']) : 'N/A'; ?>
                                        </div>
                                    </td>
                                    <td><strong><?php echo isset($deposit['amount']) ? number_format($deposit['amount']) : 0; ?> VND</strong></td>
                                    <td><?php echo isset($deposit['card_type']) ? e($deposit['card_type']) : 'N/A'; ?></td>
                                    <td><?php echo isset($deposit['created_at']) ? date('H:i d/m', strtotime($deposit['created_at'])) : 'N/A'; ?></td>
                                    <td>
                                        <?php 
                                        $status_class = '';
                                        $status_text = '';
                                        $status_icon = '';
                                        switch ($deposit['status'] ?? 'pending') {
                                            case 'pending':
                                                $status_class = 'badge-warning';
                                                $status_text = 'Chờ duyệt';
                                                $status_icon = '⏳';
                                                break;
                                            case 'success':
                                                $status_class = 'badge-success';
                                                $status_text = 'Thành công';
                                                $status_icon = '✅';
                                                break;
                                            case 'error':
                                                $status_class = 'badge-danger';
                                                $status_text = 'Thẻ sai';
                                                $status_icon = '❌';
                                                break;
                                            default:
                                                $status_class = 'badge-warning';
                                                $status_text = 'Chờ duyệt';
                                                $status_icon = '⏳';
                                        }
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <?php echo $status_icon; ?> <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex space-x-2">
                                            <?php if (($deposit['status'] ?? 'pending') == 'pending'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="deposit_id" value="<?php echo isset($deposit['id']) ? e($deposit['id']) : ''; ?>">
                                                <button type="submit" name="approve_deposit" class="px-3 py-1 bg-emerald-500 text-white rounded-lg text-sm hover:bg-emerald-600 transition-colors">
                                                    <i class="fas fa-check"></i> Duyệt
                                                </button>
                                            </form>
                                            <button type="button" class="px-3 py-1 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600 transition-colors" onclick="showRejectModal('<?php echo isset($deposit['id']) ? e($deposit['id']) : ''; ?>')">
                                                <i class="fas fa-times"></i> Từ chối
                                            </button>
                                            <?php endif; ?>
                                            <button type="button" class="px-3 py-1 bg-blue-500 text-white rounded-lg text-sm hover:bg-blue-600 transition-colors" onclick="showDepositDetail(<?php echo htmlspecialchars(json_encode($deposit), ENT_QUOTES, 'UTF-8'); ?>)">
                                                <i class="fas fa-eye"></i> Chi tiết
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Keys Management Section -->
            <div id="keys-section" class="admin-section">
                <!-- ... (giữ nguyên phần keys) ... -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-card">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                        <h3 class="text-lg font-bold mb-4 md:mb-0 flex items-center">
                            <span class="w-1 h-5 bg-red-600 mr-2"></span>
                            <i class="fas fa-key mr-2"></i> Quản lý Key đã tạo
                            <span class="badge badge-info ml-2"><?php echo count($keys); ?> key</span>
                        </h3>
                        <button class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-medium hover:bg-red-700 transition-colors" onclick="showSection('create-key')">
                            <i class="fas fa-plus mr-1"></i> Tạo key mới
                        </button>
                    </div>
                    
                    <!-- Search -->
                    <div class="mb-4">
                        <input type="text" id="keySearch" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" placeholder="Tìm kiếm key hoặc người dùng...">
                    </div>
                    
                    <!-- Table -->
                    <div class="table-container">
                        <table class="table" id="keysTable">
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Key</th>
                                    <th>Loại key</th>
                                    <th>Thông tin người dùng</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày tạo</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $stt_key = 1;
                                foreach ($keys as $key): 
                                    // Lấy thông tin người dùng đang sử dụng key này
                                    $key_user_info = getKeyUserInfo($key['key'] ?? '', $user_keys, $users);
                                ?>
                                <tr>
                                    <td><?php echo $stt_key++; ?></td>
                                    <td>
                                        <div class="flex items-center">
                                            <span class="key-code" onclick="copyToClipboard('<?php echo isset($key['key']) ? e($key['key']) : ''; ?>')">
                                                <?php echo isset($key['key']) ? e($key['key']) : 'N/A'; ?>
                                            </span>
                                            <button class="ml-2 text-slate-500 hover:text-slate-700" onclick="copyToClipboard('<?php echo isset($key['key']) ? e($key['key']) : ''; ?>')">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                        if (isset($key['key_name'])) {
                                            echo e($key['key_name']);
                                        } elseif (isset($key['expiry_days'])) {
                                            echo e($key['expiry_days']) . ' ngày';
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                        <?php if (isset($key['price'])): ?>
                                        <br><small class="text-slate-500"><?php echo number_format($key['price']); ?> VND</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($key_user_info): ?>
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 rounded-lg bg-red-600 flex items-center justify-center text-white font-bold text-sm mr-2">
                                                    <?php echo (isset($key_user_info['user_info']['avatar']) && $key_user_info['user_info']['avatar'] == 'nu') ? '👩' : '👨'; ?>
                                                </div>
                                                <div>
                                                    <div class="font-bold"><?php echo e($key_user_info['username']); ?></div>
                                                    <?php if ($key_user_info['is_active']): ?>
                                                    <div class="text-xs text-emerald-600">
                                                        <i class="fas fa-clock"></i> Còn hạn đến: <?php echo date('d/m/Y', strtotime($key_user_info['expiry_date'])); ?>
                                                    </div>
                                                    <?php else: ?>
                                                    <div class="text-xs text-red-600">
                                                        <i class="fas fa-clock"></i> Đã hết hạn: <?php echo date('d/m/Y', strtotime($key_user_info['expiry_date'])); ?>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($key_user_info['all_games']): ?>
                                                    <div class="text-xs text-blue-600">
                                                        <i class="fas fa-gamepad"></i> All Games
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php elseif (isset($key['created_for']) && $key['created_for'] != 'admin'): ?>
                                            <div class="font-bold"><?php echo e($key['created_for']); ?></div>
                                            <div class="text-xs text-slate-500">Được tạo cho</div>
                                            <span class="badge badge-secondary">Chưa sử dụng</span>
                                        <?php elseif (isset($key['used_by']) && !empty($key['used_by'])): ?>
                                            <div class="font-bold"><?php echo e($key['used_by']); ?></div>
                                            <div class="text-xs text-slate-500">Đang sử dụng</div>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Chưa cấp</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($key['status']) && $key['status'] == 'active'): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-circle text-xs mr-1"></i> Hoạt động
                                        </span>
                                        <?php elseif (isset($key['status']) && $key['status'] == 'used'): ?>
                                            <?php if ($key_user_info && $key_user_info['is_active']): ?>
                                            <span class="badge badge-info">
                                                <i class="fas fa-circle text-xs mr-1"></i> Đang sử dụng
                                            </span>
                                            <?php else: ?>
                                            <span class="badge badge-warning">
                                                <i class="fas fa-circle text-xs mr-1"></i> Đã hết hạn
                                            </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                        <span class="badge badge-danger">
                                            <i class="fas fa-circle text-xs mr-1"></i> <?php echo isset($key['status']) ? e($key['status']) : 'unknown'; ?>
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($key['created_at']) && !empty($key['created_at'])): ?>
                                            <?php echo date('d/m/Y', strtotime($key['created_at'])); ?><br>
                                            <small class="text-slate-500"><?php echo date('H:i', strtotime($key['created_at'])); ?></small>
                                        <?php else: ?>
                                            <span class="badge badge-warning">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="flex space-x-2">
                                            <?php if (isset($key['status']) && $key['status'] == 'used'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="key_value" value="<?php echo isset($key['key']) ? e($key['key']) : ''; ?>">
                                                <button type="submit" name="reset_key" class="px-3 py-1 bg-amber-500 text-white rounded-lg text-sm hover:bg-amber-600 transition-colors" onclick="return confirm('Bạn có chắc muốn reset key này?')">
                                                    <i class="fas fa-redo"></i> Reset
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Bạn có chắc muốn xóa key này?')">
                                                <input type="hidden" name="key_value" value="<?php echo isset($key['key']) ? e($key['key']) : ''; ?>">
                                                <button type="submit" name="delete_key" class="px-3 py-1 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600 transition-colors">
                                                    <i class="fas fa-trash"></i> Xóa
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Activated Keys Section -->
            <div id="activated-keys-section" class="admin-section">
                <!-- ... (giữ nguyên phần activated keys) ... -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-card">
                    <h3 class="text-lg font-bold mb-6 flex items-center">
                        <span class="w-1 h-5 bg-red-600 mr-2"></span>
                        <i class="fas fa-key mr-2"></i> Key đã kích hoạt
                        <span class="badge badge-purple ml-2"><?php echo count($user_keys); ?> key</span>
                    </h3>
                    
                    <!-- Search -->
                    <div class="mb-4">
                        <input type="text" id="userKeySearch" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" placeholder="Tìm kiếm key hoặc người dùng...">
                    </div>
                    
                    <!-- Table -->
                    <div class="table-container">
                        <table class="table" id="userKeysTable">
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Người dùng</th>
                                    <th>Key</th>
                                    <th>Kích hoạt lúc</th>
                                    <th>Hết hạn</th>
                                    <th>Trạng thái</th>
                                    <th>All Games</th>
                                    <th>Cập nhật cuối</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $stt_user_key = 1;
                                foreach ($user_keys as $user_key): 
                                    $expiry_date = isset($user_key['expiry_date']) ? strtotime($user_key['expiry_date']) : 0;
                                    $current_time = time();
                                    $is_expired = $expiry_date > 0 && $expiry_date < $current_time;
                                    $days_left = $expiry_date > 0 ? ceil(($expiry_date - $current_time) / (60 * 60 * 24)) : 0;
                                    
                                    // Tìm thông tin user
                                    $user_info = [];
                                    foreach ($users as $user) {
                                        if (isset($user['username']) && $user['username'] == $user_key['username']) {
                                            $user_info = $user;
                                            break;
                                        }
                                    }
                                ?>
                                <tr>
                                    <td><?php echo $stt_user_key++; ?></td>
                                    <td>
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 rounded-lg bg-red-600 flex items-center justify-center text-white font-bold text-sm mr-2">
                                                <?php echo (isset($user_info['avatar']) && $user_info['avatar'] == 'nu') ? '👩' : '👨'; ?>
                                            </div>
                                            <div>
                                                <div class="font-bold"><?php echo isset($user_key['username']) ? e($user_key['username']) : 'N/A'; ?></div>
                                                <?php if (isset($user_info['balance'])): ?>
                                                <div class="text-xs text-slate-500">Số dư: <?php echo number_format($user_info['balance']); ?>đ</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="key-code" onclick="copyToClipboard('<?php echo isset($user_key['key']) ? e($user_key['key']) : ''; ?>')">
                                            <?php echo isset($user_key['key']) ? e($user_key['key']) : 'N/A'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (isset($user_key['activated_at'])): ?>
                                            <?php echo date('d/m/Y', strtotime($user_key['activated_at'])); ?><br>
                                            <small class="text-slate-500"><?php echo date('H:i', strtotime($user_key['activated_at'])); ?></small>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($user_key['expiry_date'])): ?>
                                            <div class="font-bold"><?php echo date('d/m/Y', strtotime($user_key['expiry_date'])); ?></div>
                                            <?php if ($is_expired): ?>
                                            <div class="text-xs text-red-600 font-bold">
                                                <i class="fas fa-clock"></i> Đã hết hạn
                                            </div>
                                            <?php else: ?>
                                            <div class="text-xs text-emerald-600">
                                                <i class="fas fa-clock"></i> Còn <?php echo $days_left; ?> ngày
                                            </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Không xác định</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($is_expired): ?>
                                        <span class="badge badge-danger">
                                            <i class="fas fa-circle text-xs mr-1"></i> Hết hạn
                                        </span>
                                        <?php else: ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-circle text-xs mr-1"></i> Đang hoạt động
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($user_key['all_games']) && $user_key['all_games']): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check"></i> Có
                                        </span>
                                        <?php else: ?>
                                        <span class="badge badge-secondary">
                                            <i class="fas fa-times"></i> Không
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($user_key['last_updated'])): ?>
                                            <?php echo date('d/m/Y', strtotime($user_key['last_updated'])); ?><br>
                                            <small class="text-slate-500"><?php echo date('H:i', strtotime($user_key['last_updated'])); ?></small>
                                            <?php if (isset($user_key['days_added'])): ?>
                                            <div class="text-xs text-blue-600">
                                                +<?php echo $user_key['days_added']; ?> ngày
                                            </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Users Management Section -->
            <div id="users-section" class="admin-section">
                <!-- ... (giữ nguyên phần users) ... -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-card">
                    <h3 class="text-lg font-bold mb-6 flex items-center">
                        <span class="w-1 h-5 bg-red-600 mr-2"></span>
                        <i class="fas fa-users mr-2"></i> Quản lý tài khoản
                        <span class="badge badge-info ml-2"><?php echo count($users); ?> người dùng</span>
                    </h3>
                    
                    <!-- Search -->
                    <div class="mb-4">
                        <input type="text" id="userSearch" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" placeholder="Tìm kiếm người dùng...">
                    </div>
                    
                    <!-- Table -->
                    <div class="table-container">
                        <table class="table" id="usersTable">
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Avatar</th>
                                    <th>Tên đăng nhập</th>
                                    <th>Email</th>
                                    <th>Số dư</th>
                                    <th>Trạng thái Key</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $stt_user = 1;
                                foreach ($users as $user): 
                                    $key_info = checkUserHasActiveKey($user['username'] ?? '', $user_keys);
                                ?>
                                <tr>
                                    <td><?php echo $stt_user++; ?></td>
                                    <td>
                                        <div class="w-8 h-8 rounded-lg bg-red-600 flex items-center justify-center text-white font-bold text-sm">
                                            <?php echo (isset($user['avatar']) && $user['avatar'] == 'nu') ? '👩' : '👨'; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-bold"><?php echo isset($user['username']) ? e($user['username']) : 'N/A'; ?></div>
                                        <?php if (isset($user['username']) && $user['username'] == 'tiendat'): ?>
                                        <span class="badge badge-danger mt-1">Admin</span>
                                        <?php endif; ?>
                                        <?php if (isset($user['vip_level'])): ?>
                                        <div class="text-xs text-amber-600">VIP <?php echo $user['vip_level']; ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo isset($user['email']) ? e($user['email']) : 'N/A'; ?></td>
                                    <td>
                                        <div class="font-bold text-red-600"><?php echo isset($user['balance']) ? number_format($user['balance']) : 0; ?> VND</div>
                                        <?php if (isset($user['updated_at'])): ?>
                                        <div class="text-xs text-slate-500">Cập nhật: <?php echo date('d/m', strtotime($user['updated_at'])); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($key_info['has_active']): ?>
                                        <div class="space-y-1">
                                            <span class="badge badge-success">
                                                <i class="fas fa-key"></i> Đã kích hoạt
                                            </span>
                                            <?php if (!empty($key_info['key'])): ?>
                                            <div class="text-xs text-slate-600">
                                                Key: <?php echo substr($key_info['key'], 0, 8); ?>...
                                            </div>
                                            <?php endif; ?>
                                            <?php if (!empty($key_info['expiry_date'])): ?>
                                            <div class="text-xs text-emerald-600">
                                                <i class="fas fa-clock"></i> Còn <?php echo $key_info['days_left']; ?> ngày
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php else: ?>
                                        <span class="badge badge-secondary">
                                            <i class="fas fa-key"></i> Chưa kích hoạt
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="flex space-x-2">
                                            <button type="button" class="px-3 py-1 bg-blue-500 text-white rounded-lg text-sm hover:bg-blue-600 transition-colors" onclick="editUser(<?php echo isset($user['id']) ? $user['id'] : 0; ?>)">
                                                <i class="fas fa-edit"></i> Sửa
                                            </button>
                                            <?php if (isset($user['username']) && $user['username'] != 'tiendat'): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Bạn có chắc muốn xóa người dùng này?')">
                                                <input type="hidden" name="user_id" value="<?php echo isset($user['id']) ? $user['id'] : 0; ?>">
                                                <button type="submit" name="delete_user" class="px-3 py-1 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600 transition-colors">
                                                    <i class="fas fa-trash"></i> Xóa
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Create Key Section -->
            <div id="create-key-section" class="admin-section">
                <!-- ... (giữ nguyên phần create key) ... -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-card">
                    <h3 class="text-lg font-bold mb-6 flex items-center">
                        <span class="w-1 h-5 bg-red-600 mr-2"></span>
                        <i class="fas fa-plus-circle mr-2"></i> Tạo Key mới
                    </h3>
                    
                    <form method="POST" id="createKeyForm">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Người dùng:</label>
                                <select name="key_owner" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" required>
                                    <option value="admin">Admin (chưa cấp)</option>
                                    <?php foreach ($users as $user): ?>
                                    <option value="<?php echo isset($user['username']) ? e($user['username']) : ''; ?>">
                                        <?php echo isset($user['username']) ? e($user['username']) : 'N/A'; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Loại Key:</label>
                                <select name="key_type" id="key_type_select" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" required onchange="toggleCustomDays()">
                                    <option value="day">Key 1 ngày</option>
                                    <option value="week">Key 1 tuần</option>
                                    <option value="month">Key 1 tháng</option>
                                    <option value="forever">Key Vĩnh viễn</option>
                                    <option value="custom">Tùy chỉnh</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-6" id="custom_days_group" style="display: none;">
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Số ngày tùy chỉnh:</label>
                            <input type="number" name="custom_days" id="custom_days_input" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" min="1" max="36500" placeholder="Nhập số ngày">
                        </div>
                        
                        <div>
                            <button type="submit" name="create_key" class="w-full md:w-auto px-6 py-3 bg-red-600 text-white font-bold rounded-lg text-sm hover:bg-red-700 transition-colors shadow-lg shadow-red-500/20">
                                <i class="fas fa-key mr-2"></i> Tạo Key ngay
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Create Code Section -->
            <div id="create-code-section" class="admin-section">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-card">
                    <h3 class="text-lg font-bold mb-6 flex items-center">
                        <span class="w-1 h-5 bg-red-600 mr-2"></span>
                        <i class="fas fa-gift mr-2"></i> Tạo Code mới
                    </h3>
                    
                    <form method="POST" id="createCodeForm">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Tên Code:</label>
                                <input type="text" name="code_name" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" required placeholder="Ví dụ: Code nạp tiền 50k">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Loại Code:</label>
                                <select name="code_type" id="code_type_select" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" required onchange="toggleCodeType()">
                                    <option value="balance">Nạp tiền</option>
                                    <option value="vip">VIP</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2" id="value_label">Giá trị (VND):</label>
                                <input type="number" name="code_value" id="code_value_input" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" required min="1" placeholder="10000">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Số lần sử dụng tối đa:</label>
                                <input type="number" name="max_uses" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" required min="1" value="1">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Số ngày hết hạn (0 = không hết hạn):</label>
                                <input type="number" name="expiry_days" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" min="0" value="0" placeholder="30">
                            </div>
                            
                            <div class="flex items-end">
                                <div class="w-full">
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Mã Code:</label>
                                    <div class="space-y-2">
                                        <div class="flex items-center">
                                            <input type="checkbox" name="auto_generate" id="auto_generate" class="mr-2" checked onchange="toggleCodeInput()">
                                            <label for="auto_generate" class="text-sm">Tự động tạo mã</label>
                                        </div>
                                        <input type="text" name="custom_code" id="custom_code_input" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" disabled placeholder="Mã sẽ được tự động tạo">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="flex items-center">
                                <input type="checkbox" name="for_vip_only" class="mr-2">
                                <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Chỉ dành cho thành viên VIP</span>
                            </label>
                        </div>
                        
                        <div>
                            <button type="submit" name="create_code" class="w-full md:w-auto px-6 py-3 bg-gradient-to-r from-purple-600 to-pink-600 text-white font-bold rounded-lg text-sm hover:opacity-90 transition-opacity shadow-lg shadow-purple-500/20">
                                <i class="fas fa-gift mr-2"></i> Tạo Code ngay
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- View Codes Section -->
            <div id="view-codes-section" class="admin-section">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-card">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                        <h3 class="text-lg font-bold mb-4 md:mb-0 flex items-center">
                            <span class="w-1 h-5 bg-red-600 mr-2"></span>
                            <i class="fas fa-list mr-2"></i> Danh sách Code
                            <span class="badge badge-purple ml-2"><?php echo $total_codes; ?> code</span>
                            <span class="badge badge-success ml-2"><?php echo $active_codes; ?> active</span>
                            <span class="badge badge-warning ml-2"><?php echo $used_codes; ?> used</span>
                        </h3>
                        <button class="px-4 py-2 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-lg text-sm font-medium hover:opacity-90 transition-opacity" onclick="showSection('create-code')">
                            <i class="fas fa-plus mr-1"></i> Tạo code mới
                        </button>
                    </div>
                    
                    <!-- Search -->
                    <div class="mb-4">
                        <input type="text" id="codeSearch" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" placeholder="Tìm kiếm code, tên, hoặc người dùng...">
                    </div>
                    
                    <!-- Table -->
                    <div class="table-container">
                        <table class="table" id="codesTable">
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Mã Code</th>
                                    <th>Tên</th>
                                    <th>Loại</th>
                                    <th>Giá trị</th>
                                    <th>Số lần dùng</th>
                                    <th>Hết hạn</th>
                                    <th>Người dùng</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày tạo</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $stt_code = 1;
                                foreach ($codes as $c): 
                                    $is_expired = false;
                                    if (isset($c['expiry_date']) && $c['expiry_date']) {
                                        $expiry_time = strtotime($c['expiry_date']);
                                        $current_time = time();
                                        $is_expired = ($expiry_time < $current_time);
                                    }
                                ?>
                                <tr>
                                    <td><?php echo $stt_code++; ?></td>
                                    <td>
                                        <div class="flex items-center">
                                            <span class="key-code" onclick="copyToClipboard('<?php echo isset($c['code']) ? e($c['code']) : ''; ?>')">
                                                <?php echo isset($c['code']) ? e($c['code']) : 'N/A'; ?>
                                            </span>
                                            <button class="ml-2 text-slate-500 hover:text-slate-700" onclick="copyToClipboard('<?php echo isset($c['code']) ? e($c['code']) : ''; ?>')">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td><?php echo isset($c['name']) ? e($c['name']) : 'N/A'; ?></td>
                                    <td>
                                        <?php if (isset($c['type'])): ?>
                                            <?php if ($c['type'] === 'balance'): ?>
                                            <span class="badge badge-success">Nạp tiền</span>
                                            <?php else: ?>
                                            <span class="badge badge-purple">VIP</span>
                                            <?php endif; ?>
                                            <?php if (isset($c['for_vip_only']) && $c['for_vip_only']): ?>
                                            <div class="text-xs text-amber-600 mt-1">VIP Only</div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($c['value'])): ?>
                                            <?php if (isset($c['type']) && $c['type'] === 'balance'): ?>
                                            <strong><?php echo number_format($c['value']); ?> VND</strong>
                                            <?php else: ?>
                                            <strong><?php echo $c['value']; ?> ngày</strong>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($c['used_count']) && isset($c['max_uses'])): ?>
                                        <div class="text-sm">
                                            <?php echo $c['used_count']; ?> / <?php echo $c['max_uses']; ?>
                                        </div>
                                        <div class="w-full bg-slate-200 rounded-full h-2 mt-1">
                                            <div class="bg-red-600 h-2 rounded-full" style="width: <?php echo min(100, ($c['used_count'] / $c['max_uses']) * 100); ?>%"></div>
                                        </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($c['expiry_date']) && $c['expiry_date']): ?>
                                            <div class="text-sm"><?php echo date('d/m/Y', strtotime($c['expiry_date'])); ?></div>
                                            <?php if ($is_expired): ?>
                                            <div class="text-xs text-red-600">Đã hết hạn</div>
                                            <?php else: ?>
                                            <div class="text-xs text-emerald-600">Còn <?php echo ceil((strtotime($c['expiry_date']) - time()) / (60*60*24)); ?> ngày</div>
                                            <?php endif; ?>
                                            <?php else: ?>
                                            <span class="badge badge-secondary">Không hết hạn</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($c['used_by']) && !empty($c['used_by'])): ?>
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 rounded-lg bg-red-600 flex items-center justify-center text-white font-bold text-sm mr-2">
                                                <?php 
                                                $user_avatar = '👨';
                                                foreach ($users as $u) {
                                                    if (isset($u['username']) && $u['username'] === $c['used_by']) {
                                                        $user_avatar = (isset($u['avatar']) && $u['avatar'] == 'nu') ? '👩' : '👨';
                                                        break;
                                                    }
                                                }
                                                echo $user_avatar;
                                                ?>
                                            </div>
                                            <div>
                                                <div class="font-bold"><?php echo e($c['used_by']); ?></div>
                                                <?php if (isset($c['used_at'])): ?>
                                                <div class="text-xs text-slate-500"><?php echo date('H:i d/m', strtotime($c['used_at'])); ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php else: ?>
                                        <span class="badge badge-secondary">Chưa sử dụng</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if (isset($c['used']) && $c['used'] === true) {
                                            echo '<span class="badge badge-warning"><i class="fas fa-circle text-xs mr-1"></i> Đã sử dụng</span>';
                                        } elseif ($is_expired) {
                                            echo '<span class="badge badge-danger"><i class="fas fa-circle text-xs mr-1"></i> Hết hạn</span>';
                                        } elseif (isset($c['used_count']) && isset($c['max_uses']) && $c['used_count'] >= $c['max_uses']) {
                                            echo '<span class="badge badge-danger"><i class="fas fa-circle text-xs mr-1"></i> Hết lượt</span>';
                                        } else {
                                            echo '<span class="badge badge-success"><i class="fas fa-circle text-xs mr-1"></i> Active</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if (isset($c['created_at'])): ?>
                                            <?php echo date('d/m/Y', strtotime($c['created_at'])); ?><br>
                                            <small class="text-slate-500"><?php echo date('H:i', strtotime($c['created_at'])); ?></small>
                                            <?php if (isset($c['created_by'])): ?>
                                            <div class="text-xs text-blue-600">Bởi: <?php echo e($c['created_by']); ?></div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="flex space-x-2">
                                            <?php if (!isset($c['used']) || $c['used'] === false): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Bạn có chắc muốn xóa code này?')">
                                                <input type="hidden" name="code_value" value="<?php echo isset($c['code']) ? e($c['code']) : ''; ?>">
                                                <button type="submit" name="delete_code" class="px-3 py-1 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600 transition-colors">
                                                    <i class="fas fa-trash"></i> Xóa
                                                </button>
                                            </form>
                                            <?php else: ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="code_value" value="<?php echo isset($c['code']) ? e($c['code']) : ''; ?>">
                                                <button type="submit" name="reset_code" class="px-3 py-1 bg-amber-500 text-white rounded-lg text-sm hover:bg-amber-600 transition-colors" onclick="return confirm('Bạn có chắc muốn reset code này?')">
                                                    <i class="fas fa-redo"></i> Reset
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Add Days Section -->
            <div id="add-days-section" class="admin-section">
                <!-- ... (giữ nguyên phần add days) ... -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-card">
                    <h3 class="text-lg font-bold mb-6 flex items-center">
                        <span class="w-1 h-5 bg-red-600 mr-2"></span>
                        <i class="fas fa-calendar-plus mr-2"></i> Cộng thêm ngày cho Key đã kích hoạt
                    </h3>
                    
                    <div class="mb-6 p-4 bg-amber-50 dark:bg-amber-900/10 border border-amber-100 dark:border-amber-900/20 rounded-lg">
                        <h4 class="text-sm font-bold text-amber-700 dark:text-amber-500 mb-2"><i class="fas fa-info-circle mr-2"></i> Thông tin</h4>
                        <p class="text-sm text-amber-600 dark:text-amber-400 mb-1"><strong>Chức năng này sẽ cộng thêm ngày cho:</strong></p>
                        <ul class="text-sm text-amber-600 dark:text-amber-400 ml-4 list-disc">
                            <li>Tất cả tài khoản đã kích hoạt key</li>
                            <li>Key đang hoạt động (chưa hết hạn)</li>
                            <li>Key vĩnh viễn cũng sẽ được cộng thêm ngày</li>
                            <li>Key đã hết hạn sẽ được cộng từ ngày hiện tại</li>
                        </ul>
                    </div>
                    
                    <form method="POST" id="addDaysForm">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Số ngày cần cộng thêm:</label>
                                <input type="number" name="add_days" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" min="1" max="36500" required placeholder="Nhập số ngày muốn cộng thêm">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Áp dụng cho:</label>
                                <select name="target_users" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 focus:outline-none focus:border-red-500" required>
                                    <option value="all">Tất cả user đã kích hoạt</option>
                                    <option value="active">Chỉ user có key đang hoạt động</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-6 p-4 bg-slate-50 dark:bg-slate-800 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Số tài khoản sẽ được cộng ngày:</p>
                                    <p class="text-2xl font-bold text-red-600"><?php echo $activated_count; ?></p>
                                </div>
                                <div>
                                    <i class="fas fa-users text-3xl text-amber-500 opacity-70"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex space-x-4">
                            <button type="submit" name="add_days_all" class="px-6 py-3 bg-gradient-to-r from-amber-500 to-orange-500 text-white font-bold rounded-lg text-sm hover:opacity-90 transition-opacity shadow-lg shadow-amber-500/20" onclick="return confirm('Bạn có chắc muốn cộng thêm ngày cho tất cả key đã kích hoạt?')">
                                <i class="fas fa-bolt mr-2"></i> Cộng ngày ngay
                            </button>
                            <button type="button" class="px-6 py-3 bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold rounded-lg text-sm hover:bg-slate-300 dark:hover:bg-slate-600 transition-colors" onclick="previewAddDays()">
                                <i class="fas fa-eye mr-2"></i> Xem trước
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="bg-white dark:bg-slate-950 border-t border-slate-200 dark:border-slate-900 pt-8 pb-6 px-8">
            <div class="max-w-6xl mx-auto">
                <div class="pt-4 border-t border-slate-200 dark:border-slate-900 flex flex-col md:flex-row justify-between items-center gap-4 text-[10px] font-bold text-slate-400 tracking-wide uppercase">
                    <p>© 2026 TIENDAT ADMIN PANEL. TẤT CẢ QUYỀN ĐƯỢC BẢO LƯU.</p>
                    <div class="flex space-x-6">
                        <span>Admin: <?php echo e($username); ?></span>
                    </div>
                </div>
            </div>
        </footer>
    </main>

    <!-- Modals -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Từ chối yêu cầu nạp tiền</h3>
                <button class="close-modal" onclick="closeModal('rejectModal')">&times;</button>
            </div>
            <form method="POST" id="rejectForm">
                <input type="hidden" name="deposit_id" id="reject_deposit_id">
                <div class="form-group">
                    <label class="form-label">Lý do từ chối:</label>
                    <textarea name="admin_notes" class="form-input" rows="4" placeholder="Nhập lý do từ chối..."></textarea>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="reject_deposit" class="btn btn-danger">
                        <i class="fas fa-times"></i> Xác nhận từ chối
                    </button>
                    <button type="button" class="btn" onclick="closeModal('rejectModal')" style="background: var(--light-bg);">
                        Hủy
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Chỉnh sửa thông tin người dùng</h3>
                <button class="close-modal" onclick="closeModal('editUserModal')">&times;</button>
            </div>
            <form method="POST" id="editUserForm">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Tên đăng nhập:</label>
                        <input type="text" name="username" id="edit_username" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mật khẩu mới:</label>
                        <input type="password" name="password" id="edit_password" class="form-input" placeholder="Để trống nếu không đổi">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email:</label>
                        <input type="email" name="email" id="edit_email" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Số dư (VND):</label>
                        <input type="number" name="balance" id="edit_balance" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">VIP Level:</label>
                        <select name="vip_level" id="edit_vip_level" class="form-input">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?php echo $i; ?>">VIP <?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Avatar:</label>
                        <select name="avatar" id="edit_avatar" class="form-input">
                            <option value="nam">Nam 👨</option>
                            <option value="nu">Nữ 👩</option>
                        </select>
                    </div>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="update_user" class="btn btn-primary">
                        <i class="fas fa-save"></i> Lưu thay đổi
                    </button>
                    <button type="button" class="btn" onclick="closeModal('editUserModal')" style="background: var(--light-bg);">
                        Hủy
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="depositDetailModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title">Chi tiết giao dịch</h3>
                <button class="close-modal" onclick="closeModal('depositDetailModal')">&times;</button>
            </div>
            <div id="depositDetailContent"></div>
        </div>
    </div>

    <script>
        // User data for editing
        const usersData = <?php echo json_encode($users); ?>;
        const depositsData = <?php echo json_encode($pending_deposits); ?>;
        const userKeysData = <?php echo json_encode($user_keys); ?>;
        const codesData = <?php echo json_encode($codes); ?>;
        
        // Navigation functions
        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.admin-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Show selected section
            const section = document.getElementById(`${sectionId}-section`);
            if (section) {
                section.classList.add('active');
            }
            
            // Update active nav button
            document.querySelectorAll('.nav-btn-dashboard, .nav-btn-deposits, .nav-btn-keys, .nav-btn-activated-keys, .nav-btn-users, .nav-btn-create-key, .nav-btn-create-code, .nav-btn-view-codes, .nav-btn-add-days').forEach(btn => {
                btn.classList.remove('nav-btn-active');
                btn.classList.remove('bg-slate-800');
                btn.classList.add('text-slate-400');
                btn.classList.add('hover:bg-slate-800');
                btn.classList.add('hover:text-white');
            });
            
            const navBtn = document.querySelector(`[onclick="showSection('${sectionId}')"]`);
            if (navBtn) {
                navBtn.classList.add('nav-btn-active');
                navBtn.classList.add('bg-slate-800');
                navBtn.classList.add('text-white');
                navBtn.classList.remove('text-slate-400');
                navBtn.classList.remove('hover:bg-slate-800');
                navBtn.classList.remove('hover:text-white');
            }
            
            // Update page title
            const titles = {
                'dashboard': 'Tổng quan hệ thống',
                'deposits': 'Quản lý nạp tiền',
                'keys': 'Quản lý Key đã tạo',
                'activated-keys': 'Key đã kích hoạt',
                'users': 'Quản lý tài khoản',
                'create-key': 'Tạo Key mới',
                'create-code': 'Tạo Code mới',
                'view-codes': 'Danh sách Code',
                'add-days': 'Cộng thêm ngày'
            };
            if (titles[sectionId]) {
                document.getElementById('page-title').textContent = titles[sectionId];
            }
            
            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        // Modal functions
        function showRejectModal(depositId) {
            document.getElementById('reject_deposit_id').value = depositId;
            document.getElementById('rejectModal').style.display = 'flex';
        }
        
        function showEditUserModal() {
            document.getElementById('editUserModal').style.display = 'flex';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Edit user functions
        function editUser(userId) {
            let user = null;
            
            for (let i = 0; i < usersData.length; i++) {
                if (usersData[i].id == userId) {
                    user = usersData[i];
                    break;
                }
            }
            
            if (!user) {
                alert('Không tìm thấy người dùng!');
                return;
            }
            
            document.getElementById('edit_user_id').value = user.id || '';
            document.getElementById('edit_username').value = user.username || '';
            document.getElementById('edit_password').value = '';
            document.getElementById('edit_email').value = user.email || '';
            document.getElementById('edit_balance').value = user.balance || 0;
            document.getElementById('edit_vip_level').value = user.vip_level || 1;
            document.getElementById('edit_avatar').value = user.avatar || 'nam';
            
            showEditUserModal();
        }
        
        // Search functionality
        function searchTable(tableId, searchInputId) {
            const searchTerm = document.getElementById(searchInputId).value.toLowerCase();
            const table = document.getElementById(tableId);
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        }
        
        // Toggle custom days field
        function toggleCustomDays() {
            const keyTypeSelect = document.getElementById('key_type_select');
            const customDaysGroup = document.getElementById('custom_days_group');
            
            if (keyTypeSelect.value === 'custom') {
                customDaysGroup.style.display = 'block';
                document.getElementById('custom_days_input').required = true;
            } else {
                customDaysGroup.style.display = 'none';
                document.getElementById('custom_days_input').required = false;
            }
        }
        
        // Toggle code type
        function toggleCodeType() {
            const codeType = document.getElementById('code_type_select').value;
            const label = document.getElementById('value_label');
            const input = document.getElementById('code_value_input');
            
            if (codeType === 'vip') {
                label.textContent = 'Số ngày VIP:';
                input.placeholder = '30';
                input.value = '';
            } else {
                label.textContent = 'Giá trị (VND):';
                input.placeholder = '10000';
                input.value = '';
            }
        }
        
        // Toggle code input
        function toggleCodeInput() {
            const autoGenerate = document.getElementById('auto_generate');
            const customCodeInput = document.getElementById('custom_code_input');
            
            if (autoGenerate.checked) {
                customCodeInput.disabled = true;
                customCodeInput.value = '';
                generateCodeOnLoad();
            } else {
                customCodeInput.disabled = false;
                customCodeInput.focus();
            }
        }
        
        // Generate code automatically when auto generate is checked
        function generateCodeOnLoad() {
            if (document.getElementById('auto_generate').checked) {
                const codeType = document.getElementById('code_type_select').value;
                const prefix = codeType === 'balance' ? 'CASH' : 'VIP';
                const random = Math.random().toString(36).substr(2, 8).toUpperCase();
                const code = `${prefix}-${random}`;
                
                document.getElementById('custom_code_input').value = code;
            }
        }
        
        // Search for codes
        function searchCodes() {
            const searchTerm = document.getElementById('codeSearch').value.toLowerCase();
            const table = document.getElementById('codesTable');
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        }
        
        // Initialize search events
        document.addEventListener('DOMContentLoaded', function() {
            // Search inputs
            document.getElementById('depositSearch')?.addEventListener('input', () => searchTable('depositsTable', 'depositSearch'));
            document.getElementById('keySearch')?.addEventListener('input', () => searchTable('keysTable', 'keySearch'));
            document.getElementById('userKeySearch')?.addEventListener('input', () => searchTable('userKeysTable', 'userKeySearch'));
            document.getElementById('userSearch')?.addEventListener('input', () => searchTable('usersTable', 'userSearch'));
            document.getElementById('codeSearch')?.addEventListener('input', searchCodes);
            
            // Code form event listeners
            document.getElementById('auto_generate')?.addEventListener('change', generateCodeOnLoad);
            document.getElementById('code_type_select')?.addEventListener('change', generateCodeOnLoad);
            
            // Initialize forms
            toggleCustomDays();
            toggleCodeType();
            toggleCodeInput();
            generateCodeOnLoad();
            
            // Set first nav button as active
            document.querySelector('.nav-btn-dashboard')?.classList.add('nav-btn-active', 'bg-slate-800', 'text-white');
            document.querySelector('.nav-btn-dashboard')?.classList.remove('text-slate-400', 'hover:bg-slate-800', 'hover:text-white');
        });
        
        // Filter deposits by status
        function filterDeposits(status) {
            const rows = document.querySelectorAll('#depositsTable tbody tr');
            rows.forEach(row => {
                if (status === 'all') {
                    row.style.display = '';
                } else {
                    const rowStatus = row.getAttribute('data-status');
                    row.style.display = rowStatus === status ? '' : 'none';
                }
            });
        }
        
        // Copy to clipboard
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                showNotification('Đã copy: ' + text);
            }).catch(err => {
                console.error('Lỗi khi copy: ', err);
                showNotification('Lỗi khi copy!');
            });
        }
        
        // Show notification
        function showNotification(message) {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #E63946;
                color: white;
                padding: 15px 20px;
                border-radius: 12px;
                box-shadow: 0 16px 48px rgba(230, 57, 70, 0.15);
                z-index: 10000;
                animation: slideInRight 0.3s ease;
            `;
            notification.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-check-circle"></i>
                    <span>${message}</span>
                </div>
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
        
        // Show deposit detail
        function showDepositDetail(deposit) {
            let statusBadge = '';
            switch(deposit.status) {
                case 'pending':
                    statusBadge = '<span class="badge badge-warning">⏳ Chờ duyệt</span>';
                    break;
                case 'success':
                    statusBadge = '<span class="badge badge-success">✅ Thành công</span>';
                    break;
                case 'error':
                    statusBadge = '<span class="badge badge-danger">❌ Thẻ sai</span>';
                    break;
                default:
                    statusBadge = '<span class="badge badge-secondary">❓ Không xác định</span>';
            }
            
            const htmlContent = `
                <div style="padding: 10px;">
                    <div style="background: var(--light-bg); padding: 20px; border-radius: var(--radius-md); margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <h4 style="margin: 0; color: var(--primary-red);">Thông tin giao dịch</h4>
                            ${statusBadge}
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Mã giao dịch:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px;">${deposit.id || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Người dùng:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px;">${deposit.username || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Số tiền:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 16px; color: var(--primary-red);">${deposit.amount ? deposit.amount.toLocaleString() : '0'} ₫</p>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Loại thẻ:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px;">${deposit.card_type || 'Không xác định'}</p>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Mã thẻ:</p>
                                <div style="display: flex; align-items: center; gap: 5px;">
                                    <input type="text" id="cardCode" value="${deposit.card_code || 'N/A'}" readonly style="flex: 1; padding: 8px; border: 1px solid var(--border-color); border-radius: 6px; background: var(--light-bg);">
                                    <button onclick="copyToClipboard('${deposit.card_code || ''}')" class="copy-btn">Copy</button>
                                </div>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Seri thẻ:</p>
                                <div style="display: flex; align-items: center; gap: 5px;">
                                    <input type="text" id="cardSerial" value="${deposit.card_serial || 'N/A'}" readonly style="flex: 1; padding: 8px; border: 1px solid var(--border-color); border-radius: 6px; background: var(--light-bg);">
                                    <button onclick="copyToClipboard('${deposit.card_serial || ''}')" class="copy-btn">Copy</button>
                                </div>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Thời gian tạo:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px;">${deposit.created_at || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 8px 0; font-size: 13px; color: #666;">Cập nhật lúc:</p>
                                <p style="margin: 8px 0; font-weight: 600; font-size: 14px;">${deposit.updated_at || 'N/A'}</p>
                            </div>
                        </div>
                    </div>
                    
                    ${deposit.admin_notes ? `
                    <div style="background: #f0f8ff; padding: 15px; border-radius: var(--radius-md); margin-bottom: 15px;">
                        <p style="margin: 0 0 8px 0; font-size: 13px; color: #666; font-weight: 600;">Ghi chú của admin:</p>
                        <p style="margin: 0; font-size: 14px;">${deposit.admin_notes}</p>
                        ${deposit.admin_processed_by ? `<p style="margin: 5px 0 0 0; font-size: 13px; color: #666;">Người xử lý: ${deposit.admin_processed_by}</p>` : ''}
                    </div>
                    ` : ''}
                    
                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                        <button onclick="closeModal('depositDetailModal')" class="btn" style="background: var(--light-bg);">Đóng</button>
                    </div>
                </div>
            `;
            
            document.getElementById('depositDetailContent').innerHTML = htmlContent;
            document.getElementById('depositDetailModal').style.display = 'flex';
        }
        
        // Xem trước cộng ngày
        function previewAddDays() {
            const addDays = document.querySelector('input[name="add_days"]').value;
            const targetUsers = document.querySelector('select[name="target_users"]').value;
            
            if (!addDays || addDays <= 0) {
                alert('Vui lòng nhập số ngày hợp lệ!');
                return;
            }
            
            // Tính toán và hiển thị preview
            const currentTime = Date.now();
            let affectedCount = 0;
            let html = '<h4>Danh sách sẽ được cộng thêm ' + addDays + ' ngày:</h4>';
            html += '<div style="max-height: 300px; overflow-y: auto; margin: 15px 0;">';
            html += '<table style="width: 100%; border-collapse: collapse;">';
            html += '<thead><tr><th style="padding: 10px; background: #f5f5f5; text-align: left;">User</th><th style="padding: 10px; background: #f5f5f5; text-align: left;">Hết hạn hiện tại</th><th style="padding: 10px; background: #f5f5f5; text-align: left;">Hết hạn mới</th></tr></thead>';
            html += '<tbody>';
            
            userKeysData.forEach(userKey => {
                const expiry = userKey.expiry_date ? new Date(userKey.expiry_date).getTime() : 0;
                const isActive = expiry > currentTime || expiry === 0;
                
                // Kiểm tra điều kiện
                if (targetUsers === 'active' && !isActive) {
                    return;
                }
                
                affectedCount++;
                const currentExpiry = userKey.expiry_date ? new Date(userKey.expiry_date).toLocaleDateString('vi-VN') : 'Không xác định';
                const newExpiry = userKey.expiry_date ? 
                    new Date(new Date(userKey.expiry_date).getTime() + (addDays * 24 * 60 * 60 * 1000)).toLocaleDateString('vi-VN') :
                    new Date(currentTime + (addDays * 24 * 60 * 60 * 1000)).toLocaleDateString('vi-VN');
                
                html += `<tr>
                    <td style="padding: 8px; border-bottom: 1px solid #eee;">${userKey.username || 'N/A'}</td>
                    <td style="padding: 8px; border-bottom: 1px solid #eee;">${currentExpiry}</td>
                    <td style="padding: 8px; border-bottom: 1px solid #eee; color: var(--primary-red); font-weight: 600;">${newExpiry}</td>
                </tr>`;
            });
            
            html += '</tbody></table></div>';
            html += `<p style="color: var(--primary-red); font-weight: 600;">Tổng số: ${affectedCount} key sẽ được cập nhật</p>`;
            
            // Hiển thị modal
            const modalContent = `
                <div class="modal-header">
                    <h3 class="modal-title">Xem trước cộng ngày</h3>
                    <button class="close-modal" onclick="closeModal('previewModal')">&times;</button>
                </div>
                <div style="padding: 20px;">
                    ${html}
                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                        <button type="button" class="btn btn-primary" onclick="document.querySelector('#addDaysForm').submit()">
                            <i class="fas fa-check"></i> Xác nhận cộng ngày
                        </button>
                        <button type="button" class="btn" onclick="closeModal('previewModal')" style="background: var(--light-bg);">
                            Hủy
                        </button>
                    </div>
                </div>
            `;
            
            // Tạo modal nếu chưa có
            let modal = document.getElementById('previewModal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'previewModal';
                modal.className = 'modal';
                modal.innerHTML = `<div class="modal-content" style="max-width: 800px;">${modalContent}</div>`;
                document.body.appendChild(modal);
            } else {
                modal.querySelector('.modal-content').innerHTML = modalContent;
            }
            
            modal.style.display = 'flex';
        }
        
        // Sidebar toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden', 'opacity-0');
                overlay.classList.add('flex', 'opacity-100');
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden', 'opacity-0');
                overlay.classList.remove('flex', 'opacity-100');
            }
        }
        
        // Theme toggle
        function toggleTheme() {
            const html = document.documentElement;
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                html.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
        }
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alert = document.getElementById('messageAlert');
            if (alert) {
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.style.display = 'none';
                }, 500);
            }
        }, 5000);
        
        // Close modals when clicking outside
        window.addEventListener('click', (event) => {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        });
        
        // Add CSS for animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>