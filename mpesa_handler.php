<?php

function get_mpesa_access_token() {
    $credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);

    $ch = curl_init(MPESA_AUTH_URL);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    // Point to the certificate bundle for local testing
    // This is a more reliable method than disabling SSL verification
    $cert_path = 'C:\\xampp\\php\\certs\\cacert.pem'; // Make sure this path is correct
    if (!file_exists($cert_path)) {
        // If the cert file doesn't exist, we have a clear problem.
        return ['error' => 'Certificate file not found at: ' . $cert_path . '. Please ensure you have downloaded it and placed it in the correct folder.'];
    }
    curl_setopt($ch, CURLOPT_CAINFO, $cert_path);

    $response = curl_exec($ch);

    if ($response === false) {
        // If curl_exec() returns false, there was a definite error.
        $error_msg = curl_error($ch);
        curl_close($ch);
        return ['error' => 'cURL Error: ' . $error_msg];
    }

    curl_close($ch);

    $result = json_decode($response);
    if ($result === null) {
        // If JSON decoding fails, the response was not valid JSON.
        return ['error' => 'Invalid response from server. Raw response: ' . htmlspecialchars($response)];
    }
    return ['access_token' => $result->access_token ?? null, 'response' => $result];
}

function initiate_stk_push($phone, $amount, $booking_id) {
    $token_result = get_mpesa_access_token();

    if (isset($token_result['error']) || !isset($token_result['access_token'])) {
        $error_details = $token_result['error'] ?? json_encode($token_result['response']);
        return ['success' => false, 'message' => 'Could not get access token. Details: ' . $error_details];
    }
    $access_token = $token_result['access_token'];

    $timestamp = date('YmdHis');
    $password = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);

    // Format phone number to Safaricom's standard (254...)
    $phone_number = '254' . substr($phone, -9);

    $stk_push_data = [
        'BusinessShortCode' => MPESA_SHORTCODE,
        'Password'          => $password,
        'Timestamp'         => $timestamp,
        'TransactionType'   => 'CustomerPayBillOnline', // or 'CustomerBuyGoodsOnline'
        'Amount'            => round($amount), // Amount must be an integer
        'PartyA'            => $phone_number,
        'PartyB'            => MPESA_SHORTCODE,
        'PhoneNumber'       => $phone_number,
        'CallBackURL'       => MPESA_CALLBACK_URL,
        'AccountReference'  => 'ARC' . $booking_id,
        'TransactionDesc'   => 'Payment for Booking #' . $booking_id
    ];

    $data_string = json_encode($stk_push_data);

    $ch = curl_init(MPESA_STK_PUSH_URL);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $access_token
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);

    // Point to the certificate bundle for local testing
    $cert_path = 'C:\\xampp\\php\\certs\\cacert.pem'; // Make sure this path is correct
    curl_setopt($ch, CURLOPT_CAINFO, $cert_path);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if (isset($result['ResponseCode']) && $result['ResponseCode'] == '0') {
        // STK Push initiated successfully
        // We will wait for the callback to confirm the payment
        return ['success' => true, 'message' => 'STK Push sent to your phone. Please enter your M-Pesa PIN to complete the payment.'];
    } else {
        // STK Push failed
        $error_message = $result['errorMessage'] ?? 'An unknown error occurred.';
        return ['success' => false, 'message' => $error_message];
    }
}
?>