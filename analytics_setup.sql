USE simple_pos;
SET @has_cost=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='products' AND column_name='cost_price');
SET @sql=IF(@has_cost=0,'ALTER TABLE products ADD COLUMN cost_price DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER price','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Give existing demo products an indicative buying price where none has been entered.
-- The 80% estimate is a placeholder; replace it with actual supplier invoice prices.
UPDATE products SET cost_price = ROUND(price * 0.80, 2) WHERE cost_price = 0 AND price > 0;
SET @has_unit_cost=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='sale_items' AND column_name='unit_cost');
SET @sql=IF(@has_unit_cost=0,'ALTER TABLE sale_items ADD COLUMN unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER unit_price','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
CREATE TABLE IF NOT EXISTS expenses (id INT AUTO_INCREMENT PRIMARY KEY, description VARCHAR(180) NOT NULL, amount DECIMAL(12,2) NOT NULL, expense_date DATE NOT NULL, recorded_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_expenses_user FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL);

-- Inventory restocking history. Run this setup file once after auth_setup.sql.
CREATE TABLE IF NOT EXISTS stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    movement_type ENUM('restock') NOT NULL DEFAULT 'restock',
    quantity INT NOT NULL,
    unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    recorded_by INT NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_stock_movements_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_stock_movements_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);
