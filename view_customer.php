<?php
require 'auth.php';
require_login();
require 'db.php';

if (!isset($_GET['id'])) {
    echo "No customer selected.";
    exit;
}
$cid = intval($_GET['id']);

// Fetch customer info + plan details
$stmt = $pdo->prepare("SELECT c.*, p.name AS plan_name, p.price AS plan_price FROM customers c LEFT JOIN plans p ON c.plan_id=p.id WHERE c.id=?");
$stmt->execute([$cid]);
$cust = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$cust) { echo "Customer not found."; exit; }

$registeredDisplay = 'Not available';
if (!empty($cust['created_at'])) {
    $registeredTs = strtotime($cust['created_at']);
    if ($registeredTs) {
        $registeredDisplay = date('d M Y, h:i A', $registeredTs);
    }
}

// Payment history
$payments = $pdo->prepare("SELECT * FROM payments WHERE customer_id=? ORDER BY id DESC");
$payments->execute([$cid]);
$payments = $payments->fetchAll(PDO::FETCH_ASSOC);

// Log/activity history
$logs = $pdo->prepare("SELECT * FROM logs WHERE customer_id=? ORDER BY created_at DESC");
$logs->execute([$cid]);
$logs = $logs->fetchAll(PDO::FETCH_ASSOC);

// Active status: based on most recent paid_at within a month
$plan_status = 'Inactive';
$pay_stmt = $pdo->prepare("SELECT paid_at FROM payments WHERE customer_id=? AND status='paid' ORDER BY paid_at DESC LIMIT 1");
$pay_stmt->execute([$cid]);
$pinfo = $pay_stmt->fetch();
if ($pinfo && isset($pinfo['paid_at'])) {
    $paid_at = strtotime($pinfo['paid_at']);
    if ($paid_at > 0 && (time() - $paid_at) < 30*24*60*60) {
        $plan_status = 'Active';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Customer Details - CablePay+</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <style>
    .badge { padding:0.3em 1em; border-radius:999px; font-weight:600;}
    .active { background:rgba(34,197,94,0.18); color:#22c55e;}
    .inactive { background:rgba(239,68,68,0.15); color:#ef4444;}
  </style>
</head>
<body class="bg-gray-900 text-white p-4">
<div class="max-w-3xl mx-auto">
  <h1 class="text-2xl font-bold mb-6">Customer: <?php echo htmlspecialchars($cust['name']); ?></h1>

  <div class="bg-gray-800 p-5 rounded mb-6 flex flex-col gap-2">
      <div><strong>Email:</strong> <?php echo htmlspecialchars($cust['email']); ?></div>
      <div><strong>Phone:</strong> <?php echo htmlspecialchars($cust['phone']); ?></div>
      <div>
        <strong>Plan:</strong> <?php echo htmlspecialchars($cust['plan_name'] ?? '—'); ?>
        <?php if($cust['plan_price']): ?>
          <span class="text-gray-400">/ ₹<?php echo number_format($cust['plan_price'],2); ?></span>
        <?php endif; ?>
      </div>
      <div>
        <strong>Current Status:</strong>
        <span class="badge <?php echo strtolower($plan_status); ?>"><?php echo $plan_status; ?></span>
      </div>
      <div><strong>Registered:</strong> <?php echo htmlspecialchars($registeredDisplay); ?></div>
      <?php if(!empty($cust['address'])): ?>
        <div><strong>Address:</strong> <?php echo htmlspecialchars($cust['address']); ?></div>
      <?php endif; ?>
  </div>

  <div class="mb-8">
    <h2 class="text-xl font-bold mb-2">Payment History</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm divide-y divide-gray-700">
        <thead>
          <tr>
            <th>Amount</th><th>Status</th><th>Txn ID</th><th>Due Date</th><th>Paid On</th><th>Receipt</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($payments as $p): ?>
          <tr>
            <td class="px-3 py-2">₹<?php echo number_format($p['amount'],2); ?></td>
            <td class="px-3 py-2">
              <span class="badge <?php echo $p['status']=='paid'?'active':'inactive'; ?>">
                <?php echo ucfirst($p['status']); ?>
              </span>
            </td>
            <td class="px-3 py-2"><?php echo htmlspecialchars($p['txn_id']??''); ?></td>
            <td class="px-3 py-2"><?php echo date("d M Y", strtotime($p['due_date'])); ?></td>
            <td class="px-3 py-2"><?php echo $p['paid_at'] ? date("d M Y", strtotime($p['paid_at'])) : '—'; ?></td>
            <td class="px-3 py-2">
              <?php if($p['status']=='paid'): ?>
                <a href="download_receipt.php?id=<?php echo $p['id']; ?>" class="text-blue-400 underline">Receipt</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php if(empty($payments)): ?>
        <div class="text-gray-400 mt-2">No payments yet.</div>
      <?php endif; ?>
    </div>
  </div>

  <?php if(!empty($logs)): ?>
  <div class="mb-8">
    <h2 class="text-xl font-bold mb-2">Activity/Log History</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm divide-y divide-gray-700">
        <thead>
          <tr>
            <th>Time</th><th>Type</th><th>Details</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($logs as $log): ?>
          <tr>
            <td class="px-3 py-2"><?php echo date("d M Y H:i", strtotime($log['created_at'])); ?></td>
            <td class="px-3 py-2"><?php echo htmlspecialchars($log['type']); ?></td>
            <td class="px-3 py-2"><?php echo htmlspecialchars($log['message']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <a href="customers.php" class="mt-4 inline-block text-blue-300 underline">← Back to Customers</a>
</div>
</body>
</html>
