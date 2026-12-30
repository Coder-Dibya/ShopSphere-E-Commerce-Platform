# ShopSphere — PHP/MySQL E-Commerce Starter

A portfolio-ready e-commerce application built with PHP 8+, MySQL, Bootstrap, and Razorpay **Test Mode**.

## Features
- Customer registration, login and logout
- Product catalogue and product detail pages
- Session-based shopping cart
- Checkout and order creation
- Razorpay test checkout with server-side signature verification
- Webhook signature verification endpoint
- Admin dashboard for products and orders
- Prepared SQL statements, password hashing, CSRF tokens and basic output escaping

## Requirements
- PHP 8.1+ with `pdo_mysql`, `curl`, `openssl` extensions
- MySQL 8+ or MariaDB
- Apache (XAMPP is suitable)
- Internet connection for Bootstrap CDN and Razorpay Checkout script

## Setup in VS Code / XAMPP
1. Extract `ShopSphere.zip` into `C:\xampp\htdocs\ShopSphere`.
2. Start Apache and MySQL from XAMPP.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Create/import the database by importing `database/schema.sql`.
5. Copy `.env.example` to `.env`.
6. Set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in `.env`.
7. Open `http://localhost/ShopSphere/public/`.

If your folder name or port differs, update `APP_URL` in `.env`.

## Create an admin account
1. Register a normal account through the website.
2. In phpMyAdmin, open the `shopsphere` database and run:

```sql
UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
```

3. Log out and log in again. The Admin link will appear.

## Razorpay test setup
1. Create a Razorpay account and use its **Test Mode** dashboard credentials.
2. Put the test Key ID and Key Secret in `.env`:
   - `RAZORPAY_KEY_ID`
   - `RAZORPAY_KEY_SECRET`
3. Never commit `.env` or real secrets to GitHub.
4. For local testing, a webhook URL needs a publicly reachable HTTPS tunnel or deployed HTTPS site. Set the webhook URL to:
   `https://your-domain.example/ShopSphere/public/webhook.php`
5. Configure the same webhook secret in `RAZORPAY_WEBHOOK_SECRET`.
6. Use Razorpay's official test payment details from its documentation/dashboard. Do not use real card details.

The app creates Razorpay orders on the server and verifies the checkout signature on the server. A successful browser redirect alone is not treated as proof of payment.

## Important limitations / production checklist
This is a learning/portfolio starter, not a production-certified store. Before real payments:
- Add HTTPS, secure cookie settings, rate limiting and robust monitoring.
- Add proper email verification/password reset.
- Add idempotency and reconciliation for payment/webhook events.
- Add shipping provider integration, tax rules, refunds and audit logs.
- Review Razorpay's latest documentation and your account's compliance requirements.
- Never store card numbers, CVV or UPI PINs.
