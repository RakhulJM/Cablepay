<?php
require 'auth.php';
require_login();
require 'db.php';

// Fetch all customers with plan info
$stmt = $pdo->query("SELECT c.*, p.name AS plan_name FROM customers c LEFT JOIN plans p ON c.plan_id = p.id ORDER BY c.id DESC");
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AJAX: Modal details endpoint (returns JSON)
if (isset($_GET['modal_customer_id'])) {
    $cid = intval($_GET['modal_customer_id']);
    $stmt = $pdo->prepare("SELECT c.*, p.name AS plan_name, p.price AS plan_price FROM customers c LEFT JOIN plans p ON c.plan_id=p.id WHERE c.id=?");
    $stmt->execute([$cid]);
    $cust = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($cust && !empty($cust['created_at'])) {
        $cust['registered_label'] = date('d M Y, h:i A', strtotime($cust['created_at']));
    } else {
        $cust['registered_label'] = null;
    }
    $status = 'Inactive';
    $pay_stmt = $pdo->prepare("SELECT paid_at FROM payments WHERE customer_id=? AND status='paid' ORDER BY paid_at DESC LIMIT 1");
    $pay_stmt->execute([$cid]);
    $pinfo = $pay_stmt->fetch();
    if ($pinfo && isset($pinfo['paid_at'])) {
        $paid_at = strtotime($pinfo['paid_at']);
        if ($paid_at > 0 && (time() - $paid_at) < 30*24*60*60) {
            $status = 'Active';
        }
    }

    // Last 5 payments (no txn_id fetched)
    $payments = $pdo->prepare("SELECT amount, status, due_date, paid_at FROM payments WHERE customer_id=? ORDER BY id DESC LIMIT 5");
    $payments->execute([$cid]);
    $payments = $payments->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['cust'=>$cust, 'payments'=>$payments, 'status'=>$status]);
    exit;
}
?>
<?php include 'partials/google_translate.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CablePay+ | Customers</title>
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
    th, td { padding: 0.75rem 1rem; border-bottom: 1px solid #334155; text-align: left; }
    th { text-transform: uppercase; color: #94a3b8; font-size: 0.8rem; }
    tr:hover { background-color: rgba(255,255,255,0.05); }
    .badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem; }
    .badge-active { background-color: rgba(34,197,94,0.2); color: #22c55e; }
    .badge-inactive { background-color: rgba(239,68,68,0.2); color: #ef4444; }
    .btn-add { background: linear-gradient(90deg,#2563eb,#3b82f6); padding:0.6rem 1.2rem; border-radius:0.5rem; color:white; font-weight:600; transition:0.3s; }
    .btn-add:hover { background: linear-gradient(90deg,#3b82f6,#2563eb); transform: scale(1.03); }
    .btn-delete { color:#ef4444; margin-left:6px; }
    .btn-delete:hover { color:#f87171; }
    .modal-bg { position:fixed; left:0; top:0; width:100vw; height:100vh; background:rgba(20,20,24,0.82); z-index:99; display:none; align-items:center; justify-content:center;}
    .customer-modal { background:#222; border-radius:0.8em; padding:2em 2.2em; box-shadow:0 8px 32px #111a; max-width:460px; width:96vw; }
    .customer-modal h2 { font-size:1.3em; margin:0 0 1em 0;}
    .close-modal { float:right; color:#aaa; font-size:1.5em; cursor:pointer; font-weight:700;}
    .close-modal:hover { color:#ef4444; }
    @media (max-width:600px) {.main {padding:0.5em; margin-left:0;} .sidebar{display:none;} }
  </style>
</head>
<body>
  <div class="layout">
    <?php $activePage = 'customers'; include 'partials/sidebar.php'; ?>
    <div class="main">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">Customers</h1>
        <a href="add_customer.php" class="btn-add flex items-center gap-2"><i data-lucide="plus"></i> Add Customer</a>
      </div>
      <div class="overflow-x-auto">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Phone</th>
              <th>Email</th>
              <th>Plan</th>
              <th>Actions</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach($customers as $c): ?>
            <?php
            // Quick status for table badge
            $plan_status = 'inactive';
            $pay_stmt = $pdo->prepare("SELECT paid_at FROM payments WHERE customer_id=? AND status='paid' ORDER BY paid_at DESC LIMIT 1");
            $pay_stmt->execute([$c['id']]);
            $pinfo = $pay_stmt->fetch();
            if ($pinfo && isset($pinfo['paid_at'])) {
                $paid_at = strtotime($pinfo['paid_at']);
                if ($paid_at > 0 && (time() - $paid_at) < 30*24*60*60) {
                    $plan_status = 'active';
                }
            }
            ?>
            <tr class="customer-row" data-id="<?php echo $c['id']; ?>">
              <td><?php echo $c['id']; ?></td>
              <td><?php echo htmlspecialchars($c['name']); ?></td>
              <td><?php echo htmlspecialchars($c['phone']); ?></td>
              <td><?php echo htmlspecialchars($c['email']); ?></td>
              <td><?php echo htmlspecialchars($c['plan_name'] ?? '—'); ?></td>
              <td>
                <a href="delete_customer.php?id=<?php echo $c['id']; ?>"
                   class="btn-delete"
                   onclick="event.stopPropagation();return confirm('Delete this customer and all their bills?');">
                   <i data-lucide="trash-2"></i>
                </a>
              </td>
              <td>
                <span class="badge <?php echo $plan_status === 'active' ? 'badge-active' : 'badge-inactive'; ?>">
                  <?php echo $plan_status === 'active' ? 'Active' : 'Inactive'; ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal for Customer View (with TXN column removed) -->
  <div class="modal-bg" id="customerModal">
    <div class="customer-modal">
      <span class="close-modal" id="closeModal">&times;</span>
      <h2 id="modalName"></h2>
      <div id="modalDetails"></div>
      <h3 class="mt-4 mb-2 font-bold">Recent Payments</h3>
      <table class="w-full text-xs mb-2" id="modalPayments">
        <thead>
          <tr>
            <th>Amount</th><th>Status</th><th>Due Date</th><th>Paid On</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

  <script>
    lucide.createIcons();

    document.querySelectorAll('.customer-row').forEach(row => {
      row.addEventListener('click', function(e) {
        if (e.target.closest('.btn-delete')) return; // Clicked trash, ignore
        let cid = this.dataset.id;
        fetch("?modal_customer_id=" + cid)
        .then(res => res.json())
        .then(json => {
          document.getElementById("modalName").innerText = json.cust.name;
          document.getElementById("modalDetails").innerHTML =
            "<div><b>Email:</b> " + (json.cust.email || '-') + "</div>" +
            "<div><b>Phone:</b> " + (json.cust.phone || '-') + "</div>" +
            "<div><b>Plan:</b> " + (json.cust.plan_name || '-') + (json.cust.plan_price? ' / ₹'+parseFloat(json.cust.plan_price).toFixed(2) : '') + "</div>" +
            "<div><b>Status:</b> <span class='badge "+(json.status === 'Active' ? 'badge-active' : 'badge-inactive')+"'>"+json.status+"</span></div>" +
            "<div><b>Registered:</b> " + (json.cust.registered_label || '-') + "</div>" +
            (json.cust.address ? "<div><b>Address:</b> "+json.cust.address+"</div>":'');
          let pbody = "";
          if (json.payments.length === 0) {
            pbody = "<tr><td colspan='4' class='text-gray-400 text-center'>No payments yet.</td></tr>";
          } else {
            for(const p of json.payments) {
              pbody += "<tr>" +
                "<td>₹"+parseFloat(p.amount).toFixed(2)+"</td>"+
                "<td>"+(p.status? p.status.charAt(0).toUpperCase()+p.status.slice(1):'')+"</td>"+
                "<td>"+(p.due_date ? new Date(p.due_date).toLocaleDateString(): '-')+"</td>"+
                "<td>"+(p.paid_at? new Date(p.paid_at).toLocaleDateString() : '-')+"</td>"+
              "</tr>";
            }
          }
          document.querySelector("#modalPayments tbody").innerHTML = pbody;

          document.getElementById("customerModal").style.display = "flex";
        });
      });
    });

    document.getElementById("closeModal").onclick = function() {document.getElementById("customerModal").style.display = "none"; };
    window.onclick = function(event) {
      if(event.target==document.getElementById("customerModal")) {document.getElementById("customerModal").style.display = "none";}
    };
  </script>
</body>
</html>
