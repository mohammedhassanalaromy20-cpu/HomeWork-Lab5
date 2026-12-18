<?php
require 'config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);

    $stmt = $pdo->prepare('SELECT image FROM products WHERE id = ?');
    $stmt->execute([$id]);
    if ($p = $stmt->fetch()) {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        delete_image_file($p['image']);
    }
}
header('Location: products.php?msg=deleted');
exit;
