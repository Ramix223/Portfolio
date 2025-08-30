<?php
require './php/config1.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['store_id'])) {
    header("Location: log&in.html");
    exit();
}

$product_id = $_GET['id'] ?? 0;

try {
    $stmt = $pdo->prepare("SELECT store_id FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if ($product && $product['store_id'] == $_SESSION['store_id']) {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$product_id]);
        $_SESSION['success'] = "تم حذف المنتج بنجاح";
    } else {
        $_SESSION['error'] = "لا تملك صلاحية حذف هذا المنتج";
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "حدث خطأ أثناء حذف المنتج";
}

header("Location: store_products.php?sid=" . urlencode($_GET['sid']));
exit();
?>