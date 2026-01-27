<?php
require 'db.php';
session_start();
// In production: check operator/admin auth here

// Fetch all customers
$stmt = $pdo->query("SELECT id, name, email, phone FROM customers ORDER BY name");
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>All Customers - CablePay+</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-white p-4">
<div class="max-w-5xl mx-auto">
  <h1 class="text-2xl font-bold mb-6">All Customers</h1>
  <div class="overflow-x-auto">
    <table class="w-full text-sm divide-y divide-gray-700">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($customers as $c): ?>
          <tr>
            <td class="px-3 py-2"><?php echo htmlspecialchars($c['name']); ?></td>
            <td class="px-3 py-2"><?php echo htmlspecialchars($c['email']); ?></td>
            <td class="px-3 py-2"><?php echo htmlspecialchars($c['phone']); ?></td>
            <td class="px-3 py-2">
              <a href="view_customer.php?id=<?php echo $c['id']; ?>" class="text-blue-400 underline">View</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (empty($customers)): ?>
      <div class="text-gray-400 mt-4">No customers found.</div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
