<?php
require '../db.php';

// Read the M-Pesa response from the request body
$mpesa_response = file_get_contents('php://input');

// Log the response for debugging purposes
$log_file = "mpesa_callback.log";
file_put_contents($log_file, $mpesa_response . PHP_EOL, FILE_APPEND);

$data = json_decode($mpesa_response, true);

if (isset($data['Body']['stkCallback'])) {
    $stkCallback = $data['Body']['stkCallback'];
    $resultCode = $stkCallback['ResultCode'];

    if ($resultCode === 0) {
        // Payment was successful
        $callbackMetadata = $stkCallback['CallbackMetadata']['Item'];
        $amount = null;
        $mpesaReceiptNumber = null;

        foreach ($callbackMetadata as $item) {
            if ($item['Name'] === 'Amount') {
                $amount = $item['Value'];
            }
            if ($item['Name'] === 'MpesaReceiptNumber') {
                $mpesaReceiptNumber = $item['Value'];
            }
        }

        // Extract booking_id from AccountReference (e.g., "ARC123")
        $accountReference = $stkCallback['AccountReference'];
        $booking_id = (int) substr($accountReference, 3);

        if ($booking_id > 0 && $amount) {
            $pdo->beginTransaction();
            try {
                // 1. Update the booking to mark it as paid
                $update_booking = $pdo->prepare("UPDATE bookings SET paid = 1 WHERE booking_id = ?");
                $update_booking->execute([$booking_id]);

                // 2. Create a record in the payments table
                $insert_payment = $pdo->prepare("INSERT INTO payments (booking_id, amount, method, status, reference) VALUES (?, ?, 'M-Pesa', 'paid', ?)");
                $insert_payment->execute([$booking_id, $amount, $mpesaReceiptNumber]);

                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                // Log error if transaction fails
                file_put_contents($log_file, "DB Error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
            }
        }
    }
}
?>