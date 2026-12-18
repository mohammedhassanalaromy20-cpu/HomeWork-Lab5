<?php
const DB_HOST = '127.0.0.1';   // بدل localhost لتجنب مشاكل socket
const DB_PORT = '3306';        // غيّره إذا كان MySQL عندك على 3307 مثلاً
const DB_NAME = 'shop_db';
const DB_USER = 'root';
const DB_PASS = '';

session_start();

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // للتشخيص فقط: احذف السطر التالي بعد حل المشكلة
    die('تعذر الاتصال بقاعدة البيانات: ' . htmlspecialchars($e->getMessage()));
}
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function is_logged_in() { return isset($_SESSION['user_id']); }
function is_admin() { return is_logged_in() && $_SESSION['role'] === 'admin'; }

function require_login() {
    if (!is_logged_in()) { header('Location: login.php'); exit; }
}
function require_admin() {
    require_login();
    if (!is_admin()) { header('Location: products.php'); exit; }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('طلب غير صالح');
    }
}

// رفع صورة المنتج: يرجع اسم الملف أو null أو يرمي استثناء عند الخطأ
function handle_image_upload($field = 'image') {
    if (empty($_FILES[$field]['name'])) return null;
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) throw new Exception('فشل رفع الصورة');
    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) throw new Exception('حجم الصورة يجب ألا يتجاوز 2MB');

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) throw new Exception('نوع الصورة غير مدعوم (jpg, png, gif, webp)');

    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], __DIR__ . '/uploads/' . $name)) {
        throw new Exception('تعذر حفظ الصورة');
    }
    return $name;
}

function delete_image_file($name) {
    if ($name && preg_match('/^[a-f0-9]+\.(jpg|png|gif|webp)$/', $name)) {
        @unlink(__DIR__ . '/uploads/' . $name);
    }
}
