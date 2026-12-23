<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'cashier';

    if ($fullName === '' || !preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username) || strlen($password) < 8 || !in_array($role, ['admin','cashier'], true)) {
        $error = 'Enter a name, a username (3–40 letters/numbers/._-), a password of at least 8 characters, and a valid role.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (full_name, username, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$fullName, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
            $message = 'User account created successfully.';
        } catch (PDOException $e) {
            $error = 'That username is already in use, or the account could not be created.';
        }
    }
}
$users = $pdo->query('SELECT id, full_name, username, role, is_active, created_at FROM users ORDER BY id')->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Staff accounts | Pamoja Supermarket</title><link rel="stylesheet" href="style.css?v=20261223-premium"></head><body>
<header class="topbar"><a class="brand" href="index.php" aria-label="Pamoja Supermarket home"><img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo"></a><nav><a href="index.php">Dashboard</a><a href="products.php">Products</a><a href="pos.php">New sale</a><a href="sales.php">Sales</a><a class="active" href="users.php">Staff accounts</a><a href="logout.php">Sign out</a></nav></header>
<main class="container"><section class="welcome"><div><p class="eyebrow">ADMINISTRATION</p><h1>Staff accounts</h1><p class="muted">Create administrator and cashier login accounts.</p></div></section>
<?php if ($message): ?><div class="notice success"><?= htmlspecialchars($message) ?></div><?php endif; ?><?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<section class="panel"><h2>Create staff account</h2><form method="post" class="staff-form"><label>Full name<input name="full_name" maxlength="120" required></label><label>Username<input name="username" minlength="3" maxlength="40" pattern="[A-Za-z0-9_.-]+" required></label><label>Temporary password<input type="password" name="password" minlength="8" required></label><label>Role<select name="role"><option value="cashier">Cashier</option><option value="admin">Administrator</option></select></label><button class="button" type="submit">Create account</button></form></section>
<section class="panel"><h2>Existing accounts</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th></tr></thead><tbody><?php foreach ($users as $u): ?><tr><td><?= htmlspecialchars($u['full_name']) ?></td><td><?= htmlspecialchars($u['username']) ?></td><td><?= htmlspecialchars(ucfirst($u['role'])) ?></td><td><?= (int)$u['is_active'] ? 'Active' : 'Inactive' ?></td></tr><?php endforeach; ?></tbody></table></div></section>
</main></body></html>
