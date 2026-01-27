<?php
require 'db.php';
require_once __DIR__ . '/vendor/autoload.php';
use Twilio\Rest\Client;

// Twilio credentials
$account_sid    = $acc_sid; // Your Twilio SID
    $auth_token     = $authtok;    // Your Twilio Auth Token
    $twilio_number  = $twilnum;  // Your Twilio phone number
$client         = new Client($account_sid, $auth_token);

// Remind customers whose payment is due in 3 or 5 days, and still not paid
$days_array = [3, 5];

foreach ($days_array as $days_before) {
    $query = $pdo->prepare("
        SELECT p.id, p.amount, p.due_date, c.name, c.phone 
        FROM payments p 
        LEFT JOIN customers c ON p.customer_id = c.id
        WHERE p.status = 'pending' 
          AND DATEDIFF(p.due_date, CURDATE()) = ?
    ");
    $query->execute([$days_before]);
    $results = $query->fetchAll(PDO::FETCH_ASSOC);

    foreach ($results as $row) {
        if ($row['phone']) {
            $msg = "Reminder: Dear {$row['name']}, your CablePay+ bill of ₹{$row['amount']} is due on {$row['due_date']}. Kindly pay to avoid service interruption.";
            $client->messages->create(
                '+91' . $row['phone'],
                ['from' => $twilio_number, 'body' => $msg]
            );
        }
    }
}
echo "Reminder SMS sent for all due customers.";
?>
