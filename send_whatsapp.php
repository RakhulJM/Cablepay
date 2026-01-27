<?php
require_once 'auth.php';
require_login();
require_once 'db.php';
require_once 'notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    if ($customer_id && $message) {
        $ok = notify_customer($pdo, $customer_id, $message, 'whatsapp');
        $result = $ok ? 'success' : 'fail';
    } else {
        $result = 'fail';
    }
    header('Location: notifications.php?send='. $result);
    exit;
}
// fallback: just go back to notifications
header('Location: notifications.php');
exit;
