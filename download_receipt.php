<?php
require 'db.php';
$id = intval($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
  SELECT pay.*, c.name AS customer_name, c.email, c.phone, p.name AS plan_name
  FROM payments pay
  JOIN customers c ON pay.customer_id = c.id
  LEFT JOIN plans p ON pay.plan_id = p.id
  WHERE pay.id = ?
  LIMIT 1
");
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
  echo "<h2 style='color:#b91c1c;font-size:1.6em;padding:2em;'>No such payment/receipt found!</h2>";
  exit;
}

// Only allow receipt if paid
if ($payment['status'] !== 'paid') {
  echo "<div style='margin:2em auto;max-width:420px;text-align:center;background:#fff0f0;border-radius:1.2em;padding:2.2em;box-shadow:0 6px 24px #e11d4814;'>
  <h2 style='color:#b91c1c;margin-bottom:1.3em;'>This Payment is Not Yet Paid</h2>
  <div>Status: <b style='color:#b91c1c;text-transform:capitalize'>{$payment['status']}</b></div>
  <hr style='margin: 2em 0;'>
  <a href='javascript:history.back()' style='color:#2563eb;text-decoration:underline;'>Return</a>
  </div>";
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>CablePay+ Receipt</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <style>
    @media print {
      .print-btn {display:none;}
      body {background:#fff;}
      .card {box-shadow:none;border:2px solid #2563eb;}
    }
    body { background:#f1f5f9; color: #222; font-family: 'Poppins', sans-serif;}
    .card { background: #fff; border-radius: 1rem; margin: 2rem auto; max-width: 420px; box-shadow:0 6px 28px rgba(0,0,0,0.13); padding:2rem; }
    .title { color:#2563eb; font-size:1.4rem; font-weight:600;}
    .org { color:#3b82f6;font-weight:700;margin-bottom:0.9em;font-size:1.17em;}
    .label { color:#666;font-size:0.93rem;}
    .print-btn { background: #2563eb; color: #fff; padding:0.58rem 1.32rem; border-radius:0.5rem; margin-top:1.5rem; border:none; cursor:pointer;}
    hr {margin: 1.2rem 0;}
  </style>
</head>
<body>
  <div class="card" id="receipt">
    <div class="org">CablePay+ </div>
    <div class="title">Payment Receipt</div>
    <hr>
    <div class="label" style="margin-bottom:0.2em;">Customer:</div>
    <div style="font-weight:bold;font-size:1.08em"><?php echo htmlspecialchars($payment['customer_name']); ?></div>
    <div class="label">Plan:</div>
    <div style="margin-bottom:0.2em;"><?php echo htmlspecialchars($payment['plan_name']); ?></div>
    <div class="label">Amount:</div>
    <div style="font-weight:600;">₹<?php echo number_format($payment['amount'],2); ?></div>
    <div class="label">Paid On:</div>
    <div style="margin-bottom:0.2em;"><?php echo $payment['paid_at'] ? date("d M Y, h:i A",strtotime($payment['paid_at'])) : 'Unknown'; ?></div>
    <div class="label">Payment Status:</div>
    <div style="color:#15803d;font-weight:bold;">
      <?php echo ucfirst($payment['status']); ?>
    </div>
    <div class="label">Transaction ID:</div>
    <div><?php echo $payment['id']; ?></div>
    <div class="label">Email:</div>
    <div><?php echo htmlspecialchars($payment['email']); ?></div>
    <div class="label">Phone:</div>
    <div><?php echo htmlspecialchars($payment['phone']); ?></div>
    <button class="print-btn" onclick="window.print()">Print/Save PDF</button>
    <button onclick="history.back();" class="print-btn" style="background:#e2e8f0; color:#2563eb; margin-left:0.5em;">← Back</button>

  </div>
</body>
</html>
