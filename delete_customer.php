<?php
require 'auth.php';
require_login();
require 'db.php';

// Check for customer ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("No customer specified.");
}
$id = intval($_GET['id']);

try {
    $pdo->beginTransaction();

    // Remove related notifications/logs/payments for referential integrity
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE customer_id=?");
    $stmt->execute([$id]);

    $stmtLogs = $pdo->prepare("DELETE FROM logs WHERE customer_id=?");
    $stmtLogs->execute([$id]);

    $stmtPayments = $pdo->prepare("DELETE FROM payments WHERE customer_id=?");
    $stmtPayments->execute([$id]);

    $stmtCustomer = $pdo->prepare("DELETE FROM customers WHERE id=? LIMIT 1");
    $stmtCustomer->execute([$id]);

    $pdo->commit();
    header('Location: customers.php?deleted=1');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: customers.php?error=' . urlencode($e->getMessage() ?: 'Failed to delete customer.'));
    exit;
}
?>
