<?php
require 'auth.php';
require_login();
require 'db.php';

// Fetch dashboard stats
$total_customers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$total_plans = $pdo->query("SELECT COUNT(*) FROM plans")->fetchColumn();
$total_paid = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='paid'")->fetchColumn();
$total_pending = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetchColumn();

// Active customers = last paid bill within 30 days; others count as inactive
$active = $pdo->query("
    SELECT COUNT(*)
    FROM customers c
    LEFT JOIN (
        SELECT customer_id, MAX(paid_at) AS last_paid_at
        FROM payments
        WHERE status='paid' AND paid_at IS NOT NULL
        GROUP BY customer_id
    ) lp ON lp.customer_id = c.id
    WHERE lp.last_paid_at IS NOT NULL AND lp.last_paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
")->fetchColumn();

$inactive = $total_customers - $active;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CablePay+ | Dashboard</title>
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
    .card { background-color: #1e293b; border-radius: 1rem; padding: 1.5rem; text-align: center; transition: 0.3s; box-shadow: 0 4px 20px rgba(0,0,0,0.3);}
    .card:hover { transform: translateY(-5px);}
    .stat-badge { display: inline-block; margin-top: 0.5rem; font-size: 0.9rem; font-weight: 600; padding: 0.3rem 0.9rem; border-radius: 999px; }
    .badge-active { background-color: rgba(34,197,94,0.2); color: #22c55e; }
    .badge-inactive { background-color: rgba(239,68,68,0.15); color: #ef4444; }
  </style>
</head>
<body>
  <div class="layout">
    <?php $activePage = 'dashboard'; include 'partials/sidebar.php'; ?>
    <!-- Main Content -->
    <div class="main">
      <h1 class="text-3xl font-bold mb-6">Dashboard Overview</h1>
      <p class="text-gray-400 mb-10">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?> 👋</p>

      <!-- Stat Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        <div class="card">
          <i data-lucide="users" class="mx-auto text-blue-400 w-8 h-8 mb-2"></i>
          <h3 class="text-gray-400 text-sm">Total Customers</h3>
          <p class="text-3xl font-bold text-blue-400"><?php echo $total_customers; ?></p>
          <span class="stat-badge badge-active">Active: <?php echo $active; ?></span>
          <span class="stat-badge badge-inactive">Inactive: <?php echo $inactive; ?></span>
        </div>
        <div class="card">
          <i data-lucide="tv" class="mx-auto text-yellow-400 w-8 h-8 mb-2"></i>
          <h3 class="text-gray-400 text-sm">Cable Plans</h3>
          <p class="text-3xl font-bold text-yellow-400"><?php echo $total_plans; ?></p>
        </div>
        <div class="card">
          <i data-lucide="check-circle" class="mx-auto text-green-400 w-8 h-8 mb-2"></i>
          <h3 class="text-gray-400 text-sm">Paid Bills</h3>
          <p class="text-3xl font-bold text-green-400"><?php echo $total_paid; ?></p>
        </div>
        <div class="card">
          <i data-lucide="alert-circle" class="mx-auto text-red-400 w-8 h-8 mb-2"></i>
          <h3 class="text-gray-400 text-sm">Pending Bills</h3>
          <p class="text-3xl font-bold text-red-400"><?php echo $total_pending; ?></p>
        </div>
      </div>
    </div>
  </div>
  <script>lucide.createIcons();</script>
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
