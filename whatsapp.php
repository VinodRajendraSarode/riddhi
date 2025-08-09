<?php

$token = 'EAAUGbReNam8BPJ23pavsueRzOPAWU9eUmN7wvRTSZBea5e8V1Ydbsdd5ZBflrTKZAgv3bwYdwWY4ZBmYwtcSCjfxPY8isUuZCTWl3XLW9Pz3Frk3mWGth7IUQ7ZBC2HKLwDRsMDZArq9ezUhsii9u1caQyIgaGwcghZAkZAiiB8qN3IPGeKtOHjITMNCglhqJACyJSCJ1vzuZAaYgCbIH4Mv26wHWIZAJL8olWGKtvj2ACh7tKquZAAZD';
$phone_number_id = '699170073276074';
$to = '918976931431'; // In international format, e.g., 919999999999
$message = 'Hello from Core PHP and WhatsApp API!';

$url = "https://graph.facebook.com/v22.0/$phone_number_id/messages";

$data = [
    'messaging_product' => 'whatsapp',
    'to' => $to,
    "type" => "template",
    "template" => [
        "name" => "hello_world", // Replace with your approved template name
        "language" => [
        "code" => "en_US"
        ]
    ]
];

$headers = [
    "Authorization: Bearer $token",
    "Content-Type: application/json"
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

// Output response
echo $response;

?>
