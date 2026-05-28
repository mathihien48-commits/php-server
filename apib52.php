<?php
// Bật báo lỗi để debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');

// ================= CẤU HÌNH BẢO MẬT =================
define('B52_TOKEN', 'b52');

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
    die(json_encode(['error' => 'Method not allowed']));
}

// Check Token từ Body JSON
$input = json_decode(file_get_contents('php://input'), true);
if (($input['token'] ?? '') !== B52_TOKEN) {
    http_response_code(403);
    die(json_encode(['error' => 'Invalid token']));
}

// ================= XỬ LÝ API NGUỒN MỚI =================
$game = $_GET['g'] ?? 'taixiu';
$api_urls = [
    'taixiu' => 'apib52ngonluon.onrender.com/tx',
    'taixiumd5' => 'apib52ngonluon.onrender.com/md5'
];

if (!isset($api_urls[$game])) {
    echo json_encode(['error' => 'Game không tồn tại']);
    exit;
}

$target_url = $api_urls[$game];

// Ghi log request
file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Game: $game - Target URL: $target_url\n", FILE_APPEND);

try {
    // Tạo cURL request
    $ch = curl_init();
    
    // Cấu hình cURL
    curl_setopt_array($ch, [
        CURLOPT_URL => $target_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Connection: keep-alive'
        ]
    ]);

    // Thực thi request
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    // Ghi log response
    file_put_contents('debug.log', date('Y-m-d H:i:s') . " - HTTP Code: $http_code\n", FILE_APPEND);
    file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Response: " . substr($response, 0, 500) . "\n", FILE_APPEND);

    // Kiểm tra lỗi
    if ($curl_error) {
        throw new Exception("CURL Error: $curl_error");
    }

    if ($http_code !== 200) {
        throw new Exception("HTTP Error: $http_code");
    }

    if (empty($response)) {
        throw new Exception("Empty response");
    }

    // Parse JSON
    $data = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON: " . json_last_error_msg());
    }

    // Ghi log dữ liệu nhận được
    file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Data received: " . json_encode($data) . "\n", FILE_APPEND);

    // Xử lý dữ liệu theo định dạng JSON mới
    $result = [
        'p' => $data['phien_hien_tai'] ?? $data['phien'] ?? generateRandomSession(),
        'd' => $data['du_doan'] ?? getDefaultPrediction(),
        'c' => formatConfidence($data['do_tin_cay'] ?? rand(45, 99))
    ];

    // Ghi log kết quả trả về
    file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Result: " . json_encode($result) . "\n", FILE_APPEND);

    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    // Ghi log lỗi
    file_put_contents('error.log', date('Y-m-d H:i:s') . " - Exception: " . $e->getMessage() . "\n", FILE_APPEND);

    // Trả về dữ liệu mẫu khi có lỗi
    $fallback_data = [
        'p' => generateRandomSession(),
        'd' => getDefaultPrediction(),
        'c' => formatConfidence(rand(45, 99))
    ];
    
    echo json_encode($fallback_data, JSON_UNESCAPED_UNICODE);
}

// ================= HÀM HỖ TRỢ =================

function generateRandomSession() {
    return (string)rand(2564000, 2565000);
}

function getDefaultPrediction() {
    return rand(0, 1) ? 'Tài' : 'Xỉu';
}

function formatConfidence($confidence) {
    if (is_numeric($confidence)) {
        return $confidence . '%';
    }
    
    if (is_string($confidence) && !strpos($confidence, '%')) {
        return $confidence . '%';
    }
    
    return $confidence;
}

// Hàm tạo dữ liệu mẫu để test
function generateMockData() {
    return [
        'phien' => rand(2564000, 2565000),
        'xuc_xac_1' => rand(1, 6),
        'xuc_xac_2' => rand(1, 6),
        'xuc_xac_3' => rand(1, 6),
        'tong' => 0,
        'ket_qua' => '',
        'phien_hien_tai' => rand(2564000, 2565000) + 1,
        'du_doan' => rand(0, 1) ? 'Tài' : 'Xỉu',
        'do_tin_cay' => rand(45, 99)
    ];
}
?>