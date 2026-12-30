<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Your session token expired. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? 'create';
        $id = (int)($_POST['user_id'] ?? 0);
        try {
            if ($action === 'create') {
                $fullName = trim($_POST['full_name'] ?? '');
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'cashier';
                if ($fullName === '' || !preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username) || strlen($password) < 8 || !in_array($role, ['admin','cashier'], true)) {
                    throw new RuntimeException('Enter a name, valid username, password of at least 8 characters and valid role.');
                }
                $stmt = $pdo->prepare('INSERT INTO users (full_name, username, password_hash, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$fullName, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
                $message = 'Staff account created successfully.';
            } elseif ($action === 'edit') {
                $fullName = trim($_POST['full_name'] ?? '');
                $username = trim($_POST['username'] ?? '');
                $role = $_POST['role'] ?? '';
                if ($id < 1 || $fullName === '' || !preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username) || !in_array($role, ['admin','cashier'], true)) {
                    throw new RuntimeException('Check the staff name, username and role.');
                }
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, username = ?, role = ? WHERE id = ?');
                $stmt->execute([$fullName, $username, $role, $id]);
                $message = 'Staff account details updated.';
            } elseif ($action === 'toggle') {
                if ($id < 1) throw new RuntimeException('Invalid staff account.');
                if ($id === (int)$_SESSION['user_id']) throw new RuntimeException('You cannot deactivate your own account.');
                $stmt = $pdo->prepare('SELECT role, is_active FROM users WHERE id = ?');
                $stmt->execute([$id]);
                $target = $stmt->fetch();
                if (!$target) throw new RuntimeException('Staff account not found.');
                $newStatus = (int)!((int)$target['is_active']);
                if (!$newStatus && $target['role'] === 'admin') {
                    $activeAdmins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
                    if ($activeAdmins <= 1) throw new RuntimeException('The last active administrator cannot be deactivated.');
                }
                $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
                $stmt->execute([$newStatus, $id]);
                $message = $newStatus ? 'Staff account activated.' : 'Staff account deactivated.';
            } elseif ($action === 'reset_password') {
                $password = $_POST['new_password'] ?? '';
                if ($id < 1 || strlen($password) < 8) throw new RuntimeException('Enter a new password of at least 8 characters.');
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                $message = 'Staff password reset successfully.';
            } else {
                throw new RuntimeException('Unknown action requested.');
            }
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            $error = 'The account could not be saved. Check that the username is unique.';
        }
    }
}
$users = $pdo->query('SELECT id, full_name, username, role, is_active, created_at FROM users ORDER BY full_name')->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Staff accounts | Pamoja Supermarket</title><link rel="stylesheet" href="style.css?v=20261230-staff-actions"><style>
.staff-actions{display:flex;gap:7px;flex-wrap:wrap;align-items:center}.staff-actions form{display:inline-flex;margin:0}.staff-actions .button{padding:8px 11px;font-size:12px}.staff-edit{margin-top:10px;padding:13px;background:#f7faf9;border:1px solid #e2ece7;border-radius:9px}.staff-edit form{display:grid;grid-template-columns:repeat(3,minmax(130px,1fr));gap:10px;align-items:end}.staff-edit .password-row{grid-column:1/-1}.staff-edit summary{cursor:pointer;color:#087a55;font-weight:700;font-size:13px}.staff-status{display:inline-block;padding:4px 9px;border-radius:20px;font-size:12px;font-weight:700}.staff-status.active{background:#dcfce7;color:#166534}.staff-status.inactive{background:#fee2e2;color:#991b1b}@media(max-width:700px){.staff-edit form{grid-template-columns:1fr}.staff-edit .password-row{grid-column:auto}}
</style></head><body>
<header class="topbar"><a class="brand" href="index.php" aria-label="Pamoja Supermarket home"><img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo"></a><nav><a href="index.php">Dashboard</a><a href="products.php">Products</a><a href="pos.php">New sale</a><a href="sales.php">Sales</a><a class="active" href="users.php">Staff accounts</a><a href="logout.php">Sign out</a></nav></header>
<main class="container"><section class="welcome"><div><p class="eyebrow">ADMINISTRATION</p><h1>Staff accounts</h1><p class="muted">Create, edit and manage administrator and cashier login accounts.</p></div></section>
<?php if ($message): ?><div class="notice success"><?= htmlspecialchars($message) ?></div><?php endif; ?><?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<section class="panel"><h2>Create staff account</h2><form method="post" class="staff-form"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="create"><label>Full name<input name="full_name" maxlength="120" required></label><label>Username<input name="username" minlength="3" maxlength="40" pattern="[A-Za-z0-9_.-]+" required></label><label>Temporary password<input type="password" name="password" minlength="8" required></label><label>Role<select name="role"><option value="cashier">Cashier</option><option value="admin">Administrator</option></select></label><button class="button" type="submit">Create account</button></form></section>
<section class="panel"><h2>Existing accounts</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr><td><?= htmlspecialchars($u['full_name']) ?></td><td><?= htmlspecialchars($u['username']) ?></td><td><?= htmlspecialchars(ucfirst($u['role'])) ?></td><td><span class="staff-status <?= (int)$u['is_active'] ? 'active' : 'inactive' ?>"><?= (int)$u['is_active'] ? 'Active' : 'Inactive' ?></span></td><td><div class="staff-actions"><details><summary class="button secondary">Edit</summary><div class="staff-edit"><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="edit"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><label>Full name<input name="full_name" maxlength="120" value="<?= htmlspecialchars($u['full_name']) ?>" required></label><label>Username<input name="username" minlength="3" maxlength="40" pattern="[A-Za-z0-9_.-]+" value="<?= htmlspecialchars($u['username']) ?>" required></label><label>Role<select name="role"><option value="cashier" <?= $u['role']==='cashier'?'selected':'' ?>>Cashier</option><option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>Administrator</option></select></label><button class="button" type="submit">Save changes</button></form></div></details>
<form method="post" onsubmit="return confirm('<?= (int)$u['is_active'] ? 'Deactivate' : 'Activate' ?> this staff account?');"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="button <?= (int)$u['is_active'] ? 'danger-button' : 'secondary' ?>" type="submit" <?= (int)$u['id']===(int)$_SESSION['user_id']?'disabled title="You cannot deactivate your own account"':'' ?>><?= (int)$u['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
<details><summary class="button secondary">Reset password</summary><div class="staff-edit"><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><label class="password-row">New password (minimum 8 characters)<input type="password" name="new_password" minlength="8" required></label><button class="button" type="submit">Update password</button></form></div></details></div></td></tr><?php endforeach; ?>
<?php if (!$users): ?><tr><td colspan="5">No staff accounts found.</td></tr><?php endif; ?></tbody></table></div></section></main></body></html>
