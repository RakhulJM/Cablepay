<?php
require_once __DIR__ . '/vendor/autoload.php';
use Twilio\Rest\Client;

function sendNotification($to, $message) {
    $account_sid    = $acc_sid; // Your Twilio SID
    $auth_token     = $authtok;    // Your Twilio Auth Token
    $twilio_number  = $twilnum;  // Your Twilio phone number

    $client = new Client($account_sid, $auth_token);

    try {
        $client->messages->create(
            $to, // e.g. '+919876543210'
            ['from' => $twilio_number, 'body' => $message]
        );
        return true;
    } catch (Exception $e) {
        error_log("Twilio SMS error: ".$e->getMessage());
        return false;
    }
}
?>
