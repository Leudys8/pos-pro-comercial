<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($method === 'GET') {
        $productId = $_GET['product_id'] ?? null;
        if (!$productId) throw new Exception("ID de producto no proporcionado");

        // Listar lotes ordenados por fecha de expiración (FEFO: First Expired, First Out)
        $stmt = $pdo->prepare("SELECT * FROM product_lots WHERE product_id = ? AND quantity > 0 ORDER BY expiration_date ASC");
        $stmt->execute([$productId]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } elseif ($method === 'POST') {
        $productId = $input['product_id'] ?? null;
        $lotNumber = $input['lot_number'] ?? '';
        $quantity = $input['quantity'] ?? 0;
        $expirationDate = $input['expiration_date'] ?? null;

        if (!$productId || empty($lotNumber) || $quantity <= 0) {
            throw new Exception("Datos de lote incompletos");
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO product_lots (product_id, lot_number, quantity, expiration_date) VALUES (?, ?, ?, ?)");
        $stmt->execute([$productId, $lotNumber, $quantity, $expirationDate]);

        // Actualizar stock total del producto
        $stmtStock = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        $stmtStock->execute([$quantity, $productId]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Lote registrado correctamente']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
