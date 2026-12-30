USE simple_pos;
CREATE TABLE IF NOT EXISTS expiry_removals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    batch_id INT NULL,
    product_name VARCHAR(150) NOT NULL,
    sku VARCHAR(80) NOT NULL,
    quantity_removed INT NOT NULL,
    expiry_date DATE NULL,
    unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    reason VARCHAR(255) NOT NULL,
    removed_by INT NULL,
    removed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_expiry_removed_at (removed_at),
    INDEX idx_expiry_product (product_id),
    CONSTRAINT fk_expiry_removal_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    CONSTRAINT fk_expiry_removal_user FOREIGN KEY (removed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
