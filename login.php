<?php
require_once 'config.php';
require_once 'auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, full_name, username, password_hash, role, is_active FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header('Location: index.php');
        exit;
    }
    $error = 'Incorrect username or password, or this account is inactive.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in | Pamoja Supermarket</title><link rel="stylesheet" href="style.css?v=20261223-premium">
</head>
<body class="auth-page">
<main class="auth-card">
    <a class="brand auth-brand" href="login.php" aria-label="Pamoja Supermarket"><img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo"></a>
    <p class="eyebrow">SECURE ACCESS</p>
    <h1>Welcome back</h1>
    <p class="muted">Sign in using your administrator or cashier account.</p>
    <?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
        <label>Username<input name="username" autocomplete="username" required autofocus></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="button full" type="submit">Sign in</button>
    </form>
    <p class="auth-note">Only authorised staff can access the POS.</p>
</main>
</body>
</html>
