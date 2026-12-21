SIMPLE PHP + MYSQL POINT OF SALE (POS) By Isaac Chebii

FEATURES
- Product catalogue and stock quantities
- Product search in the checkout screen
- Shopping cart with quantity controls
- Cash, M-Pesa or Card payment method recording
- Server-side price and stock validation
- Stock deduction after a completed sale
- Sales dashboard and sales history
- Printable receipt with change calculation

REQUIREMENTS
- XAMPP (Apache, PHP and MySQL/MariaDB)
- A modern web browser

INSTALLATION WITH XAMPP
1. Extract the php_mysql_pos folder into C:\xampp\htdocs\
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin
4. Select the Import tab and import database.sql.
   The SQL creates the simple_pos database and sample products.
5. Check config.php. Default XAMPP settings are usually:
   host=localhost, username=root, password blank.
6. Open http://localhost/php_mysql_pos/

HOW TO USE
1. Open Products and add your own products.
2. Open New sale.
3. Click products to add them to the cart.
4. Adjust quantities using + and -.
5. Enter the amount received and select the payment method.
6. Click Complete sale. The system saves the sale and deducts stock.
7. Print the receipt.

IMPORTANT LIMITATIONS
- This is a learning/demo POS starter, not a production-ready retail system.
- No login, user roles, audit log, tax configuration, refunds, discounts,
  barcode scanner integration, or real M-Pesa payment API is included.
- Selecting M-Pesa only records the payment method; it does not initiate
  or verify an STK Push/payment.
- Before real business use, add authentication, CSRF protection, backups,
  permissions, HTTPS, transaction/audit controls and proper deployment security.
