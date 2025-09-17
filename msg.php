



<?php

  $conn = new mysqli("localhost", "u891391245_vinod", "Vin@d1q2w3$", "u891391245_appointment");
  $conn->connect_error;

  $appointmentId = 'Order-1755073329-9712';

$sql = "SELECT * FROM phonepe_payments WHERE merchantOrderId = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $appointmentId);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {

  $customerName = $row['name'];
  $to = $row['email'];
  $mobile_no = $row['mobile'];
  $service = $row['booking_type'];
  $amount = $row['amount'];
  $appointmentDate = $row['created_at'];

  $subject = "Appointment Confirmation - Dr. Riddhi's Clinic";
  $message = "Appointment Confirmation
      
  Dear $customerName,
  Your appointment has been confirmed.
  Details:          
    Appointment ID: $appointmentId
    Date: $appointmentDate
    Mobile No: $mobile_no
    Service: $service
    Amount: $amount
          
  We look forward to seeing you.
  Best regards,
  Dr. Riddhi's Clinic.
  Contact: +91-8329161475      
      ";
  $headers = "From: care@drriddhishomeopathy.com" . "\r\n" .
            "Reply-To: care@drriddhishomeopathy.com" . "\r\n" .
             "Bcc: care@drriddhishomeopathy.com\r\n".
            "X-Mailer: PHP/" . phpversion();

 if (mail($to, $subject, $message, $headers)) {
        echo "Email sent successfully to customer & admin!";
    } else {
        echo "Failed to send email.";
    }


  $subject = "Payment Failed ";
  $message = "Payment Failed
  Dear $customerName
  We noticed that your payment for the following appointment has failed
  Details:          
      Appointment ID: $appointmentId
      Date: $appointmentDate
      Mobile No: $mobile_no
      Service: $service
      Amount: $smount
          
  Please try again using a different payment method, or contact our support team for assistance.
  Thank you,
  Dr. Riddhi's Clinic.
  Contact: +91-8329161475      
      ";
  $headers = "From: care@drriddhishomeopathy.com" . "\r\n" .
            "Reply-To: care@drriddhishomeopathy.com" . "\r\n" .
            "Bcc: care@drriddhishomeopathy.com\r\n".
            "X-Mailer: PHP/" . phpversion();

             if (mail($to, $subject, $message, $headers)) {
        echo "Email sent successfully to customer & admin!";
    } else {
        echo "Failed to send email.";
    }



}






?>

