<?php
error_reporting(0); 
header('Content-Type: application/json; charset=utf-8');

define('SECRET_TOKEN', 'xd88');

// 1. CHẶN TRUY CẬP TRỰC TIẾP & SAI REFERER
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';

if (empty($referer) || strpos($referer, $host) === false || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    die('xem con cặk à'); 
}

// 2. CHECK TOKEN
$input = json_decode(file_get_contents('php://input'), true);
$client_token = $input['token'] ?? '';

if ($client_token !== SECRET_TOKEN) {
    http_response_code(403);
    die('xem con cặk à');
}

// 3. XÁC ĐỊNH API URL THEO GAME
$game = $_GET['game'] ?? 'taixiu_md5';

$api_urls = [
    'taixiu_md5' => 'xoclonhacai88.onrender.com/tx',
    'taixiu_hu' => 'xoclonhacai88.onrender.com/tx'
];

if (!isset($api_urls[$game])) {
    http_response_code(400);
    echo json_encode(['error' => 'Game không hợp lệ']);
    exit;
}

$url = $api_urls[$game];

// ================= XỬ LÝ API =================
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Xử lý lỗi kết nối
if (!$response || $httpCode != 200) {
    http_response_code(502);
    echo json_encode(['error' => 'Mất kết nối tới máy chủ game']);
    exit;
}

$data = json_decode($response, true);

// Kiểm tra định dạng JSON
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(502);
    echo json_encode(['error' => 'Dữ liệu API không hợp lệ']);
    exit;
}

// Kiểm tra API có thành công không
if (!isset($data['success']) || $data['success'] !== true) {
    http_response_code(502);
    echo json_encode(['error' => 'API trả về không thành công']);
    exit;
}

// Xử lý dữ liệu trả về theo API mới
if (isset($data['prediction']) && isset($data['next_session']) && isset($data['current_result'])) {
    // Tạo chuỗi xúc xắc từ current_result
    $xuc_xac = '';
    if (isset($data['current_result']['x1']) && isset($data['current_result']['x2']) && isset($data['current_result']['x3'])) {
        $xuc_xac = $data['current_result']['x1'] . '-' . $data['current_result']['x2'] . '-' . $data['current_result']['x3'];
    }
    
    // Lấy phiên hiện tại
    $phien_hien_tai = $data['next_session'];
    
    // Lấy dự đoán
    $du_doan = $data['prediction'];
    
    // Lấy tổng
    $tong = $data['current_result']['tong'] ?? '---';
    
    // Tạo kết quả
    $result = [
        'phien_hien_tai' => $phien_hien_tai,
        'xuc_xac' => $xuc_xac,
        'tong' => $tong,
        'du_doan' => $du_doan,
        'do_tin_cay' => rand(75, 98) . '%' // Random độ tin cậy từ 75-98%
    ];
} else {
    // Fallback nếu dữ liệu không đúng định dạng
    $result = [
        'phien_hien_tai' => '---',
        'xuc_xac' => '---',
        'tong' => '---',
        'du_doan' => '---',
        'do_tin_cay' => '85%'
    ];
}

echo json_encode($result);
?>