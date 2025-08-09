<?php
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $merchantId = "TEST-M23CII80NRYLE_25072";
    $saltKey = "NTkyMDM5OGYtNjFiZS00YWU3LWExZjgtNmRmMWQ3YjBjMzBm";
    $saltIndex = "1";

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
    $redirectUrl = "https://drriddhishomeopathy.com/appointment.html";


    // Step 3: Save to DB as PENDING
    $conn = new mysqli("localhost", "u891391245_vinod", "Vin@d1q2w3$", "u891391245_appointment");
    $conn->connect_error;

    $stmt = $conn->prepare("INSERT INTO phonepe_payments 
    (name, email, mobile, age, gender, booking_type, payment_type, amount, phonepe_txn_id, status) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')");

    $stmt->bind_param(
        "sssssssds",
        $name,
        $email,
        $mobile,
        $age,
        $gender,
        $bookingType,
        $paymentType,
        $amount,
        $transactionId
    );
    $stmt->execute();
    $stmt->close();




    $payload = [
        "merchantId" => $merchantId,
        "transactionId" => $transactionId,
        "merchantUserId" => "user_" . time(),
        "amount" => $amountInPaise,
        "mobileNumber" => $mobile,
        "callbackUrl" => $callbackUrl,
        "redirectUrl" => $redirectUrl,
        "redirectMode" => "POST",
        "paymentInstrument" => [
            "type" => "PAY_PAGE"
        ]
    ];


    $jsonPayload = json_encode($payload);
    $base64Payload = base64_encode($jsonPayload);

    $stringToHash = $base64Payload . "/checkout/v2/pay" . $saltKey;
    $xVerify = hash("sha256", $stringToHash) . "###" . $saltIndex;

    $authUrl = "https://api-preprod.phonepe.com/apis/pg-sandbox/v1/oauth/token";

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

        $url = "https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2/pay";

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
            echo 'Curl error: ' . curl_error($ch);
        } else {
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($httpcode != 200) {
                echo "Request failed with status code: $httpcode\n";
                echo "Response: $response\n";
            } else {
                $responseData = json_decode($response, true);
                if ($responseData === null) {
                    echo "Failed to decode JSON response.\n";
                    echo "Response was: $response\n";
                } else {
                    if (isset($responseData['success']) && $responseData['success'] === true) {
                        // Success: redirectUrl or payment info available here
                        echo "Payment created successfully.\n";
                        echo "Redirect URL: " . ($responseData['data']['instrumentResponse']['redirectInfo']['url'] ?? 'No URL provided') . "\n";
                    } else {
                        // API returned error, print message
                        echo "Payment initiation failed: " . ($responseData['message'] ?? 'Unknown error') . "\n";
                        echo "Full response:\n";
                        print_r($responseData);
                    }
                }
            }
        }

        curl_close($ch);

        $responseData = json_decode($response, true);
        if ($httpCode === 200 && isset($responseData['success']) && $responseData['success'] === true) {
            return $responseData['data']['redirectInfo']['url'];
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
