
<?php
require 'db.php';
require_once 'notify_whatsapp.php'; // WhatsApp sender
session_start();

$error = '';
$success = '';

if (isset($_POST['set_custom_password'])) {
  $input = trim($_POST['input']);
  $new_password = $_POST['new_password'];
  $confirm_password = $_POST['confirm_password'];
  // Validate input and confirm match
  if ($new_password !== $confirm_password) {
    $error = "Passwords do not match!";
  } elseif (strlen($new_password) < 6) {
    $error = "Password must be at least 6 characters.";
  } else {
    // Find customer by email/phone
    $stmt = $pdo->prepare("SELECT id, name, phone FROM customers WHERE email=? OR phone=? LIMIT 1");
    $stmt->execute([$input, $input]);
    $cust = $stmt->fetch();
    if ($cust) {
      $hash = password_hash($new_password, PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE customers SET password=? WHERE id=?")->execute([$hash, $cust['id']]);
      $clean_phone = '91' . preg_replace('/\D/', '', $cust['phone']);
      $msg = "Dear {$cust['name']}, Your CablePay+ password has been changed as requested.";
      sendWhatsappWithUltraMsg($clean_phone, $msg);
      $success = "Your password has been updated! Login with your new password.";
    } else {
      $error = "No customer found with that email or phone!";
    }
  }
}
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['set_custom_password'])) {
  $input = trim($_POST['input']);
  $password = $_POST['password'];
  $stmt = $pdo->prepare("SELECT id, password, name FROM customers WHERE email=? OR phone=? LIMIT 1");
  $stmt->execute([$input, $input]);
  $cust = $stmt->fetch();
  if ($cust && password_verify($password, $cust['password'])) {
    $_SESSION['customer_id'] = $cust['id'];
    $_SESSION['customer_name'] = $cust['name'];
    header('Location: customer_dashboard.php');
    exit;
  } else {
    $error = "Invalid email/phone or password!";
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Customer Login | CablePay+</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <style>
    body { background-color: #0f172a; color: #f1f5f9; font-family: 'Poppins', sans-serif;}
    .login-box { background: #1e293b; border-radius:1rem; padding:2rem; width:100%; max-width:400px; box-shadow:0 4px 24px rgba(0,0,0,0.18);}
    .btn { background: linear-gradient(90deg,#2563eb,#3b82f6); padding:0.7rem 1.5rem; border-radius:0.5rem; color:#fff; font-weight:600; transition:0.2s;}
    .btn:hover { background: linear-gradient(90deg,#3b82f6,#2563eb); transform: scale(1.03);}
    .link-btn { color:#3b82f6; display:inline-block; margin:1em 0 0 0; text-align:center;}
    .link-btn:hover { color:#2563eb; text-decoration:underline;}
  </style>
</head>
<body class="min-h-screen flex items-center justify-center">
  <form method="post" class="login-box" autocomplete="off">
    <h2 class="text-2xl font-bold mb-6 text-blue-400 text-center">Customer Login</h2>
    <?php if($success): ?><div class="bg-green-600 mb-4 p-2 rounded text-white text-center"><?php echo $success;?></div><?php endif;?>
    <?php if($error): ?><div class="bg-red-600 mb-4 p-2 rounded text-white text-center"><?php echo $error;?></div><?php endif;?>
    <label class="block mb-4">Email or Phone
      <input type="text" name="input" class="w-full mt-2 p-2 rounded bg-gray-700" placeholder="Enter email or phone" required>
    </label>
    <label class="block mb-6">Password
      <input type="password" name="password" class="w-full mt-2 p-2 rounded bg-gray-700" required>
    </label>
    <button type="submit" class="btn w-full py-2">Login</button>
    <a href="?forgot=1" class="link-btn w-full block text-blue-300 mt-5 text-center">Forgot Password?</a>
    <a href="index.php" class="block text-blue-300 mt-2 text-center">Back to Home</a>
  </form>
  <?php if(isset($_GET['forgot']) || isset($_POST['set_custom_password'])): ?>
  <form method="post" class="login-box mt-6" autocomplete="off">
    <h3 class="text-xl font-bold mb-4 text-blue-300 text-center">Reset Your Password</h3>
    <label class="block mb-3">Email or Phone
      <input type="text" name="input" class="w-full mt-2 p-2 rounded bg-gray-700" required>
    </label>
    <label class="block mb-3">New Password
      <input type="password" name="new_password" class="w-full mt-2 p-2 rounded bg-gray-700" required>
    </label>
    <label class="block mb-6">Confirm New Password
      <input type="password" name="confirm_password" class="w-full mt-2 p-2 rounded bg-gray-700" required>
    </label>
    <button type="submit" name="set_custom_password" value="1" class="btn w-full py-2">Set Password</button>
    <a href="customer_login.php" class="block text-blue-300 mt-3 text-center">Back to Login</a>
  </form>
  <?php endif; ?>
  <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

</body>
</html>
