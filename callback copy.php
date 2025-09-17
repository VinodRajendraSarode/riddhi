<?php
  


    $merchantId = "SU2507271310188487157989";
    $saltKey = "01d6b5e1-6db8-4ec0-b2f2-f6c2ecd59051";
    $saltIndex = "1";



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
          $orderId = "TX123rrty34432456"; // Replace with your actual orderId
        $url = "https://api.phonepe.com/apis/pg/checkout/v2/order/$orderId/status?details=false";

        
    } else {
        echo "Failed to get token. Response:\n";
        print_r($responseData);
    }

    $head = [
        "Content-Type: application/json",
        "Authorization: O-Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJleHBpcmVzT24iOjE3MTIyNTM2MjU2NDQsIm1lcmNoYW50SWQiOiJWMlNVQlVBVCJ9.7aVzYI_f_77-bBicEcRNuYx093b2wCsgl_WFNkKqAPY"
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        echo 'Curl error: ' . curl_error($ch);
    } elseif ($httpcode != 200) {
        echo "HTTP Status Code: $httpcode\n";
        echo "Response: $response\n";
    } else {
        $responseData = json_decode($response, true);
        
        if ($responseData === null) {
            echo "Invalid JSON response\n";
            echo "Raw response: $response\n";
        } else {
            // Handle the response
            echo "<pre>";
            print_r($responseData);
            echo "</pre>";

            // You can redirect or log status
            if ($responseData['success'] === true && $responseData['code'] === 'PAYMENT_SUCCESS') {
                header("Location: thankyou.html");
                exit;
            } else {
                header("Location: payment_failed.html");
                exit;
            }
        }
    }

    curl_close($ch);
?>
