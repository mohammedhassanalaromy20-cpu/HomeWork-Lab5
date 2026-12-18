<?php
require 'config.php';

if (is_logged_in()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        // admin -> لوحة التحكم | enduser -> واجهة المنتجات فقط
        header('Location: ' . ($user['role'] === 'admin' ? 'dashboard.php' : 'products.php'));
        exit;
    }
    $error = 'اسم المستخدم أو كلمة السر غير صحيحة';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container" style="max-width:420px">
    <div class="card">
        <h2>تسجيل الدخول</h2>
        <?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <label>اسم المستخدم</label>
            <input type="text" name="username" required autofocus>
            <label>كلمة السر</label>
            <input type="password" name="password" required>
            <button class="btn" type="submit">دخول</button>
        </form>
    </div>
</div>
</body>
</html>
