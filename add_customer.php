<?php
require 'auth.php';
require_login();
require 'db.php';
require 'notify_whatsapp.php'; // <-- Include your UltraMSG WhatsApp function

// Ensure created_at column exists for customers (added automatically if missing)
function ensureCustomerCreatedAtColumn(PDO $pdo) {
  static $checked = false;
  if ($checked) {
    return;
  }
  $checked = true;
  try {
    $stmt = $pdo->query("SHOW COLUMNS FROM customers LIKE 'created_at'");
    $hasColumn = $stmt && $stmt->fetch();
    if (!$hasColumn) {
      $pdo->exec("ALTER TABLE customers ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP");
    }
  } catch (PDOException $e) {
    throw new RuntimeException("Failed to ensure customers.created_at column exists. Please add it manually. Original error: " . $e->getMessage());
  }
}

ensureCustomerCreatedAtColumn($pdo);

// Load available plans
$plans = $pdo->query("SELECT id, name FROM plans ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);
  $email = trim($_POST['email']);
  $phone = trim($_POST['phone']);
  $address = trim($_POST['address']);
  $plan_id = intval($_POST['plan_id'] ?? 0);
  $password = $_POST['password'] ?: substr(uniqid(),-6); // auto-gen password if empty

  // Security: hash password
  $hash = password_hash($password, PASSWORD_DEFAULT);

  if ($name && $email && $phone && $plan_id) {
    try {
      $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, address, plan_id, status, password, created_at) VALUES (?, ?, ?, ?, ?, 'inactive', ?, NOW())");
      $stmt->execute([$name, $email, $phone, $address, $plan_id, $hash]);
      $customer_id = $pdo->lastInsertId();

      $stmt2 = $pdo->prepare("SELECT price FROM plans WHERE id=?");
      $stmt2->execute([$plan_id]);
      $plan = $stmt2->fetch(PDO::FETCH_ASSOC);
      $amount = $plan ? $plan['price'] : 100;

      $due_date = date('Y-m-d');
      $stmt3 = $pdo->prepare("INSERT INTO payments (customer_id, plan_id, amount, status, due_date, created_at) VALUES (?, ?, ?, 'pending', ?, NOW())");
      $stmt3->execute([$customer_id, $plan_id, $amount, $due_date]);

      // --- Send WhatsApp Welcome Message ---
      $clean_phone = '91' . preg_replace('/\D/', '', $phone); // Add country code, digits only
      $welcomeMsg = "Welcome $name! You have been added as a customer to CablePay+. Your default password is: $password";
      if(strlen($clean_phone) > 10) {
        sendWhatsappWithUltraMsg($clean_phone, $welcomeMsg);
      }

      $success = "Customer added! Password: <b>$password</b>";
    } catch (PDOException $e) {
      $error = "Error: " . ($e->getCode() == 23000 ? "Duplicate email/phone" : $e->getMessage());
    }
  } else {
    $error = "All fields except address are required.";
  }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Customer</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-white flex items-center justify-center min-h-screen">
  <form method="post" class="bg-gray-800 rounded-lg p-8 w-full max-w-lg shadow">
    <h2 class="text-2xl font-bold mb-6 text-blue-400">Add New Customer</h2>
    <?php if($success): ?><div class="bg-green-600 text-white mb-3 p-2 rounded"><?php echo $success;?></div><?php endif;?>
    <?php if($error): ?><div class="bg-red-500 text-white mb-3 p-2 rounded"><?php echo $error;?></div><?php endif;?>

    <label class="block mb-3">Full Name
      <input type="text" name="name" class="w-full mt-2 p-2 rounded bg-gray-700" required>
    </label>
    <label class="block mb-3">Email
      <input type="email" name="email" class="w-full mt-2 p-2 rounded bg-gray-700" required>
    </label>
    <label class="block mb-3">Phone
      <input type="text" name="phone" class="w-full mt-2 p-2 rounded bg-gray-700" required>
    </label>
    <label class="block mb-3">Address
      <input type="text" name="address" class="w-full mt-2 p-2 rounded bg-gray-700">
    </label>
    <label class="block mb-3">Assign Plan
      <select name="plan_id" class="w-full mt-2 p-2 rounded bg-gray-700" required>
        <option value="">Select Plan</option>
        <?php foreach($plans as $plan): ?>
          <option value="<?= $plan['id'] ?>"><?= htmlspecialchars($plan['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="block mb-3">Set Password (or leave blank for auto)
      <input type="text" name="password" class="w-full mt-2 p-2 rounded bg-gray-700" autocomplete="new-password">
    </label>
    <button type="submit" class="btn bg-blue-600 w-full py-2 rounded font-semibold">Add Customer</button>
    <a href="customers.php" class="block text-blue-300 mt-4 text-center">Back to Customers</a>
  </form>
</body>
</html>
