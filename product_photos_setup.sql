USE simple_pos;

-- Adds an optional image path for each product. Safe to run once.
ALTER TABLE products ADD COLUMN image_path VARCHAR(255) NULL AFTER expiry_date;
