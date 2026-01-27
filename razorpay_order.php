<?php
require 'db.php';
session_start();

if (!isset($_SESSION['customer_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$razorpayConfig = require __DIR__ . '/razorpay_config.php';
$keyId = $razorpayConfig['key_id'] ?? '';
$keySecret = $razorpayConfig['key_secret'] ?? '';

if (!$keyId || !$keySecret) {
    http_response_code(500);
    echo json_encode(['error' => 'Razorpay not configured']);
    exit;
}

header('Content-Type: application/json');

$paymentId = (int)($_POST['payment_id'] ?? 0);
if ($paymentId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payment_id']);
    exit;
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("SELECT amount, customer_id FROM payments WHERE id=? AND status='pending' FOR UPDATE");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$payment) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['error' => 'Pending payment not found']);
        exit;
    }
    if ((int)$payment['customer_id'] !== (int)$_SESSION['customer_id']) {
        $pdo->rollBack();
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }

    $amountPaise = (int)round($payment['amount'] * 100);
    $receiptId = 'CPAY_' . $paymentId . '_' . time();

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode([
            'amount'   => $amountPaise,
            'currency' => 'INR',
            'receipt'  => $receiptId,
            'notes'    => ['payment_id' => $paymentId]
        ]),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 10
    ]);
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        $pdo->rollBack();
        http_response_code(502);
        echo json_encode(['error' => 'Razorpay request failed']);
        curl_close($ch);
        exit;
    }
    curl_close($ch);
    $order = json_decode($response, true);
    if (!isset($order['id'])) {
        $pdo->rollBack();
        http_response_code(502);
        echo json_encode(['error' => 'Invalid Razorpay response']);
        exit;
    }

    require_once __DIR__ . '/razorpay_helpers.php';
    ensurePaymentRazorpayColumns($pdo);
    $update = $pdo->prepare("UPDATE payments SET razorpay_order_id=? WHERE id=?");
    $update->execute([$order['id'], $paymentId]);
    $pdo->commit();

    echo json_encode([
        'order_id'   => $order['id'],
        'amount'     => $amountPaise,
        'payment_id' => $paymentId,
        'key_id'     => $keyId
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
    error_log('razorpay_order error: ' . $e->getMessage());
}
