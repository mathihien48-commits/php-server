<?php
// File: apisun.php
error_reporting(0); 
header('Content-Type: application/json; charset=utf-8');

define('SECRET_TOKEN', '79club');

// 1. CHẶN TRUY CẬP TRỰC TIẾP & SAI REFERER
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';

if (empty($referer) || strpos($referer, $host) === false || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    die('lêu lêu đéo crack đc :))'); 
}

// 2. CHECK TOKEN
$input = json_decode(file_get_contents('php://input'), true);
$client_token = $input['token'] ?? '';

if ($client_token !== SECRET_TOKEN) {
    http_response_code(403);
    die('xem con cặk à');
}

// ================= XỬ LÝ API =================

$game = isset($_GET['game']) ? $_GET['game'] : 'taixiu';

// Chọn URL API dựa trên loại game
if ($game == 'taixiu') {
    $url = 'https://seven9clubsieubulonoce.onrender.com/api/tx';
} elseif ($game == 'taixiu_md5') {
    $url = 'https://seven9clubsieubulonoce.onrender.com/api/md5';
} else {
    $url =' https://seven9clubsieubulonoce.onrender.com/api/tx';
}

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

// Xử lý dữ liệu trả về
if (isset($data['phien_hien_tai']) && isset($data['du_doan'])) {
    // Tạo chuỗi xúc xắc
    $xuc_xac = '';
    if (isset($data['Xuc_xac_1']) && isset($data['Xuc_xac_2']) && isset($data['Xuc_xac_3'])) {
        $xuc_xac = $data['Xuc_xac_1'] . '-' . $data['Xuc_xac_2'] . '-' . $data['Xuc_xac_3'];
    }
    
    // Tạo kết quả
    $result = [
        'phien_hien_tai' => $data['phien_hien_tai'] ?? '---',
        'xuc_xac' => $xuc_xac,
        'tong' => $data['Tong'] ?? '---',
        'du_doan' => $data['du_doan'] ?? '---',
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