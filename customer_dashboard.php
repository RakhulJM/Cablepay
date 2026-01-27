<?php
require 'db.php';
session_start();

if (!isset($_SESSION['customer_id'])) { header('Location: customer_login.php'); exit; }
$cid = $_SESSION['customer_id'];

// Fetch customer and plan info
$stmt = $pdo->prepare("SELECT c.id, c.name, c.email, c.phone, c.plan_id, p.name AS plan_name, p.price FROM customers c LEFT JOIN plans p ON c.plan_id = p.id WHERE c.id = ?");
$stmt->execute([$cid]);
$cust = $stmt->fetch(PDO::FETCH_ASSOC);

// Recent payments
$pmt = $pdo->prepare("SELECT id, amount, status, paid_at, created_at, due_date FROM payments WHERE customer_id = ? ORDER BY id DESC LIMIT 10");
$pmt->execute([$cid]);
$payments = $pmt->fetchAll(PDO::FETCH_ASSOC);

// Check for any unpaid/requested bills
$has_due = false;
foreach ($payments as $p) {
    if ($p['status']=='pending' || $p['status']=='requested') {
        $has_due = true;
        break;
    }
}

// Status: active if latest paid is within 30 days
$plan_status = 'inactive';
$pay_stmt = $pdo->prepare("SELECT paid_at FROM payments WHERE customer_id=? AND status='paid' ORDER BY paid_at DESC LIMIT 1");
$pay_stmt->execute([$cid]);
$pinfo = $pay_stmt->fetch();
if ($pinfo && isset($pinfo['paid_at'])) {
    $paid_at = strtotime($pinfo['paid_at']);
    if ($paid_at > 0 && (time() - $paid_at) < 30*24*60*60) $plan_status = 'active';
}

$plans = $pdo->query("SELECT id, name, price FROM plans ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);
$upi_id = "rnaveenrajedran1025@okicici";
$name = "CablePay+";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CablePay+ | My Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<script src="https://unpkg.com/lucide@latest"></script>
<style>
body{font-family:'Poppins',sans-serif;background-color:#0f172a;color:#f1f5f9;}
.card{background-color:#1e293b;border-radius:1rem;padding:1.5rem;box-shadow:0 4px 20px rgba(0,0,0,0.3);}
.btn{background:linear-gradient(90deg,#2563eb,#3b82f6);padding:0.75rem 1.5rem;border-radius:0.5rem;color:white;font-weight:600;transition:0.3s;display:inline-flex;align-items:center;justify-content:center;gap:0.5rem;}
.btn:hover{transform:scale(1.05);}
.btn-secondary{background:rgba(148,163,184,0.2);color:#cbd5f5;}
.btn-secondary:hover{background:rgba(148,163,184,0.35);}
.btn-small{padding:0.5rem 1rem;font-size:0.9rem;}
.btn-disabled{opacity:0.6;cursor:not-allowed;}
table{width:100%;border-collapse:collapse;margin-top:1rem;}
th,td{padding:0.75rem 1rem;border-bottom:1px solid #334155;text-align:left;}
th{text-transform:uppercase;color:#94a3b8;font-size:0.8rem;}
tr:hover{background-color:rgba(255,255,255,0.05);}
.badge{padding:0.25rem 0.75rem;border-radius:9999px;font-size:0.8rem;font-weight:600;}
.active{background-color:rgba(34,197,94,0.2);color:#22c55e;}
.inactive{background-color:rgba(239,68,68,0.2);color:#ef4444;}
.paid{background-color:rgba(34,197,94,0.2);color:#22c55e;}
.pending{background-color:rgba(250,204,21,0.2);color:#facc15;}
.requested{background-color:rgba(148,163,184,0.2);color:#2563eb;}
.failed{background-color:rgba(239,68,68,0.2);color:#ef4444;}
.plan-select{background-color:#1e293b;border:1px solid rgba(59,130,246,0.5);color:#f1f5f9;border-radius:0.5rem;padding:0.5rem 0.75rem;}
.modal-backdrop{position:fixed;left:0;top:0;width:100%;height:100%;background:rgba(15,23,42,0.85);display:none;align-items:center;justify-content:center;z-index:999;}
.modal-content{background:#1e293b;border-radius:1rem;padding:2rem;max-width:420px;width:95%;box-shadow:0 25px 60px rgba(15,23,42,0.6);text-align:center;}
.modal-close{position:absolute;right:1.2rem;top:1.2rem;color:#94a3b8;cursor:pointer;}
.modal-close:hover{color:#f87171;}
</style>
</head>
<body class="min-h-screen flex flex-col items-center p-6">
<div class="w-full max-w-4xl">
    <div class="flex justify-between items-center mb-8">
    <h1 class="text-3xl font-bold text-blue-400">CablePay+ Customer Dashboard</h1>
    <a href="customer_logout.php" class="text-red-400 hover:text-red-300 flex items-center gap-1"><i data-lucide="log-out"></i>Logout</a>
    </div>
    <div class="grid md:grid-cols-2 gap-6 mb-8">
    <div class="card">
        <h2 class="text-xl font-semibold mb-2">👋 Welcome, <?php echo htmlspecialchars($cust['name']); ?></h2>
        <p class="text-gray-400 text-sm mb-4"><?php echo htmlspecialchars($cust['email']); ?> | <?php echo htmlspecialchars($cust['phone']); ?></p>
        <p class="mb-2"><strong>Plan:</strong> <?php echo htmlspecialchars($cust['plan_name']); ?></p>
        <p class="mb-2"><strong>Status:</strong> <span class="badge <?php echo $plan_status; ?>"><?php echo ucfirst($plan_status); ?></span></p>
        <p class="mb-4"><strong>Monthly Price:</strong> ₹<?php echo number_format($cust['price'],2); ?></p>
        <?php if($has_due): ?>
          <button type="button" id="openPayModal" class="btn inline-flex items-center gap-2"><i data-lucide="smartphone"></i> Pay Now</button>
        <?php else: ?>
          <div class="text-green-400 mt-4 font-bold flex items-center gap-2"><i data-lucide="check-circle"></i> All dues are paid! Enjoy your service. 🎉</div>
        <?php endif; ?>
    </div>
    </div>
    <form action="change_plan.php" method="post" class="mt-4">
    <label class="block text-gray-400 mb-1">Change Plan:</label>
    <select name="plan_id" class="plan-select">
        <?php foreach ($plans as $plan): ?>
            <option value="<?php echo $plan['id']; ?>" <?php if ($plan['id'] == $cust['plan_id']) echo "selected"; ?>>
                <?php echo htmlspecialchars($plan['name']) . " (₹" . number_format($plan['price'],2) . ")"; ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn ml-2">Update</button>
    </form>
    <div class="card mt-6">
    <h2 class="text-xl font-semibold mb-4">Recent Payments</h2>
    <table>
        <thead>
        <tr>
            <th>Amount</th>
            <th>Status</th>
            <th>Date</th>
            <th>Receipt</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach($payments as $p): ?>
        <tr>
            <td>₹<?php echo number_format($p['amount'],2); ?></td>
            <td><span class="badge <?php echo $p['status']; ?>"><?php echo ucfirst($p['status']); ?></span></td>
            <td>
            <?php
                if($p['status']=="paid") {
                    echo date("d M Y",strtotime($p['paid_at']));
                } else {
                    echo date("d M Y",strtotime($p['due_date'] ?? $p['created_at']));
                }
            ?>
            </td>
            <td>
            <?php if($p['status']=='paid'): ?>
                <a href="download_receipt.php?id=<?php echo $p['id']; ?>" class="btn bg-green-700 py-1 px-3 text-xs rounded">Download Receipt</a>
            <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<!-- Payment UPI QR Modal (stylized, as before) -->
<div class="modal-backdrop" id="payModal">
    <div class="modal-content relative">
    <button class="modal-close" id="closePayModal" aria-label="Close"><i data-lucide="x"></i></button>
    <h2 class="text-2xl font-semibold mb-3 text-blue-300">Pay via UPI</h2>
    <img src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=<?php echo urlencode('upi://pay?pa='.$upi_id.'&pn='.urlencode($name).'&am='.$cust['price'].'&cu=INR'); ?>" alt="UPI QR Code" class="mx-auto w-48 h-48 rounded-lg mb-4 border border-gray-700 shadow-lg">
    <p>Pay <b>₹<?php echo $cust['price']; ?></b> to <span class="text-blue-400 font-semibold"><?php echo htmlspecialchars($upi_id); ?></span></p>
    <p>Name: <b><?php echo htmlspecialchars($name); ?></b></p>
    <button class="btn-secondary px-4 py-2 rounded" id="markPaidBtn">I have paid</button>
    </div>
</div>
<script>lucide.createIcons();</script>
<script>
const openModalBtn = document.getElementById('openPayModal');
const modal = document.getElementById('payModal');
const closeModalBtn = document.getElementById('closePayModal');
const markPaidBtn = document.getElementById('markPaidBtn');

// Only allow modal if dues exist
<?php if($has_due): ?>
openModalBtn?.addEventListener('click', () => {modal.style.display = 'flex';});
<?php endif; ?>

closeModalBtn?.addEventListener('click', () => {modal.style.display = 'none';});
modal?.addEventListener('click', (e) => {if (e.target === modal) {modal.style.display = 'none';}});

// Mark as paid (all dues, edge-case safe; requests handled by request_paid.php)
markPaidBtn?.addEventListener('click', () => {
    <?php if(!$has_due): ?>
        alert("No dues to pay. You are already up-to-date!");
        modal.style.display = 'none';
        return;
    <?php endif; ?>
    fetch('request_paid.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'mark_all_paid=1'
    })
    .then(res => res.json())
    .then(data => {
        if(data.ok){
            alert("Payment successful! All pending bills have been marked paid.");
            modal.style.display = 'none';
            location.reload();
        } else {
            alert("Error: " + (data.err ?? "Unknown"));
        }
    });
});
</script>
</body>
</html>
