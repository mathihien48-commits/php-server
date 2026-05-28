<?php
error_reporting(0);
header('Content-Type: application/json');

$PARTNER_ID  = '12458174723';
$PARTNER_KEY = '7b7a1daf4c8386c6f4390e6a6a27ecca';
$API_URL     = 'https://gachthe1s.com/chargingws/v2';

// 👉 NHẬN GET
$telco  = $_GET['card_type'] ?? '';
$amount = $_GET['amount'] ?? '';
$serial = $_GET['card_serial'] ?? '';
$code   = $_GET['card_code'] ?? '';

if (!$telco || !$amount || !$serial || !$code) {
    echo json_encode(['success'=>false,'message'=>'Thiếu dữ liệu']);
    exit;
}

$request_id = time().rand(1000,9999);
$sign = md5($PARTNER_KEY.$code.$serial);

$data = [
    'partner_id' => $PARTNER_ID,
    'request_id' => $request_id,
    'telco'      => $telco,
    'amount'     => $amount,
    'serial'     => $serial,
    'code'       => $code,
    'sign'       => $sign,
    'callback'   => 'https://domaincuamay.com/callback.php'
];

$ch = curl_init($API_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true); // API vẫn POST
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
$response = curl_exec($ch);
curl_close($ch);

$res = json_decode($response, true);

if (isset($res['status']) && $res['status'] == 99) {
    echo json_encode(['success'=>true,'message'=>'Thẻ đang xử lý']);
} else {
    echo json_encode([
        'success'=>false,
        'message'=>$res['message'] ?? 'Nạp thất bại'
    ]);
}
