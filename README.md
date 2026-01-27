# CablePay+ – Smart Cable Bill Payment & Notification System

## 📖 Overview
CablePay+ is a web-based solution for local cable operators to manage customers, plans, billing, and notifications efficiently.  
It supports online payments (UPI/QR), WhatsApp/SMS reminders, and real-time reporting.

## ⚙️ Tech Stack
| Layer | Technology |
|-------|-------------|
| Frontend | HTML, CSS, Tailwind, JavaScript |
| Backend | PHP 8 |
| Database | MySQL |
| Notifications | WhatsApp (Green API) |
| Tools | XAMPP, VS Code |

## 🚀 Features
- Secure admin login system
- Manage customers and cable plans
- Generate and track payments
- Send WhatsApp/SMS payment reminders
- Auto daily due-bill reminders
- Analytics dashboard (revenue & monthly charts)

## 🧱 Database Tables
- `users`  
- `plans`  
- `customers`  
- `payments`  
- `notifications`

## 🔧 Installation
1. Copy `cablepay` folder into `C:\xampp\htdocs\`
2. Import `cablepay.sql` into MySQL
3. Update credentials in `db.php`
4. Run via `http://localhost/cablepay/login.php`

## 🔑 Default Login