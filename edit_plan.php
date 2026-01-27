<?php
require 'auth.php';
require_login();
require 'db.php';

$id = intval($_GET['id'] ?? 0);
$error = '';
$plan = null;

if ($id) {
  $stmt = $pdo->prepare("SELECT * FROM plans WHERE id=?");
  $stmt->execute([$id]);
  $plan = $stmt->fetch();
  if (!$plan) { header('Location: plans.php'); exit; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);
  $price = floatval($_POST['price']);
  $channels = trim($_POST['channels']);
  if ($name && $price > 0) {
    $stmt = $pdo->prepare("UPDATE plans SET name=?, price=?, channels=? WHERE id=?");
    $stmt->execute([$name, $price, $channels, $id]);
    header('Location: plans.php');
    exit;
  } else {
    $error = 'All fields required and price must be positive.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Plan</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-white flex items-center justify-center min-h-screen">
  <form method="post" class="bg-gray-800 rounded-lg p-8 w-full max-w-md shadow">
    <h2 class="text-2xl font-bold mb-6 text-blue-400">Edit Cable Plan</h2>
    <?php if($error): ?><div class="bg-red-500 text-white mb-3 p-2 rounded"><?php echo $error;?></div><?php endif;?>
    <label class="block mb-4">Plan Name
      <input type="text" name="name" value="<?php echo htmlspecialchars($plan['name']); ?>" class="w-full mt-2 p-2 rounded bg-gray-700" required>
    </label>
    <label class="block mb-4">Price (INR)
      <input type="number" step="0.01" name="price" value="<?php echo $plan['price']; ?>" class="w-full mt-2 p-2 rounded bg-gray-700" required>
    </label>
    <label class="block mb-6">Channels (comma separated)
      <textarea name="channels" class="w-full mt-2 p-2 rounded bg-gray-700" rows="2"><?php echo htmlspecialchars($plan['channels']); ?></textarea>
    </label>
    <button type="submit" class="btn bg-blue-600 w-full py-2 rounded font-semibold">Update Plan</button>
    <a href="plans.php" class="block text-blue-300 mt-4 text-center">Back to Plans</a>
  </form>
</body>
</html>
