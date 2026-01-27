<?php
require 'db.php';
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>CablePay+ | Admin Login</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: radial-gradient(circle at top left, #0f172a, #1e293b);
      color: #f1f5f9;
    }
    .card {
      background: rgba(30, 41, 59, 0.9);
      backdrop-filter: blur(12px);
      padding: 2rem;
      border-radius: 1rem;
      box-shadow: 0 4px 20px rgba(0,0,0,0.4);
      width: 100%;
      max-width: 420px;
      margin: auto;
    }
    .btn {
      background: linear-gradient(90deg, #2563eb, #3b82f6);
      padding: 0.75rem;
      border-radius: 9999px;
      color: white;
      font-weight: 600;
      width: 100%;
      transition: 0.3s ease;
    }
    .btn:hover { transform: scale(1.05); background: linear-gradient(90deg, #3b82f6, #2563eb); }
    input {
      background: #334155;
      border: none;
      padding: 0.75rem;
      border-radius: 0.5rem;
      color: white;
      width: 100%;
      margin-bottom: 1rem;
    }
  </style>
</head>
<body class="flex items-center justify-center min-h-screen">
  <div class="card text-center">
    <h1 class="text-3xl font-bold text-blue-400 mb-2">CablePay+</h1>
    <p class="text-gray-400 mb-6">Admin / Operator Login</p>

    <?php if($error): ?>
      <div class="bg-red-600 text-white p-2 mb-3 rounded text-sm">
        <?php echo $error; ?>
      </div>
    <?php endif; ?>

    <form method="post">
      <input type="email" name="email" placeholder="Email address" required>
      <input type="password" name="password" placeholder="Password" required>
      <button type="submit" class="btn">Log In</button>
    </form>

    <p class="text-sm text-gray-400 mt-4">
      ⬅ <a href="index.php" class="text-blue-400 hover:underline">Back to Home</a>
    </p>
  </div>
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
