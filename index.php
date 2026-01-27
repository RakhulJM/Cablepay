<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>CablePay+ | Smart Cable Billing System</title>

  <!-- Tailwind CSS -->
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: radial-gradient(circle at top left, #0f172a, #1e293b);
      color: #f1f5f9;
    }
    .btn {
      background: linear-gradient(90deg, #2563eb, #3b82f6);
      padding: 0.75rem 1.5rem;
      border-radius: 9999px;
      font-weight: 600;
      color: white;
      transition: all 0.3s ease;
    }
    .btn:hover {
      transform: scale(1.05);
      background: linear-gradient(90deg, #3b82f6, #2563eb);
    }
    .hero {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
    }
    header {
      backdrop-filter: blur(8px);
      background-color: rgba(15, 23, 42, 0.8);
    }
.goog-logo-link, .goog-te-gadget span {
  display: none !important;
}
.goog-te-banner-frame.skiptranslate {
  display: none !important;
}
body { top: 0px !important; }


  </style>
</head>

<body>
  <!-- Header -->
  <header class="fixed top-0 left-0 w-full flex justify-between items-center p-5 z-50">
    <h1 class="text-2xl font-bold text-blue-400">CablePay+</h1>
    <nav class="space-x-6 hidden md:flex">
      <a href="#features" class="hover:text-blue-400">Features</a>
      <a href="#about" class="hover:text-blue-400">About</a>
      <a href="#contact" class="hover:text-blue-400">Contact</a>
      <!-- Add just below your nav/brand/logo area -->
<div id="google_translate_element_nav"></div>

    </nav>
  </header>

  <!-- Hero Section -->
  <section class="hero">
    <h1 class="text-5xl md:text-6xl font-bold mb-4">Smart Cable Bill Management</h1>
    <p class="text-lg text-gray-300 mb-8 max-w-2xl">
      CablePay+ helps cable operators manage customers, collect payments, and send reminders — all in one place.
    </p>
    <div class="flex flex-col md:flex-row gap-6">
      <a href="login.php" class="btn">Operator Login</a>
      <a href="customer_login.php" class="btn bg-green-500 hover:bg-green-400">Customer Portal</a>
    </div>
  </section>

  <!-- Features Section -->
  <section id="features" class="py-20 bg-gray-800 text-center">
    <h2 class="text-3xl font-semibold mb-10 text-blue-400">Features</h2>
    <div class="grid md:grid-cols-3 gap-10 px-8 max-w-6xl mx-auto">
      <div class="p-6 bg-gray-700 rounded-lg shadow hover:shadow-xl transition">
        <h3 class="text-xl font-bold mb-2 text-blue-300">Smart Billing</h3>
        <p class="text-gray-300">Automate monthly cable payments and reminders for customers.</p>
      </div>
      <div class="p-6 bg-gray-700 rounded-lg shadow hover:shadow-xl transition">
        <h3 class="text-xl font-bold mb-2 text-blue-300">WhatsApp Notifications</h3>
        <p class="text-gray-300">Send automatic payment alerts and confirmations instantly.</p>
      </div>
      <div class="p-6 bg-gray-700 rounded-lg shadow hover:shadow-xl transition">
        <h3 class="text-xl font-bold mb-2 text-blue-300">Operator Dashboard</h3>
        <p class="text-gray-300">Manage customers, payments, and plans from one clean interface.</p>
      </div>
    </div>
  </section>
  

  <!-- About Section -->
  <section id="about" class="py-20 text-center">
    <h2 class="text-3xl font-semibold mb-6 text-blue-400">About CablePay+</h2>
    <p class="max-w-3xl mx-auto text-gray-300 leading-relaxed">
      CablePay+ is a smart web platform that simplifies cable billing and payment tracking. 
      Built with PHP and MySQL, it empowers local operators to move from manual collections to secure digital payments — 
      saving time, reducing errors, and improving customer satisfaction.
    </p>
  </section>


  <!-- Contact Section -->
<section id="contact" class="py-20 bg-gray-800 text-center">
  <h2 class="text-3xl font-semibold mb-6 text-blue-400">Contact Us</h2>
  <p class="text-gray-300 mb-6">Have questions or want to collaborate? Reach out to the CablePay+ team.</p>
  <!-- LinkedIn icon button, NOT full-width -->
<a href="https://www.linkedin.com/in/rakhul-j-m18807/" target="_blank" title="Visit my LinkedIn"
   style="display:inline-block; width:40px; height:40px; border-radius:50%; background:#2563eb; padding:6px; box-shadow:0 2px 6px rgba(0,0,0,0.1);">
  <img src="https://cdn.jsdelivr.net/gh/simple-icons/simple-icons/icons/linkedin.svg"
       alt="LinkedIn" style="width:28px; height:28px; display:block; margin:auto; filter:brightness(0) invert(1);">
</a>


</section>


  <!-- Footer -->
  <footer class="bg-gray-900 text-center py-6 text-gray-400">
    © 2025 CablePay+. All rights reserved.
  </footer>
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
