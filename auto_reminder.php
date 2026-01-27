<?php
require 'db.php';
require 'notification_helper.php';

// Optional: for debugging
error_reporting(E_ALL); ini_set('display_errors', 1);

// Configuration: How many days before due to remind
$reminder_days_before_due = 3;

// Find pending payments due within X days and not reminded today
$query = "
  SELECT p.id AS payment_id, c.id AS customer_id, c.name AS customer_name, c.phone, c.email, p.amount,
         pl.name AS plan_name, p.due_date
  FROM payments p
  JOIN customers c ON p.customer_id = c.id
  JOIN plans pl ON p.plan_id = pl.id
  WHERE p.status = 'pending'
    AND DATEDIFF(p.due_date, CURDATE()) BETWEEN 0 AND :days
    AND (p.last_reminder_sent IS NULL OR DATE(p.last_reminder_sent) < CURDATE())
";
$stmt = $pdo->prepare($query);
$stmt->execute(['days' => $reminder_days_before_due]);
$pending = $stmt->fetchAll();

$count_sent = 0;
$count_sms = 0;
$count_email = 0;
$count_fail = 0;

foreach ($pending as $row) {
    $msg = "Hello {$row['customer_name']}, this is a reminder from CablePay+.
Your '{$row['plan_name']}' plan payment of ₹{$row['amount']} is due on {$row['due_date']}.
Please pay promptly to avoid service interruption.";

    // Send WhatsApp
    $ok1 = notify_customer($pdo, $row['customer_id'], $msg, 'whatsapp');
    // Optional: expand for SMS and email
    $ok2 = notify_customer($pdo, $row['customer_id'], $msg, 'sms');
    $ok3 = notify_customer($pdo, $row['customer_id'], $msg, 'email');

    if ($ok1) $count_sent++;
    if ($ok2) $count_sms++;
    if ($ok3) $count_email++;
    if (!$ok1 && !$ok2 && !$ok3) $count_fail++;

    // Mark reminder as sent only if any notification succeeded
    if ($ok1 || $ok2 || $ok3) {
        $pdo->prepare("UPDATE payments SET last_reminder_sent=NOW() WHERE id=?")->execute([$row['payment_id']]);
    }
}

echo "✅ Auto reminder done — WhatsApp: $count_sent, SMS: $count_sms, Email: $count_email, Failed: $count_fail\n";
?>
