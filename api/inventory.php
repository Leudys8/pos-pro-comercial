<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($method === 'GET') {
        $businessId = $_GET['business_id'] ?? 1;
        $stmt = $pdo->prepare("
            SELECT im.*, p.name as product_name, p.barcode, u.name as user_name
            FROM inventory_movements im
            LEFT JOIN products p ON im.product_id = p.id
            LEFT JOIN users u ON im.user_id = u.id
            WHERE im.business_id = ?
            ORDER BY im.id DESC LIMIT 100
        ");
        $stmt->execute([$businessId]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } elseif ($method === 'POST') {
        $businessId = $input['business_id'] ?? 1;
        $productId = $input['product_id'] ?? null;
        $userId = $input['user_id'] ?? 1;
        $type = $input['type'] ?? 'adjustment'; // in, out, adjustment, transfer
        $quantity = $input['quantity'] ?? 0;
        $reason = $input['reason'] ?? 'Ajuste manual de inventario';

        if (!$productId || $quantity == 0) {
            throw new Exception("Producto y cantidad son obligatorios");
        }

        $pdo->beginTransaction();

        // Obtener stock actual
        $stmtProd = $pdo->prepare("SELECT stock FROM products WHERE id = ? FOR UPDATE");
        $stmtProd->execute([$productId]);
        $prod = $stmtProd->fetch();

        if (!$prod) throw new Exception("Producto no encontrado");

        $previousStock = $prod['stock'];
        $newStock = $previousStock;

        if ($type === 'in') {
            $newStock += $quantity;
        } elseif ($type === 'out') {
            if ($previousStock < $quantity) throw new Exception("Stock insuficiente para salida");
            $newStock -= $quantity;
        } elseif ($type === 'adjustment') {
            $newStock = $quantity; // Ajuste directo a nuevo stock
            $quantity = abs($newStock - $previousStock);
        }

        // Actualizar stock
        $stmtUpd = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
        $stmtUpd->execute([$newStock, $productId]);

        // Registrar en Kardex
        $stmtMov = $pdo->prepare("
            INSERT INTO inventory_movements (business_id, product_id, user_id, type, quantity, previous_stock, new_stock, reason)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtMov->execute([$businessId, $productId, $userId, $type, $quantity, $previousStock, $newStock, $reason]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Movimiento de inventario registrado correctamente', 'new_stock' => $newStock]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
