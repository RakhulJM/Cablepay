<?php
require 'db.php';
session_start();
if (!isset($_SESSION['customer_id'])) {
    header('Location: customer_login.php');
    exit;
}
if (isset($_POST['plan_id'])) {
    $cid = $_SESSION['customer_id'];
    $plan_id = intval($_POST['plan_id']);
    $pdo->prepare("UPDATE customers SET plan_id=? WHERE id=?")->execute([$plan_id, $cid]);
    header("Location: customer_dashboard.php?plan_changed=1");
    exit;
}
?>
