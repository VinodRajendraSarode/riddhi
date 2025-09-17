<?php
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $merchantId = "SU2507271310188487157989";
    $saltKey = "01d6b5e1-6db8-4ec0-b2f2-f6c2ecd59051";
    $saltIndex = "1";

    
    $timestamp = time();
    $randomSuffix = rand(1000, 9999);
    $merchantOrdId = "Order-" . $timestamp . "-" . $randomSuffix;

    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $mobile = $_POST['mobile'] ?? '';
    $age = $_POST['age'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $bookingType = $_POST['booking_type'] ?? 'in_clinic';
    $paymentType = $_POST['payment_type'] ?? 'national';

    $amount = ($paymentType == 'international') ? 2000 : 1000;
    $amountInPaise = $amount * 100;

    $transactionId = uniqid("ORD_");
    $callbackUrl = "https://drriddhishomeopathy.com/callback.php";
    $redirectUrl = "https://drriddhishomeopathy.com/redirect.php?merchantOrderId=" . urlencode($merchantOrdId);



    // Step 3: Save to DB as PENDING
    $conn = new mysqli("localhost", "u891391245_vinod", "Vin@d1q2w3$", "u891391245_appointment");
    $conn->connect_error;

    $stmt = $conn->prepare("INSERT INTO phonepe_payments 
    (name, email, mobile, booking_type, age, gender, merchantOrderId, payment_type, amount, phonepe_txn_id,  status) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')");

    $stmt->bind_param(
        "ssssssssds",
        $name,
        $email,
        $mobile,
        $bookingType,
        $age,
        $gender,
        $merchantOrdId,
        $paymentType,
        $amount,
        $transactionId
    );
    $stmt->execute();
    $stmt->close();


   

    $payload = [
        "merchantId" => $merchantId,
        "transactionId" => $transactionId,
        "merchantUserId" => "TX" . $timestamp . $randomSuffix,
        "merchantOrderId" => $merchantOrdId,
        "amount" => $amountInPaise,
        "mobileNumber" => $mobile,
        "callbackUrl" => $callbackUrl,
        "redirectUrl" => $redirectUrl,
        "redirectMode" => "POST",
        "paymentFlow" => [
            "type" => "PG_CHECKOUT",
            "merchantUrls" => [
                "redirectUrl" => $redirectUrl
            ]
        ]
    ];


    $jsonPayload = json_encode($payload);
    $base64Payload = base64_encode($jsonPayload);

    $stringToHash = $base64Payload . "/checkout/v2/pay" . $saltKey;
    $xVerify = hash("sha256", $stringToHash) . "###" . $saltIndex;

    $authUrl = "https://api.phonepe.com/apis/identity-manager/v1/oauth/token";

    $data = [
        "client_id" => $merchantId,
        "client_version" => "1",
        "client_secret" => $saltKey,
        "grant_type" => "client_credentials"
    ];

    $headers = [
        "Content-Type: application/x-www-form-urlencoded"
    ];


    $postFields = http_build_query($data);



    $ch = curl_init($authUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    // Execute and decode response
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);


    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $responseData = json_decode($response, true);

    if ($httpcode == 200 && isset($responseData['access_token'])) {
        $accessToken = $responseData['access_token'];

        $url = "https://api.phonepe.com/apis/pg/checkout/v2/pay";

        $head = [
            "Content-Type: application/json",
            "Authorization: O-Bearer $accessToken"
        ];


        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $head);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            echo json_encode([
                "success" => false,
                "message" => "Curl error: " . curl_error($ch)
            ]);
            curl_close($ch);
            exit;
        }

        curl_close($ch);

        if ($httpcode != 200) {
            echo json_encode([
                "success" => false,
                "message" => "Request failed with status code: $httpcode",
                "raw" => $response
            ]);
            exit;
        }

        $responseData = json_decode($response, true);

        if ($responseData === null) {
            echo json_encode([
                "success" => false,
                "message" => "Failed to decode JSON response",
                "raw" => $response
            ]);
            exit;
        }

        if (isset($responseData['redirectUrl'])) {
            echo json_encode([
                "success" => true,
                "message" => "Payment initiation successful",
                "orderId" => $responseData['orderId'],
                "redirectUrl" => $responseData['redirectUrl']
            ]);
            exit;
        } else {
            echo json_encode([
                "success" => false,
                "message" => "Payment initiation failed",
                "details" => $responseData
            ]);
            exit;
        }
    } else {
        echo "Failed to get token. Response:\n";
        print_r($responseData);
    }
}
