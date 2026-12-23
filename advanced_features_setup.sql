USE simple_pos;
CREATE TABLE IF NOT EXISTS branches (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, code VARCHAR(30) NOT NULL UNIQUE,
 address VARCHAR(255) NULL, phone VARCHAR(40) NULL, is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT IGNORE INTO branches(name,code,address) VALUES ('Main Branch','MAIN','');
CREATE TABLE IF NOT EXISTS product_categories (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, description VARCHAR(255) NULL
);
SET @c=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='products' AND column_name='category_id');
SET @s=IF(@c=0,'ALTER TABLE products ADD COLUMN category_id INT NULL','SELECT 1'); PREPARE x FROM @s; EXECUTE x; DEALLOCATE PREPARE x;
SET @c=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='products' AND column_name='reorder_level');
SET @s=IF(@c=0,'ALTER TABLE products ADD COLUMN reorder_level INT NOT NULL DEFAULT 5','SELECT 1'); PREPARE x FROM @s; EXECUTE x; DEALLOCATE PREPARE x;
SET @c=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='products' AND column_name='branch_id');
SET @s=IF(@c=0,'ALTER TABLE products ADD COLUMN branch_id INT NULL','SELECT 1'); PREPARE x FROM @s; EXECUTE x; DEALLOCATE PREPARE x;
CREATE TABLE IF NOT EXISTS customers (
 id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(150) NOT NULL, phone VARCHAR(40) NULL UNIQUE,
 email VARCHAR(150) NULL, loyalty_points INT NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
SET @c=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='sales' AND column_name='customer_id');
SET @s=IF(@c=0,'ALTER TABLE sales ADD COLUMN customer_id INT NULL','SELECT 1'); PREPARE x FROM @s; EXECUTE x; DEALLOCATE PREPARE x;
SET @c=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='sales' AND column_name='discount_amount');
SET @s=IF(@c=0,'ALTER TABLE sales ADD COLUMN discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0','SELECT 1'); PREPARE x FROM @s; EXECUTE x; DEALLOCATE PREPARE x;
CREATE TABLE IF NOT EXISTS sale_payments (
 id INT AUTO_INCREMENT PRIMARY KEY, sale_id INT NOT NULL, payment_method ENUM('Cash','M-Pesa','Card') NOT NULL,
 amount DECIMAL(12,2) NOT NULL, reference_no VARCHAR(100) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS sale_returns (
 id INT AUTO_INCREMENT PRIMARY KEY, sale_id INT NOT NULL, cashier_id INT NULL, reason VARCHAR(255) NOT NULL,
 refund_method ENUM('Cash','M-Pesa','Card','Store credit') NOT NULL DEFAULT 'Cash',
 refund_total DECIMAL(12,2) NOT NULL DEFAULT 0, status ENUM('Completed','Voided') NOT NULL DEFAULT 'Completed',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(sale_id) REFERENCES sales(id),
 FOREIGN KEY(cashier_id) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS sale_return_items (
 id INT AUTO_INCREMENT PRIMARY KEY, return_id INT NOT NULL, sale_item_id INT NOT NULL,
 product_id INT NOT NULL, quantity INT NOT NULL, unit_price DECIMAL(12,2) NOT NULL,
 FOREIGN KEY(return_id) REFERENCES sale_returns(id) ON DELETE CASCADE,
 FOREIGN KEY(sale_item_id) REFERENCES sale_items(id), FOREIGN KEY(product_id) REFERENCES products(id)
);
CREATE TABLE IF NOT EXISTS stock_adjustments (
 id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, quantity_change INT NOT NULL,
 reason ENUM('Damaged','Expired','Lost','Found','Correction','Other') NOT NULL,
 notes VARCHAR(255) NULL, recorded_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(product_id) REFERENCES products(id), FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS stocktakes (
 id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, status ENUM('Open','Completed') NOT NULL DEFAULT 'Open',
 created_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, completed_at DATETIME NULL,
 FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS stocktake_items (
 id INT AUTO_INCREMENT PRIMARY KEY, stocktake_id INT NOT NULL, product_id INT NOT NULL,
 system_quantity INT NOT NULL, counted_quantity INT NULL,
 FOREIGN KEY(stocktake_id) REFERENCES stocktakes(id) ON DELETE CASCADE,
 FOREIGN KEY(product_id) REFERENCES products(id), UNIQUE KEY uq_stocktake_product(stocktake_id,product_id)
);
CREATE TABLE IF NOT EXISTS supplier_payments (
 id INT AUTO_INCREMENT PRIMARY KEY, supplier_id INT NOT NULL, amount DECIMAL(12,2) NOT NULL,
 payment_method VARCHAR(40) NOT NULL DEFAULT 'Cash', reference_no VARCHAR(100) NULL,
 payment_date DATE NOT NULL, notes VARCHAR(255) NULL, recorded_by INT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(supplier_id) REFERENCES suppliers(id),
 FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, action VARCHAR(100) NOT NULL,
 entity_type VARCHAR(80) NOT NULL, entity_id VARCHAR(80) NULL, details TEXT NULL,
 ip_address VARCHAR(45) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL, INDEX(created_at), INDEX(entity_type)
);
CREATE TABLE IF NOT EXISTS notification_outbox (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, channel ENUM('SMS','WhatsApp') NOT NULL,
 recipient VARCHAR(60) NOT NULL, message TEXT NOT NULL,
 status ENUM('Queued','Sent','Failed') NOT NULL DEFAULT 'Queued',
 provider_reference VARCHAR(120) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS app_settings (
 setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT NULL
);
CREATE TABLE IF NOT EXISTS branch_stock (
 id INT AUTO_INCREMENT PRIMARY KEY, branch_id INT NOT NULL, product_id INT NOT NULL,
 quantity INT NOT NULL DEFAULT 0, UNIQUE KEY uq_branch_product(branch_id,product_id),
 FOREIGN KEY(branch_id) REFERENCES branches(id), FOREIGN KEY(product_id) REFERENCES products(id)
);
