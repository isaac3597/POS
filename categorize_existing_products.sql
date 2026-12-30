-- Categorise existing POS products using their names and seeded SKU codes.
-- Safe to run more than once. Existing non-empty category assignments are preserved.
USE simple_pos;

CREATE TABLE IF NOT EXISTS product_categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, description VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO product_categories(name, description) VALUES ('Food & Groceries','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Beverages','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Dairy & Eggs','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Bakery','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Cooking & Baking','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Snacks & Confectionery','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Canned & Packaged Foods','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Personal Care','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Cleaning & Laundry','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Paper & Tissue','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Baby Products','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Electrical & Electronics','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Stationery & Office','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Household Items','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Kitchenware','Automatically assigned supermarket product category.');
INSERT IGNORE INTO product_categories(name, description) VALUES ('Accessories','Automatically assigned supermarket product category.');

UPDATE products p
JOIN product_categories c ON c.name = CASE
  WHEN p.sku BETWEEN 'KE001' AND 'KE011' THEN 'Food & Groceries'
  WHEN p.sku BETWEEN 'KE012' AND 'KE014' THEN 'Beverages'
  WHEN p.sku BETWEEN 'KE015' AND 'KE017' OR p.sku='KE020' THEN 'Dairy & Eggs'
  WHEN p.sku BETWEEN 'KE018' AND 'KE019' THEN 'Bakery'
  WHEN p.sku BETWEEN 'KE021' AND 'KE032' THEN 'Cooking & Baking'
  WHEN p.sku BETWEEN 'KE033' AND 'KE034' OR p.sku IN ('KE041','KE042') THEN 'Snacks & Confectionery'
  WHEN p.sku BETWEEN 'KE035' AND 'KE040' THEN 'Beverages'
  WHEN p.sku BETWEEN 'KE043' AND 'KE045' THEN 'Food & Groceries'
  WHEN p.sku BETWEEN 'KE046' AND 'KE050' THEN 'Canned & Packaged Foods'
  WHEN p.sku IN ('KE051','KE061','KE062','KE063','KE064','KE065','KE066','KE067','KE068','KE072') THEN 'Personal Care'
  WHEN p.sku BETWEEN 'KE052' AND 'KE057' THEN 'Cleaning & Laundry'
  WHEN p.sku BETWEEN 'KE058' AND 'KE060' THEN 'Paper & Tissue'
  WHEN p.sku BETWEEN 'KE069' AND 'KE071' THEN 'Baby Products'
  WHEN p.sku BETWEEN 'KE073' AND 'KE082' THEN 'Electrical & Electronics'
  WHEN p.sku BETWEEN 'KE083' AND 'KE090' THEN 'Stationery & Office'
  WHEN p.sku='KE091' OR p.sku BETWEEN 'KE092' AND 'KE096' THEN 'Household Items'
  WHEN p.sku BETWEEN 'KE097' AND 'KE099' THEN 'Kitchenware'
  WHEN p.sku='KE100' THEN 'Accessories'
  WHEN LOWER(p.name) REGEXP 'milk|mala|yoghurt|yogurt|cheese|egg' THEN 'Dairy & Eggs'
  WHEN LOWER(p.name) REGEXP 'bread|bun|cake|mandazi|pastry' THEN 'Bakery'
  WHEN LOWER(p.name) REGEXP 'soda|juice|water|drink|tea|coffee' THEN 'Beverages'
  WHEN LOWER(p.name) REGEXP 'soap|detergent|washing|bleach|cleaner|dishwash|mop|broom' THEN 'Cleaning & Laundry'
  WHEN LOWER(p.name) REGEXP 'diaper|nappy|baby|infant|wipes' THEN 'Baby Products'
  WHEN LOWER(p.name) REGEXP 'tooth|shampoo|lotion|jelly|sanitary|sponge|conditioner' THEN 'Personal Care'
  WHEN LOWER(p.name) REGEXP 'paper|pen|pencil|book|marker|manila|tape|stationery' THEN 'Stationery & Office'
  WHEN LOWER(p.name) REGEXP 'bulb|cable|battery|charger|usb|earphone|phone|electronic' THEN 'Electrical & Electronics'
  WHEN LOWER(p.name) REGEXP 'tin|canned|sardine|tuna|beans' THEN 'Canned & Packaged Foods'
  WHEN LOWER(p.name) REGEXP 'bucket|dustbin|basket|umbrella' THEN 'Household Items'
  WHEN LOWER(p.name) REGEXP 'sufuria|pan|pot|bottle|kitchen' THEN 'Kitchenware'
  WHEN LOWER(p.name) REGEXP 'biscuit|crisp|snack|groundnut|sweet|chocolate|confection' THEN 'Snacks & Confectionery'
  WHEN LOWER(p.name) REGEXP 'oil|margarine|blue band|butter|flour|sugar|salt|rice|maize|wheat|spaghetti|macaroni|noodle|jam|sauce|paste|baking|cocoa' THEN 'Food & Groceries'
  ELSE 'Household Items' END
SET p.category_id = c.id
WHERE p.category_id IS NULL;
