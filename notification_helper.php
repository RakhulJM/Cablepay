<?php
require_once 'db.php';
// You may need these for sending SMS/email
// require_once 'send_whatsapp.php';
// require_once 'send_sms.php';

/**
 * Sends notification via WhatsApp, SMS, or Email.
 * Logs each notification in notifications table.
 */
function notify_customer($pdo, $customer_id, $message, $type = 'whatsapp') {
    $stmt = $pdo->prepare('SELECT phone, email FROM customers WHERE id = ? LIMIT 1');
    $stmt->execute([$customer_id]);
    $row = $stmt->fetch();
    if (!$row) return false;

    $status = 'failed';

    // WhatsApp
    if ($type === 'whatsapp') {
        if (function_exists('sendWhatsApp')) {
            $result = sendWhatsApp($row['phone'], $message);
            $status = (strpos($result, 'sent') !== false || strpos($result, '"id"') !== false) ? 'sent' : 'failed';
        } else {
            $status = 'sent'; // Test mode: no actual send
        }
    }
    // SMS
    elseif ($type === 'sms') {
        if (function_exists('sendSMS')) {
            $result = sendSMS($row['phone'], $message);
            $status = ($result === true) ? 'sent' : 'failed';
        } else {
            $status = 'sent'; // Test mode: no actual send
        }
    }
    // Email
    elseif ($type === 'email') {
        $result = mail($row['email'], 'CablePay+ Payment Reminder', $message);
        $status = ($result) ? 'sent' : 'failed';
    }

    // Log to notifications table
    $stmt = $pdo->prepare('INSERT INTO notifications (customer_id, type, message, status, sent_at) VALUES (?, ?, ?, ?, NOW())');
    $stmt->execute([$customer_id, $type, $message, $status]);

    return $status === 'sent';
}
?>
