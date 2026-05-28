<?php
// Tắt báo lỗi PHP
error_reporting(0); 
header('Content-Type: application/json; charset=utf-8');

// ================= CẤU HÌNH BẢO MẬT =================
define('B52_TOKEN', 'sao789');

$referer = $_SERVER['HTTP_REFERER'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';

// Chặn truy cập không phải POST hoặc sai Referer
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($referer) || strpos($referer, $host) === false) {
    http_response_code(403);
    die('xem con cặk à'); 
}

// Check Token từ Body JSON
$input = json_decode(file_get_contents('php://input'), true);
if (($input['token'] ?? '') !== B52_TOKEN) {
    http_response_code(403);
    die('xem con cặk à');
}

// ================= XỬ LÝ API NGUỒN MỚI =================
$game = $_GET['g'] ?? 'taixiu';
$api_urls = [
    'taixiu' => 'sao789oceskibidi.onrender.com/tx',
    'taixiumd5' => 'sao789oceskibidi.onrender.com/md5'
];

if (!isset($api_urls[$game])) {
    echo json_encode(['error' => 'Game không tồn tại']);
    exit;
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $api_urls[$game]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if (!$response || $httpCode != 200) {
    http_response_code(502);
    echo json_encode(['error' => 'Mất kết nối server game']);
    exit;
}

$data = json_decode($response, true);

// Mapping dữ liệu trả về cho Client
$result = [
    'p' => $data['phien_hien_tai'] ?? $data['Phien'] ?? '---',
    'd' => $data['du_doan'] ?? $data['Ket_qua'] ?? '---',
    'c' => $data['do_tin_cay'] ?? rand(88, 99) . '%'
];

echo json_encode($result, JSON_UNESCAPED_UNICODE);
?>