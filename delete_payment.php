<?php
require 'auth.php';
require_login();
require 'db.php';

// Check for payment ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("No payment specified.");
}
$id = intval($_GET['id']);

// Delete payment
$stmt = $pdo->prepare("DELETE FROM payments WHERE id=?");
$stmt->execute([$id]);

header('Location: payments.php?deleted=1');
exit;
?>
