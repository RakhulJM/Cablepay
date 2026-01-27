<?php
require 'auth.php';
require_login();
require 'db.php';
require 'notify_whatsapp.php';

// Handle WhatsApp Send
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_customer_whatsapp'])) {
    $customer_id = intval($_POST['customer_id']);
    $msg = trim($_POST['message']);
    $sql = $pdo->prepare("SELECT phone, name FROM customers WHERE id=?");
    $sql->execute([$customer_id]);
    $cust = $sql->fetch();
    if ($cust && strlen($cust['phone']) >= 10 && !empty($msg)) {
        $number = '91' . preg_replace('/\D/','', $cust['phone']);
        $result = sendWhatsappWithUltraMsg($number, "Hi {$cust['name']}, $msg");
        $success = "WhatsApp message sent to {$cust['name']} ({$number})!";
        // Optionally, insert notification log:
        $insert = $pdo->prepare("INSERT INTO notifications (customer_id, message, type, status, sent_at) VALUES (?, ?, 'whatsapp', 'sent', NOW())");
        $insert->execute([$customer_id, $msg]);
    } else {
        $error = "Invalid customer or message!";
    }
}

// Fetch recent notifications
$stmt = $pdo->query("
  SELECT n.*, c.name AS customer_name, c.phone
  FROM notifications n
  LEFT JOIN customers c ON n.customer_id = c.id
  ORDER BY n.id DESC LIMIT 20
");
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get customers for dropdown
$cust = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();
?>
<?php include 'partials/google_translate.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CablePay+ | Notifications</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    body { font-family: 'Poppins', sans-serif; background-color: #0f172a; color: #f1f5f9; }
    .layout { display: flex; }
    .sidebar { width: 240px; background-color: #1e293b; min-height: 100vh; position: fixed; top: 0; left: 0; padding: 1.5rem; box-shadow: 4px 0 20px rgba(0,0,0,0.3); }
    .main { margin-left: 260px; padding: 2rem; display: flex; flex-direction: column; min-height: 100vh; width: 100%; }
    .nav-link { display:flex; align-items:center; gap:0.5rem; color:#cbd5e1; padding:0.75rem 1rem; border-radius:0.5rem; transition:all 0.2s ease; }
    .nav-link:hover {background-color:#334155; color:#3b82f6;}
    .nav-link.active { background-color: rgba(59,130,246,0.15); color: #3b82f6; font-weight: 600; }
    .logout-link { color: #f87171; }
    .logout-link:hover { color: #fecaca; }
    .chat-box { flex-grow: 1; overflow-y: auto; background-color: #1e293b; padding: 1rem; border-radius: 1rem; box-shadow: 0 4px 20px rgba(0,0,0,0.3);}
    .message { max-width: 80%; padding: 0.75rem 1rem; border-radius: 1rem; margin-bottom: 0.75rem;}
    .sent {background-color: #2563eb; color: white; margin-left: auto;}
    .sms { background-color: #089980; color: white; margin-left: auto;}
    .email{ background-color: #facc15; color: #111827; margin-left: auto;}
    .received {background-color: #334155; color: #f1f5f9; margin-right: auto;}
    .badge { display: inline-block; font-size: 0.8rem; font-weight:600; padding: 0.2rem 0.8rem; border-radius:9999px;}
    .sent-badge { background-color: #059669; color:white;}
    .failed-badge { background-color: #b91c1c; color:white;}
    .send-form { display: flex; gap: 0.5rem; margin-top: 1rem;}
    input, select { background: #334155; border: none; padding: 0.75rem; border-radius: 0.5rem; color: white;}
    button { background: linear-gradient(90deg, #2563eb, #3b82f6); border: none; padding: 0.75rem 1rem; border-radius: 0.5rem; color: white; font-weight: 600; transition: 0.3s;}
    button:hover { transform: scale(1.05);}
  </style>
</head>
<body>
  <div class="layout">
    <?php $activePage = 'notifications'; include 'partials/sidebar.php'; ?>

    <!-- Main -->
    <div class="main">
      <h1 class="text-3xl font-bold mb-6">Notifications</h1>
      <?php if ($success): ?>
        <div class="bg-green-700 text-white px-4 py-2 mb-4 rounded"><?=htmlspecialchars($success)?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="bg-red-700 text-white px-4 py-2 mb-4 rounded"><?=htmlspecialchars($error)?></div>
      <?php endif; ?>

      <form class="mb-4" id="notif-search">
        <input type="text" placeholder="Search by customer or message" class="w-80" id="searchInput">
      </form>
      <!-- Message area -->
      <div class="chat-box mb-4" id="notif-list">
        <?php foreach ($notifications as $n): ?>
          <div class="message <?php echo $n['type']=='whatsapp'?'sent':($n['type']=='sms'?'sms':($n['type']=='email'?'email':'received')); ?>">
            <p class="text-sm mb-1">
              <?php echo htmlspecialchars($n['message']); ?>
              <span class="badge <?php echo ($n['status']==='sent')?'sent-badge':'failed-badge'; ?>">
                <?php echo ucfirst($n['status']); ?>
              </span>
            </p>
            <p class="text-xs text-gray-300 text-right">
              <?php echo htmlspecialchars($n['customer_name'] ?? 'System'); ?> •
              <?php echo date("d M Y, h:i A", strtotime($n['sent_at'])); ?>
            </p>
          </div>
        <?php endforeach; ?>
      </div>
      <!-- Send WhatsApp form -->
      <form method="post" class="send-form">
        <input type="hidden" name="send_customer_whatsapp" value="1">
        <select name="customer_id" required class="flex-1">
          <option value="">Select Customer</option>
          <?php foreach($cust as $c): ?>
            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
          <?php endforeach; ?>
        </select>
        <input type="text" name="message" placeholder="Type your message..." required class="flex-[2]">
        <button type="submit"><i data-lucide="send"></i> Send WhatsApp</button>
      </form>
    </div>
  </div>
  <script>lucide.createIcons();</script>
  <script>
    // Filter notifications
    document.getElementById('searchInput').addEventListener('input', function() {
      let query = this.value.toLowerCase();
      let messages = document.querySelectorAll('#notif-list .message');
      messages.forEach(function(msg){
        let content = msg.innerText.toLowerCase();
        msg.style.display = (content.includes(query)) ? '' : 'none';
      });
    });
  </script>
</body>
</html>
