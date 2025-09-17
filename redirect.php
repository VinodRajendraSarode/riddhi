<?php
// Example: redirect.php
 $merchantId = "SU2507271310188487157989";
$saltKey = "01d6b5e1-6db8-4ec0-b2f2-f6c2ecd59051";
$saltIndex = "1";

// Get query parameters (if PhonePe sends any, usually limited)
$merchantOrderId = $_GET['merchantOrderId'] ?? '';
// $transactionId   = $_GET['transactionId'] ?? '';

if($merchantOrderId){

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

        $url = "https://api.phonepe.com/apis/pg/checkout/v2/order/$merchantOrderId/status";

        $head = [
            "Content-Type: application/json",
            "Authorization: O-Bearer $accessToken"
        ];


        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "Authorization: O-Bearer $accessToken"
        ]);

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

          $conn = new mysqli("localhost", "u891391245_vinod", "Vin@d1q2w3$", "u891391245_appointment");
            $conn->connect_error;

            $stmt = $conn->prepare("UPDATE phonepe_payments SET status=? WHERE merchantOrderId=?");
            $stmt->bind_param("ss",  $responseData['state'], $merchantOrderId);
            $stmt->execute();
            $stmt->close();


            $sql = "SELECT * FROM phonepe_payments WHERE merchantOrderId = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $merchantOrderId);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
             $conn->close();
            if($result->num_rows > 0){
                $row = $result->fetch_assoc();
                $customerName = $row['name'];
                $to = $row['email'];
                $mobile_no = $row['mobile'];
                $service = $row['booking_type'];
                $amount = $row['amount'];
                $appointmentDate = $row['created_at'];
                $appointmentDate = $row['created_at'];
                $status = $row['status'];

            }
           



        if($responseData['state'] == 'FAILED'){
            if ($result->num_rows > 0) {
                $subject = "Payment Failed ";
                $message = "Payment Failed\n\n" .
                "Dear $customerName,\n" .
                "We noticed that your payment for the following appointment has failed\n" .
                "Details:\n" .          
                "    Appointment ID: $merchantOrderId\n" .
                "    Date: $appointmentDate\n" .
                "    Mobile No: $mobile_no\n" .
                "    Service: $service\n" .
                "    Amount: $amount\n" .
                        
                "Please try again using a different payment method, or contact our support team for assistance.\n" .
                "Thank you,\n" .
                "Dr. Riddhi's Clinic.\n" .
                "Contact: +91-8329161475  ";
                $headers = "From: care@drriddhishomeopathy.com" . "\r\n" .
                            "Reply-To: care@drriddhishomeopathy.com" . "\r\n" .
                            "X-Mailer: PHP/" . phpversion();
                            }
                
                mail($to, $subject, $message, $headers);
                  $message = "Dear Dr. Riddhi, \n\n" .
                "The payment from $customerName  for $service has failed / cancelled.  \n" .
                "    Appointment ID: $merchantOrderId\n" .
                "    Date: $appointmentDate\n" .
                "    Mobile No: $mobile_no\n" .
                "    Amount: $amount\n" .
                        
                "Regards,\n" .
                "Dr. Riddhi's Clinic.\n" .
                "Contact: +91-8329161475      
                    ";
                mail('care@drriddhishomeopathy.com', $subject, $message, $headers);
            header("Location: payment_failed.html");
        } else if($responseData['state'] == 'COMPLETED'){
            if ($result->num_rows > 0) {
                $subject = "Appointment Confirmation - Dr. Riddhi's Clinic";
                $message = "Appointment Confirmation\n\n" .
                    
                "Dear $customerName,\n" .
                "Your appointment has been confirmed.\n" .
                "Details:\n" .          
                "    Appointment ID: $merchantOrderId\n" .
                "    Date: $appointmentDate\n" .
                "    Mobile No: $mobile_no\n" .
                "    Service: $service\n" .
                "    Amount: $amount\n" .
                        
                "We look forward to seeing you.\n" .
                "Best regards,\n" .
                "Dr. Riddhi's Clinic.\n" .
                "Contact: +91-8329161475  ";
                $headers = "From: care@drriddhishomeopathy.com" . "\r\n" .
                            "Reply-To: care@drriddhishomeopathy.com" . "\r\n" .
                            "X-Mailer: PHP/" . phpversion();
                mail($to, $subject, $message, $headers);

                  $message = "Dear Dr. Riddhi, \n\n" .
                "Payment has been successfully received from $customerName for Consultation.  \n" .
                "    Appointment ID: $merchantOrderId\n" .
                "    Date: $appointmentDate\n" .
                "    Mobile No: $mobile_no\n" .
                 "    Service: $service\n" .
                "    Amount: $amount\n" .
                        
                "Regards,\n" .
                "Dr. Riddhi's Clinic.\n" .
                "Contact: +91-8329161475      
                    ";
                mail('care@drriddhishomeopathy.com', $subject, $message, $headers);



                }
            header("Location: thankyou.html");
        } else {
             if ($result->num_rows > 0) {
                $subject = "Payment $status ";
                $message = "Payment $status\n\n" .
                "Dear $customerName,\n\n" .
                "We noticed that your payment for the following appointment has $status\n" .
                "Details:\n" .          
                "    Appointment ID: $merchantOrderId\n" .
                "    Date: $appointmentDate\n" .
                "    Mobile No: $mobile_no\n" .
                "    Service: $service\n" .
                "    Amount: $amount\n" .
                        
                "Please try again using a different payment method, or contact our support team for assistance.\n" .
                "Thank you,\n" .
                "Dr. Riddhi's Clinic.\n" .
                "Contact: +91-8329161475      
                    ";
                $headers = "From: care@drriddhishomeopathy.com" . "\r\n" .
                            "Reply-To: care@drriddhishomeopathy.com" . "\r\n" .
                            "X-Mailer: PHP/" . phpversion();
                            }
                
                mail($to, $subject, $message, $headers);
                $message =  "Dear Dr. Riddhi, \n\n" .
                "The payment from $customerName  for $service has failed / cancelled.  \n" .
                "    Appointment ID: $merchantOrderId\n" .
                "    Date: $appointmentDate\n" .
                "    Mobile No: $mobile_no\n" .
                "    Amount: $amount\n" .
                        
                "Regards,\n" .
                "Dr. Riddhi's Clinic.\n" .
                "Contact: +91-8329161475      
                    ";
                mail('care@drriddhishomeopathy.com', $subject, $message, $headers);
             header("Location: payment_failed.html");
        }

        
       



       
    } else {
         header("Location: payment_failed.html");
    }
    


} else {
    header("Location: payment_failed.html");
}

?>
