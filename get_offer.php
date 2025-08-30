<?php
require 'config.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$offer_id = $_GET['id'] ?? 0;

try {
    if (empty($offer_id)) {
        throw new Exception('معرف العرض غير صالح');
    }
    
   $stmt = $pdo->prepare("
    SELECT o.*, s.name as store_name, s.logo as store_logo, s.location as store_location 
    FROM offers o
    JOIN stores s ON o.store_id = s.id
    WHERE o.id = ?
");

    
    if (!$stmt->execute([$offer_id])) {
        throw new Exception('خطأ في تنفيذ استعلام العرض');
    }
    
    $offer = $stmt->fetch();
    
    if (!$offer) {
        throw new Exception('العرض غير موجود');
    }
    
    if (!isset($offer['original_price']) || !isset($offer['discounted_price'])) {
        throw new Exception('بيانات السعر غير مكتملة');
    }
    
    $offer['original_price'] = (float)$offer['original_price'];
    $offer['discounted_price'] = (float)$offer['discounted_price'];
    
    echo json_encode([
        'success' => true,
        'data' => $offer
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>