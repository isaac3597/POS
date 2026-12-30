PAMOJA SUPERMARKET - PHP + MYSQL POINT OF SALE (POS)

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
- No audit log, tax configuration, refunds, discounts, barcode scanner integration,
  or real M-Pesa payment API is included. Administrator/cashier login is provided below.
- Selecting M-Pesa only records the payment method; it does not initiate
  or verify an STK Push/payment.
- Before real business use, add authentication, CSRF protection, backups,
  permissions, HTTPS, transaction/audit controls and proper deployment security.


OPTIONAL: ADD 100 KENYAN SAMPLE PRODUCTS
After importing database.sql, import seed_100_kenyan_products.sql in phpMyAdmin.
These use indicative KSh prices and 25 units opening stock per product.


ADMINISTRATOR AND CASHIER LOGIN
1. Import database.sql first (if setting up a new database).
2. Import seed_100_kenyan_products.sql if you want the sample products.
3. Import auth_setup.sql to create the users table, cashier link and demo accounts.
4. Open the site. You will be redirected to login.php.
5. Demo administrator: username admin / password Admin@123
6. Demo cashier: username cashier / password Cashier@123
7. Sign in as admin and open Staff accounts to create accounts for your team.
8. Change the demo passwords immediately. Do not use the demo passwords in a live shop.

PERMISSIONS
- Administrator: dashboard, products, POS, sales and staff account creation.
- Cashier: dashboard, POS, sales history and receipt printing.
- Cashiers cannot access product management or staff account administration.

SECURITY NOTE
This is a learning/demo login implementation. Before production use, add CSRF protection
to all forms, password reset/change workflow, account lockout/rate limiting, audit logs,
HTTPS, database backups and a secure deployment configuration.


PROFIT & LOSS ANALYTICS
1. Import analytics_setup.sql in phpMyAdmin after database.sql and auth_setup.sql.
2. Sign in as administrator and select Profit & Loss in the navigation.
3. Set each product's actual purchase cost in the products table (cost_price).
4. New sales save the product purchase cost at the time of sale for gross profit calculations.
5. Record rent, electricity, transport and other operating expenses in the report to calculate net profit/loss.
Note: older sales do not have a saved purchase cost, so historical cost of goods sold and profit will be understated until reliable costs are entered for those sale items.

PRODUCT BUYING AND SELLING PRICES
1. Import analytics_setup.sql if you have not already done so. This adds the products.cost_price column used for buying prices.
2. Sign in as administrator and open Products.
3. When adding a product, enter its Buying price (what the supermarket pays) and Selling price (what the customer pays), in KSh.
4. To change prices for an existing product, edit the values in the product list and click Save on that row.
5. Cashiers use the selling price at checkout. Profit & Loss uses the buying price saved with each new sale.

BUYING PRICE FOR EXISTING DEMO PRODUCTS
The analytics_setup.sql migration now fills zero buying prices for existing products using an indicative estimate of 80% of the selling price. This is only a demonstration estimate, not a verified supplier cost. Update each product in Products using the actual supplier invoice price before using Profit & Loss figures for business decisions. The seed_100_kenyan_products.sql file also applies the same estimate after inserting demo products.

ADMIN DASHBOARD ENHANCEMENTS (NEW)
1. Import the updated admin_features_setup.sql in phpMyAdmin after database.sql, auth_setup.sql and analytics_setup.sql. It safely adds products.expiry_date if the column is not already present.
2. Sign in as administrator and open Dashboard for the 7-day sales graph, today's performance, stock alerts, expiry alerts and cashier sales summary.
3. Open Suppliers to register suppliers.
4. Open Purchase orders to create a purchase order for a product. When the delivery arrives, click Receive stock. This increases stock, updates the product buying price, records the restock and creates an expiry batch when an expiry date was entered.
5. Open Products to add or edit an optional expiry date for existing/opening stock. Expiry alerts show product-level dates and batch dates recorded through purchase orders. For separate deliveries with different expiry dates, use purchase orders so each batch keeps its own date.
6. Open Cashier shifts. Cashiers start a shift with opening float and close it with the physical cash counted. The system compares this with opening cash plus cash sales recorded against that shift. Sales made while a shift is open are linked to it. Cashiers may continue selling without an open shift, but those sales will not be included in shift reconciliation.
7. The purchase order screen currently records one product line per order. Expand it to multi-line orders if needed.
8. Dashboard low-stock alert threshold is currently 5 units or fewer; adjust the SQL condition in index.php to change it.

IMPORTANT: Run the setup SQL before opening the new pages. Back up your database first. This is still a starter POS system; verify inventory batches, cash counts and supplier invoices as part of normal store controls.

PRODUCT PHOTOS
1. In phpMyAdmin, select the existing simple_pos database and import product_photos_setup.sql.
2. Ensure the php_mysql_pos/uploads/products folder is writable by Apache/PHP.
3. Sign in as administrator and open Products.
4. Select a JPG, PNG or WEBP photo (maximum 3 MB) when adding a product, or use Change photo on an existing product and click Save changes.
5. Product photos appear in the product list and on the New Sale product tiles.

EXPIRED STOCK MANAGEMENT (NEW)
1. Back up the simple_pos database first.
2. Import expiry_setup.sql in phpMyAdmin after admin_features_setup.sql and analytics_setup.sql. This creates the expired-stock removal audit table.
3. Sign in as administrator and open Expiry management from the dashboard/navigation.
4. The page lists expired batch stock and legacy product-level stock separately, plus upcoming alerts for 7, 14 and 30 days and a 90-day list.
5. Enter the quantity physically removed and a reason, then click Remove. Product stock and the corresponding batch quantity are reduced together; the product catalogue record remains.
6. Use Print report to print the expiry report and removal history.
7. Checkout now rejects expired product-level stock and will only consume unexpired batches. Expired batches are excluded from sale allocation.

The estimated value of expired stock/removals uses the product buying cost (cost_price), not the selling price. Keep product buying costs accurate for meaningful estimates. Import expiry_setup.sql once; it is safe to run again.
