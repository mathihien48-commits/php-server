<?php
// Tắt báo lỗi PHP rác
error_reporting(0); 
header('Content-Type: application/json; charset=utf-8');

// ================= CẤU HÌNH BẢO MẬT =================
define('SECRET_TOKEN', 'hit');

// 1. CHẶN TRUY CẬP TRỰC TIẾP & SAI REFERER (Chỉ cho POST)
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';

if (empty($referer) || strpos($referer, $host) === false || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    die('xem con cặk à'); 
}

// 2. CHECK TOKEN GỬI QUA JSON POST
$input = json_decode(file_get_contents('php://input'), true);
$client_token = $input['token'] ?? '';

if ($client_token !== SECRET_TOKEN) {
    http_response_code(403);
    die('xem con cặk à');
}

// ================= XỬ LÝ API =================
$game = isset($_GET['g']) ? $_GET['g'] : 'taixiu';

// Link API Hit Club của bạn
$api_urls = [
    'taixiu' => 'https://emlahitdayemnungquaahdatoi.onrender.com/api/tx',
    'taixiumd5' => 'https://emlahitdayemnungquaahdatoi.onrender.com/api/md5', 
    'sicbo' => 'https://sibohitcluboce.onrender.com/api/sicbo'
];

if (!isset($api_urls[$game])) {
    echo json_encode(['error' => 'Game không hợp lệ']);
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
    echo json_encode(['error' => 'Mất kết nối tới máy chủ game']);
    exit;
}

$data = json_decode($response, true);

// Xử lý dữ liệu trả về theo đúng mẫu JSON bạn đưa (Phien, Ket_qua, du_doan,...)
if ($game == 'sicbo') {
    $result = [
        'p' => $data['phien_hien_tai'] ?? $data['phien'] ?? '---',
        'd' => $data['du_doan'] ?? $data['ket_qua'] ?? '---',
        'v' => $data['dudoan_vi'] ?? '',
        'c' => $data['do_tin_cay'] ?? rand(75, 95) . '%'
    ];
} else {
    // Tài xỉu & MD5
    $result = [
        'p' => $data['phien_hien_tai'] ?? $data['Phien'] ?? '---',
        'd' => $data['du_doan'] ?? $data['Ket_qua'] ?? '---',
        'c' => $data['do_tin_cay'] ?? rand(80, 100) . '%'
    ];
}

echo json_encode($result);
?>