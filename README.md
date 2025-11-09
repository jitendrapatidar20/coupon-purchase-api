# 🎟️ Coupon Purchase API (CodeIgniter 4)

A RESTful **Coupon Purchase System API** built using **CodeIgniter 4** that allows users to browse, purchase, and manage **plan-based coupons**.  
The system includes **OTP-based authentication**, **Razorpay payment gateway integration**, and **multi-coupon cart functionality**.

---

## 🚀 Features

### 🔐 Authentication
- Login using **mobile OTP verification**
- JWT-based authentication for secured API access

### 🛒 Cart System
- Add, update, and remove coupons from the cart  
- Support for **multiple coupon selection** per cart  
- Plan-based coupon validation

### 💰 Coupon Purchase
- Purchase coupons using **Razorpay Payment Gateway**
- Apply plan-based restrictions and discounts
- Handle successful, failed, or pending payment states

### 📦 Order & Payment Management
- Track coupon purchase orders
- Manage payment transactions and receipts
- View order history per user

### 📊 Reports
- Generate reports for users, payments, and coupon usage

---

## 🧩 API Modules

| Module | Description |
|---------|-------------|
| **Cart.php** | Handles cart operations (add, update, remove, view coupons) |
| **Order.php** | Manages order placement and order history |
| **Payment.php** | Integrates with Razorpay API for secure transactions |
| **Product.php** | Manages coupon plans, types, and availability |
| **Users.php** | Handles user login, OTP verification, and profile management |

---

## ⚙️ Tech Stack

- **Backend:** CodeIgniter 4 (PHP 8+)
- **Database:** MySQL
- **Authentication:** JWT & OTP
- **Payment Gateway:** Razorpay API
- **Response Format:** JSON (RESTful API)

🪪 License

This project is licensed under the MIT License.


👨‍💻 Author

Jitendra Kumar Patidar
💼 PHP | Laravel | CodeIgniter | API Developer
📧 jitendrapatidar20@gmail.com

