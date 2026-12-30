<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);

$message = '';
$error = '';

// Product categories are created in the Operations Centre.
$categories = $pdo->query('SELECT id, name FROM product_categories ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

// Save an optional product image in the local uploads directory.
function saveProductImage(?array $file, ?string $current = null): ?string {
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $current;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('The product photo could not be uploaded.');
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) throw new RuntimeException('Product photos must not exceed 3 MB.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) throw new RuntimeException('Use a JPG, PNG or WEBP image.');
    $dir = __DIR__ . '/uploads/products';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Could not create the product photo folder.');
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) throw new RuntimeException('Could not save the product photo.');
    if ($current && strpos($current, 'uploads/products/') === 0) {
        $old = __DIR__ . '/' . $current;
        if (is_file($old)) @unlink($old);
    }
    return 'uploads/products/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $buyingPrice = filter_var($_POST['cost_price'] ?? null, FILTER_VALIDATE_FLOAT);
    $sellingPrice = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $expiryDate = trim($_POST['expiry_date'] ?? '');
    $categoryId = ($_POST['category_id'] ?? '') !== '' ? filter_var($_POST['category_id'], FILTER_VALIDATE_INT) : null;
    if ($categoryId === false || ($categoryId !== null && $categoryId < 1)) $categoryId = false;
    if ($categoryId !== null && $categoryId !== false) {
        $categoryCheck = $pdo->prepare('SELECT id FROM product_categories WHERE id = ?');
        $categoryCheck->execute([$categoryId]);
        if (!$categoryCheck->fetchColumn()) $categoryId = false;
    }
    $imagePath = null;
    if ($expiryDate !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $expiryDate);
        if (!$date || $date->format('Y-m-d') !== $expiryDate) { $expiryDate = false; }
    } else { $expiryDate = null; }

    $validPrices = $buyingPrice !== false && $buyingPrice !== null && $buyingPrice >= 0
        && $sellingPrice !== false && $sellingPrice !== null && $sellingPrice >= 0;

    if ($name === '' || $sku === '' || !$validPrices || $expiryDate === false || $categoryId === false) {
        $error = 'Enter valid product details, select an existing category and provide a valid expiry date.';
    } elseif ($action === 'update') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            $error = 'Invalid product selected.';
        } else {
            try {
                $existingQ = $pdo->prepare('SELECT image_path FROM products WHERE id = ?');
                $existingQ->execute([$id]);
                $existing = $existingQ->fetch();
                if (!$existing) throw new RuntimeException('Product not found.');
                $imagePath = saveProductImage($_FILES['product_image'] ?? null, $existing['image_path'] ?? null);
                $stmt = $pdo->prepare('UPDATE products SET name = ?, sku = ?, cost_price = ?, price = ?, expiry_date = ?, image_path = ?, category_id = ? WHERE id = ?');
                $stmt->execute([$name, $sku, $buyingPrice, $sellingPrice, $expiryDate, $imagePath, $categoryId, $id]);
                $message = 'Product details and photo updated successfully.';
            } catch (Throwable $e) {
                $error = $e instanceof RuntimeException ? $e->getMessage() : 'Could not update product. Confirm that the SKU is unique.';
            }
        }
    } else {
        $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
        if ($stock === false || $stock === null || $stock < 0) {
            $error = 'Enter a valid opening stock quantity.';
        } else {
            try {
                $imagePath = saveProductImage($_FILES['product_image'] ?? null);
                $stmt = $pdo->prepare('INSERT INTO products (name, sku, cost_price, price, stock, expiry_date, image_path, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$name, $sku, $buyingPrice, $sellingPrice, $stock, $expiryDate, $imagePath, $categoryId]);
                $message = 'Product added successfully with its details and photo.';
            } catch (Throwable $e) {
                $error = $e instanceof RuntimeException ? $e->getMessage() : 'Could not add product. Confirm that the SKU is unique.';
            }
        }
    }
}

$stockFilter = $_GET['stock'] ?? 'all';
if (!in_array($stockFilter, ['all', 'low', 'out'], true)) $stockFilter = 'all';
$search = trim($_GET['q'] ?? '');
$categoryFilter = $_GET['category'] ?? 'all';
if ($categoryFilter !== 'all' && (!ctype_digit((string)$categoryFilter) || !in_array((int)$categoryFilter, array_map('intval', array_column($categories, 'id')), true))) $categoryFilter = 'all';
$where = [];
$params = [];
if ($stockFilter === 'low') $where[] = 'stock BETWEEN 1 AND 5';
elseif ($stockFilter === 'out') $where[] = 'stock <= 0';
if ($categoryFilter !== 'all') { $where[] = 'p.category_id = ?'; $params[] = (int)$categoryFilter; }
if ($search !== '') {
    $where[] = '(name LIKE ? OR sku LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
$productSql = 'SELECT p.id, p.name, p.sku, p.cost_price, p.price, p.stock, p.expiry_date, p.image_path, p.category_id, c.name AS category_name FROM products p LEFT JOIN product_categories c ON c.id = p.category_id';
if ($where) $productSql .= ' WHERE ' . implode(' AND ', $where);
$productSql .= ' ORDER BY c.name ASC, p.name ASC';
$productStmt = $pdo->prepare($productSql);
$productStmt->execute($params);
$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Products | Pamoja Supermarket</title>
    <link rel="stylesheet" href="style.css?v=20261223-premium">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="Pamoja Supermarket home"><img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo"></a>
    <nav>
        <a href="index.php">Dashboard</a>
        <a class="active" href="products.php">Products</a>
        <a href="restock.php">Restock</a>
        <a href="pos.php">New sale</a>
        <a href="sales.php">Sales</a>
        <a href="analytics.php">Profit &amp; Loss</a>
        <a href="users.php">Staff accounts</a>
        <span class="nav-user"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?> · <?= htmlspecialchars(ucfirst($_SESSION['role'] ?? '')) ?></span>
        <a href="logout.php">Sign out</a>
    </nav>
</header>

<main class="container">
    <section class="welcome">
        <div>
            <p class="eyebrow">INVENTORY MANAGEMENT</p>
            <h1><?= $stockFilter === 'low' ? 'Low-stock products' : ($stockFilter === 'out' ? 'Out-of-stock products' : 'Products') ?></h1>
            <p class="muted"><?= $stockFilter === 'low' ? 'Products with between 1 and 5 units remaining.' : ($stockFilter === 'out' ? 'Products that currently have no stock.' : 'Organise inventory into categories, then manage product prices, photos and expiry dates.') ?></p>
        </div>
        <a class="button secondary" href="pos.php">Open POS</a>
    </section>

    <?php if ($stockFilter !== 'all' || $search !== '' || $categoryFilter !== 'all'): ?><p><a class="text-link" href="products.php">← Clear filters and view all products</a></p><?php endif; ?>
    <?php if ($message): ?><div class="notice success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <section class="panel">
        <div class="panel-heading"><h2>Add new product</h2><a class="text-link" href="operations.php">Manage product categories →</a></div>
        <form method="post" enctype="multipart/form-data" class="product-form product-form-prices">
            <input type="hidden" name="action" value="add">
            <label>Product name<input name="name" required maxlength="150" placeholder="e.g. Maize Flour 2kg"></label>
            <label>SKU / Code<input name="sku" required maxlength="60" placeholder="e.g. SKU101"></label>
            <label>Buying price (KSh)<input name="cost_price" type="number" min="0" step="0.01" required placeholder="0.00"></label>
            <label>Selling price (KSh)<input name="price" type="number" min="0" step="0.01" required placeholder="0.00"></label>
            <label>Opening stock<input name="stock" type="number" min="0" step="1" required placeholder="0"></label>
            <label>Category<select name="category_id"><option value="">Uncategorized</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>"><?= htmlspecialchars($category['name']) ?></option><?php endforeach; ?></select></label>
            <label>Expiry date (optional)<input name="expiry_date" type="date"></label>
            <label>Product photo (JPG, PNG or WEBP)<input name="product_image" type="file" accept="image/jpeg,image/png,image/webp"></label>
            <button class="button" type="submit">Add product</button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-heading"><h2>Product list <span class="muted">(<?= count($products) ?>)</span></h2></div>
        <form method="get" class="product-search-form" role="search">
            <?php if ($stockFilter !== 'all'): ?><input type="hidden" name="stock" value="<?= htmlspecialchars($stockFilter) ?>"><?php endif; ?>
            <label class="search-field">Category<select name="category"><option value="all">All categories</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (string)$categoryFilter === (string)$category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option><?php endforeach; ?></select></label>
            <label class="search-field">Search by product name or SKU<input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="e.g. maize flour or SKU101"></label>
            <button class="button" type="submit">Search products</button>
            <?php if ($search !== ''): ?><a class="button secondary" href="products.php<?= ($stockFilter !== 'all' || $categoryFilter !== 'all') ? '?' . http_build_query(array_filter(['stock' => $stockFilter !== 'all' ? $stockFilter : null, 'category' => $categoryFilter !== 'all' ? $categoryFilter : null])) : '' ?>">Clear search</a><?php endif; ?>
        </form>
        <p class="muted">Assign or change each product category directly in the table. Edit product details, prices, expiry dates and photos, then select Save changes. Photos may be JPG, PNG or WEBP, up to 3 MB. Leave the expiry date blank if it does not apply.</p>
        <div class="table-wrap">
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Product name</th>
                        <th>SKU / Code</th>
                        <th>Category</th>
                        <th>Buying price (KSh)</th>
                        <th>Selling price (KSh)</th>
                        <th>Expiry date</th>
                        <th class="right">Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <form id="product-<?= (int)$p['id'] ?>" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        </form>
                        <td class="product-photo-cell"><?php if (!empty($p['image_path']) && is_file(__DIR__ . '/' . $p['image_path'])): ?><img class="product-thumb" src="<?= htmlspecialchars($p['image_path']) ?>" alt="<?= htmlspecialchars($p['name']) ?> photo"><?php else: ?><span class="photo-placeholder">No photo</span><?php endif; ?><label class="photo-upload-label">Change photo<input form="product-<?= (int)$p['id'] ?>" type="file" name="product_image" accept="image/jpeg,image/png,image/webp"></label></td>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="Product name" name="name" value="<?= htmlspecialchars($p['name']) ?>" required maxlength="150"></td>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="SKU or code" name="sku" value="<?= htmlspecialchars($p['sku']) ?>" required maxlength="60"></td>
                        <td><select form="product-<?= (int)$p['id'] ?>" name="category_id" aria-label="Product category"><option value="" <?= empty($p['category_id']) ? 'selected' : '' ?>>Uncategorized</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)$p['category_id'] === (int)$category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option><?php endforeach; ?></select></td>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="Buying price in KSh" name="cost_price" type="number" min="0" step="0.01" value="<?= htmlspecialchars((string)$p['cost_price']) ?>" required></td>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="Selling price in KSh" name="price" type="number" min="0" step="0.01" value="<?= htmlspecialchars((string)$p['price']) ?>" required></td>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="Product expiry date" name="expiry_date" type="date" value="<?= htmlspecialchars((string)($p['expiry_date'] ?? '')) ?>"></td>
                        <td class="right"><?= (int)$p['stock'] ?></td>
                        <td><button class="button" form="product-<?= (int)$p['id'] ?>" type="submit">Save changes</button></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?><tr><td colspan="9">No products have been added yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
