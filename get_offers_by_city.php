<?php
require 'config.php';
header('Content-Type: application/json');

$city = $_GET['city'] ?? '';

if (empty($city)) {
    echo json_encode(['success' => false, 'message' => 'لم يتم تحديد المدينة']);
    exit;
}

$stmt = $pdo->prepare("SELECT o.*, s.name AS store_name, s.logo AS store_logo
                       FROM offers o
                       JOIN stores s ON o.store_id = s.id
                       WHERE s.city = ? AND o.is_active = 1
                       ORDER BY o.created_at DESC");

$stmt->execute([$city]);
$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'data' => $offers]);
