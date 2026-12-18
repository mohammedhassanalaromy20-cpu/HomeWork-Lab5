<?php
require 'config.php';
require_admin();

$error = $ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'add';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            $error = 'لا يمكنك حذف حسابك الحالي';
        } else {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            $ok = 'تم حذف المستخدم';
        }
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'يرجى تعبئة اسم المستخدم وكلمة السر';
        } elseif (!in_array($role, ['admin', 'enduser'], true)) {
            $error = 'نوع الحساب غير صحيح';
        } elseif (strlen($password) < 6) {
            $error = 'كلمة السر يجب ألا تقل عن 6 أحرف';
        } else {
            $chk = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $chk->execute([$username]);
            if ($chk->fetch()) {
                $error = 'اسم المستخدم موجود مسبقاً';
            } else {
                $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)')
                    ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
                $ok = 'تم إنشاء الحساب بنجاح';
            }
        }
    }
}

$users = $pdo->query('SELECT id, username, role FROM users ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إدارة المستخدمين</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container" style="max-width:600px">
    <div class="card">
        <h2>إدارة المستخدمين</h2>
        <?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?>
        <?php if ($ok): ?><div class="msg ok"><?= e($ok) ?></div><?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">

            <label>اسم المستخدم</label>
            <input type="text" name="username" required>

            <label>كلمة السر</label>
            <input type="password" name="password" required minlength="6">

            <label>نوع الحساب</label>
            <select name="role">
                <option value="admin">admin</option>
                <option value="enduser" selected>enduser</option>
            </select>

            <button class="btn" type="submit">حفظ</button>
            <a class="btn btn-gray" href="dashboard.php">رجوع</a>
        </form>

        <h2 style="margin-top:30px">قائمة المستخدمين</h2>
        <table>
            <thead><tr><th>اسم المستخدم</th><th>نوع الحساب</th><th>إجراء</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['username']) ?></td>
                    <td><?= e($u['role']) ?></td>
                    <td>
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form class="inline" method="post" onsubmit="return confirm('حذف هذا المستخدم؟')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button class="btn btn-danger" type="submit">حذف</button>
                        </form>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
