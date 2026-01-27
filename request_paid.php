<?php
require 'db.php';
require_once __DIR__ . '/vendor/autoload.php';
use Twilio\Rest\Client;

session_start();
if (!isset($_SESSION['customer_id'])) { echo json_encode(['ok'=>false, 'err'=>'no session']); exit; }
$cid = $_SESSION['customer_id'];
$now = date('Y-m-d H:i:s');

// Mark all unpaid for this customer as paid!
$stmt = $pdo->prepare("UPDATE payments SET status='paid', paid_at=? WHERE customer_id=? AND (status='pending' OR status='requested')");
$stmt->execute([$now, $cid]);

// Fetch phone and name to send SMS
$stmtC = $pdo->prepare("SELECT phone, name FROM customers WHERE id=?");
$stmtC->execute([$cid]);
$cust = $stmtC->fetch(PDO::FETCH_ASSOC);

if ($cust && !empty($cust['phone'])) {
    $account_sid = 'AC279a21c55d07ad68636f4e368f7c8d31';   // Twilio SID
    $auth_token  = 'd4f54e226b4b0827a7e944a524666c16';     // Twilio token
    $twilio_number = '+15074787266';
    $msg = "Dear {$cust['name']}, your payment has been received successfully. Thank you for using CablePay+!";
    $client = new Client($account_sid, $auth_token);
    try {
        $client->messages->create(
            "+91".$cust['phone'],
            ["from" => $twilio_number, "body" => $msg]
        );
    } catch (Exception $e) {
        error_log("Twilio SMS error: ".$e->getMessage());
    }
}

echo json_encode(['ok'=>true]);
?>
