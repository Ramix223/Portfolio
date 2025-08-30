<?php
require './php/config1.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'معرف العرض مطلوب']);
    exit();
}

$offer_id = $_GET['id'];

try {
    $query = "SELECT 
                offers.*, 
                stores.name as store_name,
                stores.logo as store_logo
              FROM offers
              JOIN stores ON offers.store_id = stores.id
              WHERE offers.id = ?";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$offer_id]);
    $offer = $stmt->fetch();

    if (!$offer) {
        echo json_encode(['error' => 'العرض غير موجود']);
        exit();
    }

    $days_left = floor((strtotime($offer['end_date']) - time()) / (60 * 60 * 24));
    $offer_duration = $offer['offer_days'] ?? 7;
    $progress = min(100, (1 - ($days_left / $offer_duration)) * 100);

    $offer['days_left'] = $days_left;
    $offer['progress'] = $progress;

    echo json_encode($offer);

} catch (PDOException $e) {
    echo json_encode(['error' => 'حدث خطأ في قاعدة البيانات: ' . $e->getMessage()]);
}
?>