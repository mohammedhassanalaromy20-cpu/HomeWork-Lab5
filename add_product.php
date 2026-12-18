<?php
require 'config.php';
require_admin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name   = trim($_POST['name'] ?? '');
    $price  = $_POST['price'] ?? '';
    $coupon = $_POST['coupon'] ?? '';

    try {
        if ($name === '' || !is_numeric($price) || !is_numeric($coupon)) {
            throw new Exception('يرجى تعبئة الاسم والسعر والكوبون بقيم صحيحة');
        }
        if ($price < 0 || $coupon < 0) throw new Exception('القيم يجب أن تكون موجبة');
        if ($coupon > $price) throw new Exception('كوبون الخصم لا يمكن أن يكون أكبر من السعر');

        $remaining = $price - $coupon;   // المبلغ المتبقي = السعر - الكوبون
        $image = handle_image_upload('image');

        $stmt = $pdo->prepare('INSERT INTO products (name, price, coupon, remaining, image) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $price, $coupon, $remaining, $image]);

        // بعد الحفظ تُرسل البيانات إلى واجهة المنتجات
        header('Location: products.php?msg=added');
        exit;
    } catch (Exception $ex) {
        $error = $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إضافة منتج</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container" style="max-width:520px">
    <div class="card">
        <h2>إضافة منتج</h2>
        <?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <label>اسم المنتج</label>
            <input type="text" name="name" value="<?= e($_POST['name'] ?? '') ?>" required>

            <label>سعر المنتج</label>
            <input type="number" step="0.01" min="0" name="price" id="price" value="<?= e($_POST['price'] ?? '') ?>" required>

            <label>كوبون الخصم</label>
            <input type="number" step="0.01" min="0" name="coupon" id="coupon" value="<?= e($_POST['coupon'] ?? '0') ?>" required>

            <label>المبلغ المتبقي</label>
            <input type="text" id="remaining" readonly>

            <label>صورة المنتج</label>
            <input type="file" name="image" accept="image/*">

            <button class="btn" type="submit">حفظ</button>
            <a class="btn btn-gray" href="dashboard.php">رجوع</a>
        </form>
    </div>
</div>
<script>
const p = document.getElementById('price'), c = document.getElementById('coupon'), r = document.getElementById('remaining');
function calc() { r.value = Math.max(0, (parseFloat(p.value) || 0) - (parseFloat(c.value) || 0)).toFixed(2); }
p.addEventListener('input', calc); c.addEventListener('input', calc); calc();
</script>
</body>
</html>
