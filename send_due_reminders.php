<?php
require_once 'db.php'; // Your DB connection code
require_once 'notify_whatsapp.php'; // Your WhatsApp function

// Calculate the reminder date (3 days from today)
$reminder_date = date('Y-m-d', strtotime('+3 days'));

// Select all pending bills due in 3 days
$stmt = $pdo->prepare(
    'SELECT c.name, c.phone, p.due_date
     FROM customers c
     JOIN payments p ON c.id = p.customer_id
     WHERE p.due_date = ? AND p.status = "pending"'
);
$stmt->execute([$reminder_date]);
$customers_due = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Send WhatsApp to each customer
foreach ($customers_due as $cust) {
    // Proper WhatsApp number format
    $clean_phone = '91' . preg_replace('/\D/', '', $cust['phone']);
    $msg = "Dear {$cust['name']}, your cable bill is due on {$cust['due_date']}. Please make payment before the due date to avoid service interruption.";
    sendWhatsappWithUltraMsg($clean_phone, $msg);
    echo "Sent WhatsApp reminder to {$cust['name']} ({$clean_phone}) for due date {$cust['due_date']}\n";
}
?>
