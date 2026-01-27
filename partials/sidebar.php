<?php
if (!isset($activePage)) {
    $activePage = '';
}

$navItems = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => 'home', 'href' => 'dashboard.php'],
    'customers' => ['label' => 'Customers', 'icon' => 'users', 'href' => 'customers.php'],
    'plans' => ['label' => 'Plans', 'icon' => 'tv', 'href' => 'plans.php'],
    'payments' => ['label' => 'Payments', 'icon' => 'credit-card', 'href' => 'payments.php'],
    'notifications' => ['label' => 'Notifications', 'icon' => 'bell', 'href' => 'notifications.php'],
    'reports' => ['label' => 'Reports', 'icon' => 'bar-chart', 'href' => 'reports.php'],
];
?>
<div class="sidebar">
  <h2 class="text-2xl font-bold text-blue-400 mb-8">CablePay+</h2>
  <nav class="flex flex-col space-y-3">
    <?php foreach ($navItems as $key => $item): ?>
      <?php $isActive = ($activePage === $key); ?>
      <a href="<?php echo $item['href']; ?>" class="nav-link<?php echo $isActive ? ' active' : ''; ?>">
        <i data-lucide="<?php echo $item['icon']; ?>"></i>
        <span><?php echo $item['label']; ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="mt-10">
    <a href="logout.php" class="nav-link logout-link">
      <i data-lucide="log-out"></i>
      <span>Logout</span>
    </a>
  </div>
</div>
