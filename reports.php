<?php
require 'auth.php';
require_login();
require 'db.php';

// Fetch payment stats (total revenue, paid count, pending count)
$total_revenue = $pdo->query("SELECT IFNULL(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn();
$total_paid = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='paid'")->fetchColumn();
$total_pending = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetchColumn();

// Get active/inactive customers
$active = $pdo->query("
  SELECT COUNT(*) FROM customers c
  WHERE EXISTS (
    SELECT 1 FROM payments p
    WHERE p.customer_id = c.id AND p.status='paid' AND p.paid_at IS NOT NULL AND p.paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
  )
")->fetchColumn();
$total_customers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$inactive = $total_customers - $active;;

// Fetch last 7 days payments
$data = $pdo->query("
  SELECT DATE(created_at) AS date, SUM(amount) AS total
  FROM payments
  WHERE status='paid'
  GROUP BY DATE(created_at)
  ORDER BY DATE(created_at) DESC
  LIMIT 7
")->fetchAll(PDO::FETCH_ASSOC);

// Prepare chart data
$dates = [];
$totals = [];
foreach (array_reverse($data) as $row) {
  $dates[] = $row['date'];
  $totals[] = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CablePay+ | Reports</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    body { font-family:'Poppins',sans-serif; background-color:#0f172a; color:#f1f5f9; }
    .sidebar { width:240px; background-color:#1e293b; min-height:100vh; position:fixed; top:0; left:0; padding:1.5rem; }
    .sidebar a { display:flex; align-items:center; gap:0.5rem; color:#cbd5e1; padding:0.75rem 1rem; border-radius:0.5rem; transition:all 0.2s; }
    .sidebar a:hover { background-color:#334155; color:#3b82f6; }
    .main { margin-left:260px; padding:2rem; }
    .card { background-color:#1e293b; border-radius:1rem; padding:1.5rem; text-align:center; box-shadow:0 4px 20px rgba(0,0,0,0.3); }
    .stat-badge { display:inline-block; margin-top:0.5rem; font-size:0.9rem; font-weight:600; padding:0.3rem 0.9rem; border-radius:999px; }
    .active { background-color:rgba(34,197,94,0.2); color:#22c55e;}
    .inactive { background-color:rgba(239,68,68,0.15); color:#ef4444;}
  </style>
</head>
<body>
  <!-- Sidebar -->
  <div class="sidebar">
    <h2 class="text-2xl font-bold text-blue-400 mb-8">CablePay+</h2>
    <nav class="flex flex-col space-y-3">
      <a href="dashboard.php"><i data-lucide="home"></i> Dashboard</a>
      <a href="customers.php"><i data-lucide="users"></i> Customers</a>
      <a href="plans.php"><i data-lucide="tv"></i> Plans</a>
      <a href="payments.php"><i data-lucide="credit-card"></i> Payments</a>
      <a href="notifications.php"><i data-lucide="bell"></i> Notifications</a>
      <a href="reports.php" class="text-blue-400"><i data-lucide="bar-chart"></i> Reports</a>
    </nav>
    <div class="mt-10">
      <a href="logout.php" class="flex items-center gap-2 text-red-400 hover:text-red-300"><i data-lucide="log-out"></i> Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main">
    <h1 class="text-3xl font-bold mb-6">Reports & Analytics</h1>
    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
      <div class="card">
        <i data-lucide="users" class="mx-auto text-blue-400 w-8 h-8 mb-2"></i>
        <h3 class="text-gray-400 text-sm">Customers</h3>
        <p class="text-3xl font-bold text-blue-400"><?php echo $total_customers; ?></p>
        <span class="stat-badge active">Active: <?php echo $active; ?></span>
        <span class="stat-badge inactive">Inactive: <?php echo $inactive; ?></span>
      </div>
      <div class="card">
        <i data-lucide="check-circle" class="mx-auto text-green-400 w-8 h-8 mb-2"></i>
        <h3 class="text-gray-400 text-sm">Total Paid Bills</h3>
        <p class="text-3xl font-bold text-green-400"><?php echo $total_paid; ?></p>
      </div>
      <div class="card">
        <i data-lucide="alert-circle" class="mx-auto text-yellow-400 w-8 h-8 mb-2"></i>
        <h3 class="text-gray-400 text-sm">Pending Bills</h3>
        <p class="text-3xl font-bold text-yellow-400"><?php echo $total_pending; ?></p>
      </div>
      <div class="card">
        <i data-lucide="wallet" class="mx-auto text-blue-400 w-8 h-8 mb-2"></i>
        <h3 class="text-gray-400 text-sm">Total Revenue</h3>
        <p class="text-3xl font-bold text-blue-400">₹<?php echo number_format($total_revenue,2); ?></p>
      </div>
    </div>
    <!-- Chart -->
    <div class="card p-6">
      <h2 class="text-xl font-semibold mb-4 text-left">📈 Payments Over Last 7 Days</h2>
      <canvas id="revenueChart" height="100"></canvas>
    </div>
  </div>
  <script>
    lucide.createIcons();
    const ctx = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?php echo json_encode($dates); ?>,
        datasets: [{
          label: 'Total Amount (₹)',
          data: <?php echo json_encode($totals); ?>,
          backgroundColor: '#3b82f6',
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        scales: {
          x: { ticks: { color: '#94a3b8' }, grid: { color: '#1e293b' } },
          y: { ticks: { color: '#94a3b8' }, grid: { color: '#1e293b' } }
        },
        plugins: {
          legend: { labels: { color: '#f1f5f9' } }
        }
      }
    });
  </script>
  <script type="text/javascript">
function googleTranslateElementInit() {
  new google.translate.TranslateElement(
    {
      pageLanguage: 'en',
      includedLanguages: 'en,ta',
      layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
      autoDisplay: false
    },
    'google_translate_element_nav'
  );
}
</script>
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

</body>
</html>
