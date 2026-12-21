USE simple_pos;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(40) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','cashier') NOT NULL DEFAULT 'cashier',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add cashier_id only if it does not already exist (safe to run more than once).
SET @has_cashier_id = (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'sales' AND column_name = 'cashier_id'
);
SET @sql = IF(@has_cashier_id = 0,
    'ALTER TABLE sales ADD COLUMN cashier_id INT NULL',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add the foreign key only if it does not already exist.
SET @has_cashier_fk = (
    SELECT COUNT(*) FROM information_schema.table_constraints
    WHERE constraint_schema = DATABASE() AND table_name = 'sales'
      AND constraint_name = 'fk_sales_cashier' AND constraint_type = 'FOREIGN KEY'
);
SET @sql = IF(@has_cashier_fk = 0,
    'ALTER TABLE sales ADD CONSTRAINT fk_sales_cashier FOREIGN KEY (cashier_id) REFERENCES users(id)',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Demo accounts. These are inserted only if the usernames do not already exist.
-- Change the passwords immediately after first login.
INSERT IGNORE INTO users (full_name, username, password_hash, role) VALUES
('POS Administrator', 'admin', '$2y$12$AT3h2ALtVc68PCzSXhOwZ.OmfH43Dl3vqOUSgmleZu2i.PaoW9MSu', 'admin'),
('POS Cashier', 'cashier', '$2y$12$Ws/WOd9MowdbcU667fWTPu7dofSQuI6JONZVbn2gjlL7btbWMM3oW', 'cashier');
