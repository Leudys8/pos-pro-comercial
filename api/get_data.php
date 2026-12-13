<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';

$action = $_GET['action'] ?? '';

try {
    if ($action === 'products') {
        $stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.name ASC");
        $products = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $products]);
    } elseif ($action === 'customers') {
        $stmt = $pdo->query("SELECT * FROM customers ORDER BY business_name ASC");
        $customers = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $customers]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
