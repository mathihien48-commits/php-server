<?php
// File: api789.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');

// ================= CẤU HÌNH BẢO MẬT =================
define('SECRET_TOKEN', '789');

// Cho phép CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Xử lý preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Kiểm tra request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    die(json_encode(['error' => 'Phương thức không hợp lệ', 'status' => 'error']));
}

// Check Token từ Body JSON
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$client_token = $input['token'] ?? '';

if ($client_token !== SECRET_TOKEN) {
    http_response_code(401);
    die(json_encode(['error' => 'Token không hợp lệ', 'status' => 'error']));
}

// ================= XỬ LÝ GỌI API GỐC =================
$game = $_GET['game'] ?? 'taixiu';

// Ghi log
file_put_contents('api_789_debug.log', "[" . date('Y-m-d H:i:s') . "] Request game: $game\n", FILE_APPEND);

try {
    // Danh sách API dự phòng
    if ($game == 'taixiu') {
        $urls = [
            'https://789sieubuocee.onrender.com/api/789',
        ];
    } else {
        $urls = [
            'https://sibo789ccv.onrender.com/predict',
        ];
    }

    $success = false;
    $api_data = null;
    $used_url = '';
    $last_error = '';

    // Thử lần lượt các API
    foreach ($urls as $url) {
        file_put_contents('api_789_debug.log', "[" . date('Y-m-d H:i:s') . "] Trying: $url\n", FILE_APPEND);
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json'
            ]
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        file_put_contents('api_789_debug.log', "[" . date('Y-m-d H:i:s') . "] HTTP: $httpCode, Error: $curl_error\n", FILE_APPEND);

        if ($response && $httpCode == 200) {
            $parsed = json_decode($response, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $api_data = $parsed;
                $success = true;
                $used_url = $url;
                file_put_contents('api_789_debug.log', "[" . date('Y-m-d H:i:s') . "] Success with: $url\n", FILE_APPEND);
                break;
            } else {
                $last_error = "JSON parse error: " . json_last_error_msg();
                file_put_contents('api_789_debug.log', "[" . date('Y-m-d H:i:s') . "] JSON Error: " . json_last_error_msg() . "\n", FILE_APPEND);
            }
        } else {
            $last_error = "HTTP $httpCode - $curl_error";
            file_put_contents('api_789_debug.log', "[" . date('Y-m-d H:i:s') . "] Failed: $last_error\n", FILE_APPEND);
        }
    }

    // Nếu tất cả API đều lỗi - KHÔNG TRẢ VỀ DỮ LIỆU GIẢ
    if (!$success || !$api_data) {
        http_response_code(503);
        echo json_encode([
            'status' => 'error',
            'error' => 'Không thể kết nối đến server dự đoán',
            'message' => 'Vui lòng thử lại sau',
            'phien_hien_tai' => 'ERROR',
            'du_doan' => 'LỖI',
            'do_tin_cay' => '0%',
            'debug' => $last_error
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // LOG dữ liệu nhận được
    file_put_contents('api_789_data.log', "[" . date('Y-m-d H:i:s') . "] Game: $game, Data: " . json_encode($api_data) . "\n", FILE_APPEND);

    // Xử lý và chuẩn hóa dữ liệu
    $result = [
        'status' => 'success',
        'source' => $used_url
    ];

    if ($game == 'taixiu') {
        // Xử lý cho Tài Xỉu
        $result['phien_hien_tai'] = $api_data['phien_hien_tai'] ?? $api_data['phien'] ?? $api_data['p'] ?? $api_data['session'] ?? '---';
        $result['du_doan'] = $api_data['du_doan'] ?? $api_data['d'] ?? $api_data['prediction'] ?? '---';
        
        // Xử lý độ tin cậy
        if (isset($api_data['do_tin_cay'])) {
            $confidence = $api_data['do_tin_cay'];
            $result['do_tin_cay'] = is_numeric($confidence) ? $confidence . '%' : $confidence;
        } elseif (isset($api_data['c'])) {
            $confidence = $api_data['c'];
            $result['do_tin_cay'] = is_numeric($confidence) ? $confidence . '%' : $confidence;
        } else {
            $result['do_tin_cay'] = '75%';
        }
        
        // Chuẩn hóa dự đoán
        if ($result['du_doan'] !== '---') {
            $prediction = strtolower(trim($result['du_doan']));
            if (strpos($prediction, 'tài') !== false) {
                $result['du_doan'] = 'Tài';
            } elseif (strpos($prediction, 'xỉu') !== false) {
                $result['du_doan'] = 'Xỉu';
            }
        }
    } else {
        // Xử lý cho Sicbo
        $result['phien_hien_tai'] = $api_data['phien_hien_tai'] ?? $api_data['Phien'] ?? $api_data['p'] ?? $api_data['session'] ?? '---';
        $result['du_doan'] = $api_data['du_doan'] ?? $api_data['Ket_qua'] ?? $api_data['prediction'] ?? '---';
        
        // Xử lý vị
        if (isset($api_data['dudoan_vi'])) {
            $result['dudoan_vi'] = is_array($api_data['dudoan_vi']) ? implode(', ', $api_data['dudoan_vi']) : $api_data['dudoan_vi'];
        } elseif (isset($api_data['Xuc_xac_1']) && isset($api_data['Xuc_xac_2']) && isset($api_data['Xuc_xac_3'])) {
            $result['dudoan_vi'] = $api_data['Xuc_xac_1'] . ', ' . $api_data['Xuc_xac_2'] . ', ' . $api_data['Xuc_xac_3'];
        } else {
            $result['dudoan_vi'] = '';
        }
        
        // Xử lý độ tin cậy
        if (isset($api_data['do_tin_cay'])) {
            $confidence = $api_data['do_tin_cay'];
            $result['do_tin_cay'] = is_numeric($confidence) ? $confidence . '%' : $confidence;
        } else {
            $result['do_tin_cay'] = '75%';
        }
        
        // Chuẩn hóa dự đoán
        if ($result['du_doan'] !== '---') {
            $prediction = strtolower(trim($result['du_doan']));
            if (strpos($prediction, 'tài') !== false) {
                $result['du_doan'] = 'Tài';
            } elseif (strpos($prediction, 'xỉu') !== false) {
                $result['du_doan'] = 'Xỉu';
            }
        }
    }

    // Ghi log kết quả
    file_put_contents('api_789_result.log', "[" . date('Y-m-d H:i:s') . "] Result: " . json_encode($result) . "\n", FILE_APPEND);

    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    // LOG lỗi
    file_put_contents('api_789_error.log', "[" . date('Y-m-d H:i:s') . "] Exception: " . $e->getMessage() . "\n", FILE_APPEND);
    
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'error' => 'Lỗi hệ thống',
        'message' => $e->getMessage(),
        'phien_hien_tai' => 'ERROR',
        'du_doan' => 'LỖI',
        'do_tin_cay' => '0%'
    ], JSON_UNESCAPED_UNICODE);
}
?>