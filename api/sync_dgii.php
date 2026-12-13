<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/services/DgiiService.php';

$pdo = Database::getConnection();
$businessId = $_GET['business_id'] ?? 1;

try {
    $result = DgiiService::processQueue($pdo, (int)$businessId);
    echo json_encode([
        'success' => true,
        'message' => 'Sincronización e-CF DGII ejecutada correctamente',
        'result' => $result
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
