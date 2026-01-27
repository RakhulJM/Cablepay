<?php
require 'db.php';
if(!isset($_POST['payment_id'])) exit;
$pid = intval($_POST['payment_id']);
$stmt = $pdo->prepare("UPDATE payments SET status='paid', paid_at=NOW() WHERE id=? AND status='requested'");
$stmt->execute([$pid]);
header("Location: admin_dashboard.php");
exit;
?>
