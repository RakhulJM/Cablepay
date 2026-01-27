<?php
require 'notify_whatsapp.php'; // Make sure this path is correct

$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $number = preg_replace('/\D/', '', $_POST['recipient']); // Only digits
    $message = trim($_POST['message']);
    if (strlen($number) > 9 && !empty($message)) {
        $result = sendWhatsappWithUltraMsg($number, $message);
        $success = "WhatsApp message sent to $number!";
    } else {
        $error = "Please enter a valid number and message.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Send WhatsApp Message (Admin)</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white rounded p-8 shadow w-full max-w-lg">
        <h2 class="text-xl font-bold mb-4 text-blue-700">Send WhatsApp Message</h2>
        <?php if($success): ?>
            <div class="mb-4 text-green-600 font-bold"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="mb-4 text-red-600 font-bold"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <label class="block mb-2 font-semibold">Recipient WhatsApp Number (with country code)</label>
            <input type="text" name="recipient" required maxlength="15" class="border p-2 rounded w-full mb-4" placeholder="e.g. 919876543210">
            <label class="block mb-2 font-semibold">Message</label>
            <textarea name="message" required rows="4" class="border p-2 rounded w-full mb-4" placeholder="Type your message here..."></textarea>
            <button type="submit" class="bg-blue-700 text-white px-4 py-2 rounded hover:bg-blue-800 font-bold">Send WhatsApp</button>
        </form>
    </div>
</body>
</html>
