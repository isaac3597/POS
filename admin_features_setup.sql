USE simple_pos;

-- Optional product-level expiry date for existing/opening stock.
SET @has_product_expiry=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='products' AND column_name='expiry_date');
SET @sql=IF(@has_product_expiry=0,'ALTER TABLE products ADD COLUMN expiry_date DATE NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
CREATE TABLE IF NOT EXISTS suppliers (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, contact_person VARCHAR(120) NULL,
 phone VARCHAR(40) NULL, email VARCHAR(150) NULL, address VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS purchase_orders (
 id INT AUTO_INCREMENT PRIMARY KEY, supplier_id INT NOT NULL, status ENUM('Pending','Received') NOT NULL DEFAULT 'Pending',
 notes VARCHAR(255) NULL, created_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 received_at DATETIME NULL, CONSTRAINT fk_po_supplier FOREIGN KEY(supplier_id) REFERENCES suppliers(id),
 CONSTRAINT fk_po_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS purchase_order_items (
 id INT AUTO_INCREMENT PRIMARY KEY, purchase_order_id INT NOT NULL, product_id INT NOT NULL,
 quantity INT NOT NULL, unit_cost DECIMAL(10,2) NOT NULL, expiry_date DATE NULL,
 CONSTRAINT fk_poi_po FOREIGN KEY(purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
 CONSTRAINT fk_poi_product FOREIGN KEY(product_id) REFERENCES products(id)
);
CREATE TABLE IF NOT EXISTS product_batches (
 id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, purchase_order_item_id INT NULL,
 quantity_received INT NOT NULL, quantity_remaining INT NOT NULL, expiry_date DATE NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_batch_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
 CONSTRAINT fk_batch_poi FOREIGN KEY(purchase_order_item_id) REFERENCES purchase_order_items(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cashier_shifts (
 id INT AUTO_INCREMENT PRIMARY KEY, cashier_id INT NOT NULL, opening_cash DECIMAL(12,2) NOT NULL DEFAULT 0,
 closing_cash DECIMAL(12,2) NULL, expected_cash DECIMAL(12,2) NULL, variance DECIMAL(12,2) NULL,
 opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, closed_at DATETIME NULL,
 status ENUM('Open','Closed') NOT NULL DEFAULT 'Open', notes VARCHAR(255) NULL,
 CONSTRAINT fk_shift_cashier FOREIGN KEY(cashier_id) REFERENCES users(id)
);
SET @has_shift=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='sales' AND column_name='shift_id');
SET @sql=IF(@has_shift=0,'ALTER TABLE sales ADD COLUMN shift_id INT NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
