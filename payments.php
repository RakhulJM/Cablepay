<?php
require 'auth.php';
require_login();
require 'db.php';

// ---- Twilio setup ----
require_once __DIR__ . '/vendor/autoload.php';
use Twilio\Rest\Client;

function sendNotification($to, $message) {
    $account_sid    = 'AC279a21c55d07ad68636f4e368f7c8d31'; // Your Twilio SID
    $auth_token     = 'd4f54e226b4b0827a7e944a524666c16';    // Your Twilio Auth Token
    $twilio_number  = '+15074787266';                        // Your Twilio phone number

    $client = new Client($account_sid, $auth_token);

    try {
        $client->messages->create(
            $to, // Always use '+91XXXXXXXXXX'
            ['from' => $twilio_number, 'body' => $message]
        );
        return true;
    } catch (Exception $e) {
        error_log("Twilio SMS error: ".$e->getMessage());
        return false;
    }
}

// ---- Mark payment as paid, and notify by SMS ----
if (isset($_GET['mark_paid'])) {
    $id = (int)$_GET['mark_paid'];
    $pdo->prepare("UPDATE payments SET status='paid', paid_at=NOW() WHERE id=?")->execute([$id]);
    $pdo->prepare("UPDATE customers SET status='active' WHERE id=(SELECT customer_id FROM payments WHERE id=?)")->execute([$id]);

    $info = $pdo->prepare("
        SELECT c.phone, c.name, p.amount
        FROM payments p
        LEFT JOIN customers c ON p.customer_id=c.id
        WHERE p.id=?
    ");
    $info->execute([$id]);
    $cust = $info->fetch(PDO::FETCH_ASSOC);

    if ($cust && $cust['phone']) {
        $sms = "Dear {$cust['name']}, your CablePay+ payment of ₹{$cust['amount']} is received. Thank you!";
        sendNotification("+91".$cust['phone'], $sms);
    }

    header('Location: payments.php');
    exit;
}

// ---- Always insert a test pending payment if no pending rows ----
$stmt_pending = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='pending'");
if ($stmt_pending->fetchColumn() == 0) {
    // Test row added if none exist
    $pdo->exec("INSERT INTO payments (customer_id, plan_id, amount, status, due_date, created_at) VALUES (1, 1, 100, 'pending', CURDATE(), NOW())");
}

// ---- Load payments for table ----
$stmt = $pdo->query("
    SELECT pay.*, c.name AS customer_name, p.name AS plan_name
    FROM payments pay
    LEFT JOIN customers c ON pay.customer_id = c.id
    LEFT JOIN plans p ON pay.plan_id = p.id
    ORDER BY pay.id DESC
");
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'partials/google_translate.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CablePay+ | Payments</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    body { font-family: 'Poppins', sans-serif; background-color: #0f172a; color: #f1f5f9; }
    .layout { display: flex; }
    .sidebar { width: 240px; background-color: #1e293b; min-height: 100vh; position: fixed; top: 0; left: 0; padding: 1.5rem; box-shadow: 4px 0 20px rgba(0,0,0,0.3); }
    .main { margin-left: 260px; padding: 2rem; width: 100%; }
    .nav-link { display: flex; align-items: center; gap: 0.5rem; color: #cbd5e1; padding: 0.75rem 1rem; border-radius: 0.5rem; transition: all 0.2s ease; }
    .nav-link:hover { background-color: #334155; color: #3b82f6; }
    .nav-link.active { background-color: rgba(59,130,246,0.15); color: #3b82f6; font-weight: 600; }
    .logout-link { color: #f87171; }
    .logout-link:hover { color: #fecaca; }
    table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
    th, td { padding: 0.75rem 1rem; border-bottom: 1px solid #334155; text-align: left;}
    th { text-transform: uppercase; color: #94a3b8; font-size: 0.8rem;}
    tr:hover { background-color: rgba(255,255,255,0.05);}
    .badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 600;}
    .paid { background-color: rgba(34,197,94,0.2); color: #22c55e;}
    .pending { background-color: rgba(250,204,21,0.2); color: #facc15;}
    .failed { background-color: rgba(239,68,68,0.2); color: #ef4444;}
    .btn-action { color:#3b82f6; transition:0.3s;}
    .btn-action:hover { color:#60a5fa; transform: scale(1.1);}
    .btn-delete { color:#ef4444;}
    .btn-delete:hover { color:#f87171; transform: scale(1.1);}
    .receipt-btn { background-color:#059669; color:white; font-size:0.9em; font-weight:600; padding:0.4em 1em; border-radius:0.4em;}
  </style>
</head>
<body>
  <div class="layout">
    <?php $activePage = 'payments'; include 'partials/sidebar.php'; ?>
    <div class="main">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-3xl font-bold">Payments</h1>
    </div>
    <div class="overflow-x-auto">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Plan</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Paid At</th>
            <th>Actions</th>
            <th>Receipt</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($payments as $p): ?>
          <tr>
            <td><?php echo $p['id']; ?></td>
            <td><?php echo htmlspecialchars($p['customer_name']); ?></td>
            <td><?php echo htmlspecialchars($p['plan_name']); ?></td>
            <td>₹<?php echo number_format($p['amount'],2); ?></td>
            <td><span class="badge <?php echo $p['status']; ?>"><?php echo ucfirst($p['status']); ?></span></td>
            <td><?php echo $p['paid_at'] ? date("d M Y", strtotime($p['paid_at'])) : '—'; ?></td>
            <td>
              <a href="delete_payment.php?id=<?php echo $p['id']; ?>"
                 class="btn-delete"
                 onclick="return confirm('Delete this payment?');">
                <i data-lucide="trash-2"></i>
              </a>
            </td>
            <td>
              <?php if ($p['status']=='paid'): ?>
                <a href="download_receipt.php?id=<?php echo $p['id']; ?>" class="receipt-btn">Download Receipt</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  </div>
  <script> lucide.createIcons(); </script>
</body>
</html>
