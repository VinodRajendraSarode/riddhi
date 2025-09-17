<?php
// callback.php

// 1. Read the POST data from PhonePe
$payload = file_get_contents('php://input');
$data = json_decode($payload, true);

print_r("data :- {$data}");


// Log for debugging
file_put_contents("phonepe_callback.log", date('Y-m-d H:i:s') . " - " . $payload . PHP_EOL, FILE_APPEND);

// 2. Get signature from header
$headers = getallheaders();
$receivedSignature = isset($headers['X-VERIFY']) ? $headers['X-VERIFY'] : '';

$merchantId = "SU2507271310188487157989";
$saltKey = "01d6b5e1-6db8-4ec0-b2f2-f6c2ecd59051";
$saltIndex = "1";

// 3. Generate expected signature
$base64Payload = base64_encode($payload);
$path = "/pg/v1/status/{$merchantId}/{$data['transactionId']}";
$expectedSignature = hash('sha256', $base64Payload . $path . $saltKey);

// 4. Verify signature
if ($receivedSignature !== $expectedSignature) {
    header("Location: /payment_failed.html");
    exit;
}

// 5. Verify payment status with PhonePe API
$apiUrl = "https://api.phonepe.com/apis/pg/v1/status/{$merchantId}/{$data['transactionId']}";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-VERIFY: $expectedSignature",
    "X-MERCHANT-ID: $merchantId"
]);
$response = curl_exec($ch);
curl_close($ch);

$statusData = json_decode($response, true);
echo "check";

print_r($response);

// 6. Check if payment is completed
// if ($statusData['success'] && $statusData['data']['state'] === "COMPLETED") {
//     header("Location: /thankyou.html");
//     exit;
// } else {
//    header("Location: /payment_failed.html");
//     exit;
// }

// Respond to PhonePe
http_response_code(200);
echo "Callback processed";
?>
