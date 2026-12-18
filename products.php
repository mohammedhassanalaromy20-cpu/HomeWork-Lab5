<?php
require 'config.php';
require_login();

$products = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
$messages = [
    'added'   => 'تمت إضافة المنتج بنجاح',
    'updated' => 'تم تحديث المنتج بنجاح',
    'deleted' => 'تم حذف المنتج',
];
$msg = $messages[$_GET['msg'] ?? ''] ?? '';
$admin = is_admin();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>المنتجات</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="card">
        <div class="topbar">
            <h2 style="margin:0">واجهة المنتجات</h2>
            <div>
                <?php if ($admin): ?>
                    <a class="btn btn-gray" style="margin-top:0" href="dashboard.php">لوحة التحكم</a>
                <?php endif; ?>
                <a class="btn btn-danger" href="logout.php">تسجيل خروج</a>
            </div>
        </div>

        <?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>

        <table>
            <thead>
            <tr>
                <th>صورة المنتج</th>
                <th>اسم المنتج</th>
                <th>سعر المنتج</th>
                <th>كوبون الخصم</th>
                <th>المبلغ المتبقي</th>
                <?php if ($admin): ?><th>الإجراءات</th><?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php if (!$products): ?>
                <tr><td colspan="<?= $admin ? 6 : 5 ?>">لا توجد منتجات</td></tr>
            <?php endif; ?>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <?php if ($p['image']): ?>
                            <img src="uploads/<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>">
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td><?= e($p['name']) ?></td>
                    <td><?= e(rtrim(rtrim($p['price'], '0'), '.')) ?></td>
                    <td><?= e(rtrim(rtrim($p['coupon'], '0'), '.')) ?></td>
                    <td><?= e(rtrim(rtrim($p['remaining'], '0'), '.') ?: '0') ?></td>
                    <?php if ($admin): ?>
                    <td>
                        <a class="btn btn-edit" href="edit_product.php?id=<?= (int)$p['id'] ?>">تعديل</a>
                        <form class="inline" method="post" action="delete_product.php"
                              onsubmit="return confirm('هل تريد حذف هذا المنتج؟')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button class="btn btn-danger" type="submit">حذف</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
