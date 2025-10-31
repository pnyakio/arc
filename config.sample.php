<?php
// M-Pesa API Configuration Sample
//
// IMPORTANT: Copy this file to config.php and fill in your actual credentials.
// The config.php file is ignored by Git to protect your secrets.

// Set to 'sandbox' for testing, 'live' for production
define('MPESA_ENV', 'sandbox');

define('MPESA_CONSUMER_KEY', 'YOUR_CONSUMER_KEY');
define('MPESA_CONSUMER_SECRET', 'YOUR_CONSUMER_SECRET');
define('MPESA_SHORTCODE', 'YOUR_SHORTCODE');
define('MPESA_PASSKEY', 'YOUR_PASSKEY');

// The URL that M-Pesa will call to notify you of the payment status.
define('MPESA_CALLBACK_URL', 'https://your-publicly-accessible-url.com/arc_retreat_transport_system/client/callback.php');

?>