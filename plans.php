<?php
require 'auth.php';
require_login();
require 'db.php';

// Fetch all plans
$stmt = $pdo->query("SELECT * FROM plans ORDER BY id DESC");
$plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

$successMessage = '';
$errorMessage = '';
if (isset($_GET['deleted'])) {
    $successMessage = 'Plan deleted successfully.';
}
if (!empty($_GET['error'])) {
    $errorMessage = urldecode($_GET['error']);
}
?>
<?php include 'partials/google_translate.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CablePay+ | Plans</title>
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
    .btn-add { background: linear-gradient(90deg,#2563eb,#3b82f6); padding:0.6rem 1.2rem; border-radius:0.5rem; color:white; font-weight:600; transition:0.3s; }
    .btn-add:hover { background: linear-gradient(90deg,#3b82f6,#2563eb); transform: scale(1.03); }
    .action-btn { color: #3b82f6; }
    .action-btn:hover { color: #2563eb;}
    .delete-btn { color: #ef4444;}
    .delete-btn:hover { color: #f87171;}
    .alert { padding: 0.75rem 1rem; border-radius: 0.5rem; margin-bottom: 1rem; font-weight: 600; }
    .alert-success { background: rgba(34,197,94,0.15); color: #22c55e; border: 1px solid rgba(34,197,94,0.3); }
    .alert-error { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }
  </style>
</head>
<body>
  <div class="layout">
    <?php $activePage = 'plans'; include 'partials/sidebar.php'; ?>
    <!-- Main -->
    <div class="main">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">Cable Plans</h1>
        <a href="add_plan.php" class="btn-add flex items-center gap-2"><i data-lucide="plus"></i> Add Plan</a>
      </div>
      <?php if ($successMessage): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
      <?php endif; ?>
      <?php if ($errorMessage): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($errorMessage); ?></div>
      <?php endif; ?>
      <div class="overflow-x-auto">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Plan Name</th>
              <th>Price</th>
              <th>Channels</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($plans as $p): ?>
            <tr>
              <td><?php echo $p['id']; ?></td>
              <td><?php echo htmlspecialchars($p['name']); ?></td>
              <td>₹<?php echo number_format($p['price'],2); ?></td>
              <td><?php echo htmlspecialchars($p['channels']); ?></td>
              <td>
                <a href="edit_plan.php?id=<?php echo $p['id']; ?>" class="action-btn mr-3"><i data-lucide="edit"></i></a>
                <a href="delete_plan.php?id=<?php echo $p['id']; ?>" class="delete-btn"><i data-lucide="trash-2"></i></a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <script>lucide.createIcons();</script>
</body>
</html>
