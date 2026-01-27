<?php
require_once __DIR__ . '/vendor/autoload.php';
use Twilio\Rest\Client;

function sendNotification($to, $message) {
    $account_sid = 'AC279a21c55d07ad68636f4e368f7c8d31';
    $auth_token = 'd4f54e226b4b0827a7e944a524666c16';
    $twilio_number = '+15074787266';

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
