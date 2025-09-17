<?php
// callback.php - receives server-to-server notifications

$payload = file_get_contents('php://input');
$data = json_decode($payload, true);
file_put_contents("callback_log.txt", date('Y-m-d H:i:s') . " - " . $payload . PHP_EOL, FILE_APPEND);


// Optional: verify signature using X-VERIFY header
$headers = getallheaders();
$receivedSignature = $headers['X-VERIFY'] ?? '';

// Extract transactionId and status
$transactionId = $data['transactionId'] ?? '';
$status = $data['state'] ?? 'PENDING';

// Update database
  $conn = new mysqli("localhost", "u891391245_vinod", "Vin@d1q2w3$", "u891391245_appointment");
    $conn->connect_error;

$stmt = $conn->prepare("UPDATE phonepe_payments SET status=? WHERE phonepe_txn_id=?");
$stmt->bind_param("ss", $status, $transactionId);
$stmt->execute();
$stmt->close();
$conn->close();

// Respond to PhonePe
http_response_code(200);
echo "Callback processed";

// Optional: log payload for debugging
file_put_contents("callback_log.txt", date('Y-m-d H:i:s') . " - " . $payload . PHP_EOL, FILE_APPEND);
?>
