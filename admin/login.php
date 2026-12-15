<?php
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (isAdmin()) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Please enter both admin email and password.';
        } else {
            // Strictly check for role = 'admin'
            $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? AND role = "admin" LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$admin['id'];
                $_SESSION['user_name'] = $admin['name'];
                $_SESSION['user_email'] = $admin['email'];
                $_SESSION['user_role'] = 'admin';

                setFlash('success', 'Welcome to the UrbanCart Admin Dashboard.');
                redirect('index.php');
            } else {
                $error = 'Invalid admin credentials.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | UrbanCart</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body style="background:#0f2440;justify-content:center;padding:20px;">
    <div class="auth-wrapper" style="margin:auto;width:100%;">
        <div style="margin-bottom:14px;">
            <span class="badge badge-info">Administrator Access</span>
        </div>
        <h1>UrbanCart Admin</h1>
        <p class="auth-subtitle">Sign in with your administrator account to manage the store.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" style="margin-top:0;margin-bottom:16px;">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="form-group">
                <label for="email">Admin Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Login to Dashboard</button>
        </form>

        <p class="auth-footer">
            <a href="../index.php">&larr; Back to UrbanCart Storefront</a>
        </p>

        <div class="demo-box">
            <strong>Demo Admin Account:</strong><br>
            Email: <code>admin@urbancart.com</code> | Password: <code>password</code>
        </div>
    </div>
</body>
</html>
