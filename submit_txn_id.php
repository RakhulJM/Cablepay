<?php
require 'db.php';
session_start();

if (!isset($_SESSION['customer_id'])) {
    header('Location: customer_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['txn_id']) && isset($_POST['payment_id'])) {
    $payment_id = intval($_POST['payment_id']);
    $txn_id = trim($_POST['txn_id']);
    $now = date('Y-m-d H:i:s');
    // 30 days from now (for monthly plan)
    $new_due = date('Y-m-d', strtotime('+30 days'));

    // Mark payment as paid, store txn_id, update paid_at and due_date
    $stmt = $pdo->prepare(
      "UPDATE payments SET txn_id=?, status='paid', paid_at=?, due_date=? WHERE id=?"
    );
    $stmt->execute([$txn_id, $now, $new_due, $payment_id]);

    // Redirect back with success
    header("Location: customer_dashboard.php?txn_success=1");
    exit;
} else {
    echo "Invalid request.";
}
?>
