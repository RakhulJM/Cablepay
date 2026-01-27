<?php
$config = require 'instamojo_config.php';

$data = [
    "amount" => "100", // change as needed
    "purpose" => "Cable Bill Payment (Test)",
    "buyer_name" => "Test Customer",
    "email" => "test@example.com",
    "phone" => "9000000000",
    "redirect_url" => "http://localhost/success.php",
    "webhook" => "http://localhost/instamojo_webhook.php"
];

// cURL call
$ch = curl_init($config['api_base'] . "payment_requests/");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-Api-Key: {$config['client_id']}",
    "X-Auth-Token: {$config['client_secret']}",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);

if($response === false){
    echo "API Error: ".curl_error($ch);
    curl_close($ch);
    exit;
}

$status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$res = json_decode($response, true);

if($status_code !== 201){
    // Print full response for debugging
    echo "<pre>API Error: HTTP $status_code\n";
    print_r($res);
    echo "</pre>";
    exit;
}

// Instamojo test returns under ['payment_request']['longurl']
if(isset($res['payment_request']['longurl'])){
    echo "<h2>Payment Link Created!</h2>";
    echo "<a href='" . htmlspecialchars($res['payment_request']['longurl']) . "' target='_blank'>Pay Now (Instamojo Test)</a><br>";
    echo "<pre>"; print_r($res['payment_request']); echo "</pre>";
} else {
    echo "<pre>Unexpected API response:\n";
    print_r($res);
    echo "</pre>";
}
?>
