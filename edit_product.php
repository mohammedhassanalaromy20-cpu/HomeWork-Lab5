<?php
require 'config.php';
require_admin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { header('Location: products.php'); exit; }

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

        $remaining = $price - $coupon;
        $newImage = handle_image_upload('image');

        if ($newImage) {
            $upd = $pdo->prepare('UPDATE products SET name=?, price=?, coupon=?, remaining=?, image=? WHERE id=?');
            $upd->execute([$name, $price, $coupon, $remaining, $newImage, $id]);
            delete_image_file($product['image']);
        } else {
            $upd = $pdo->prepare('UPDATE products SET name=?, price=?, coupon=?, remaining=? WHERE id=?');
            $upd->execute([$name, $price, $coupon, $remaining, $id]);
        }

        // بعد الضغط على تحديث يتم تحديث البيانات في واجهة المنتجات
        header('Location: products.php?msg=updated');
        exit;
    } catch (Exception $ex) {
        $error = $ex->getMessage();
        $product['name'] = $name; $product['price'] = $price; $product['coupon'] = $coupon;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تعديل المنتج</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container" style="max-width:520px">
    <div class="card">
        <h2>تعديل المنتج</h2>
        <?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">

            <label>اسم المنتج</label>
            <input type="text" name="name" value="<?= e($product['name']) ?>" required>

            <label>سعر المنتج</label>
            <input type="number" step="0.01" min="0" name="price" id="price" value="<?= e($product['price']) ?>" required>

            <label>كوبون الخصم</label>
            <input type="number" step="0.01" min="0" name="coupon" id="coupon" value="<?= e($product['coupon']) ?>" required>

            <label>المبلغ المتبقي</label>
            <input type="text" id="remaining" readonly>

            <label>صورة المنتج</label>
            <?php if ($product['image']): ?>
                <img src="uploads/<?= e($product['image']) ?>" alt="" style="width:90px;border-radius:6px;display:block;margin-bottom:8px">
            <?php endif; ?>
            <input type="file" name="image" accept="image/*">
            <small>اتركه فارغاً للإبقاء على الصورة الحالية</small><br>

            <button class="btn" type="submit">تحديث</button>
            <a class="btn btn-gray" href="products.php">رجوع</a>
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
