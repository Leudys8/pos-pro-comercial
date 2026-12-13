<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($method === 'GET') {
        $businessId = $_GET['business_id'] ?? 1;
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE business_id = ? ORDER BY business_name ASC");
        $stmt->execute([$businessId]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } elseif ($method === 'POST') {
        $businessId = $input['business_id'] ?? 1;
        $businessName = trim($input['business_name'] ?? '');
        $rncCedula = trim($input['rnc_cedula'] ?? '');
        $type = $input['type'] ?? 'rnc';
        $email = trim($input['email'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $address = trim($input['address'] ?? '');
        $creditLimit = $input['credit_limit'] ?? 0.00;

        if (empty($businessName) || empty($rncCedula)) {
            throw new Exception("Razón Social y RNC/Cédula son obligatorios");
        }

        $stmt = $pdo->prepare("
            INSERT INTO customers (business_id, business_name, rnc_cedula, type, email, phone, address, credit_limit)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$businessId, $businessName, $rncCedula, $type, $email, $phone, $address, $creditLimit]);

        echo json_encode(['success' => true, 'message' => 'Cliente registrado correctamente', 'id' => $pdo->lastInsertId()]);
    } elseif ($method === 'PUT') {
        $id = $input['id'] ?? null;
        if (!$id) throw new Exception("ID de cliente no proporcionado");

        $businessName = trim($input['business_name'] ?? '');
        $rncCedula = trim($input['rnc_cedula'] ?? '');
        $type = $input['type'] ?? 'rnc';
        $email = trim($input['email'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $address = trim($input['address'] ?? '');
        $creditLimit = $input['credit_limit'] ?? 0.00;

        $stmt = $pdo->prepare("
            UPDATE customers
            SET business_name = ?, rnc_cedula = ?, type = ?, email = ?, phone = ?, address = ?, credit_limit = ?
            WHERE id = ?
        ");
        $stmt->execute([$businessName, $rncCedula, $type, $email, $phone, $address, $creditLimit, $id]);

        echo json_encode(['success' => true, 'message' => 'Cliente actualizado correctamente']);
    } elseif ($method === 'DELETE') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception("ID de cliente no proporcionado");

        // 1. Prohibir eliminar el cliente por defecto "Consumidor Final" (ID: 1)
        if ((int)$id === 1) {
            throw new Exception("No se puede eliminar el cliente 'Consumidor Final' por defecto.");
        }

        // 2. Verificar si el cliente tiene ventas registradas en el historial
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE customer_id = ?");
        $stmtCheck->execute([$id]);
        $salesCount = $stmtCheck->fetchColumn();

        if ($salesCount > 0) {
            throw new Exception("No se puede eliminar este cliente porque tiene {$salesCount} venta(s) registrada(s) en el historial de facturación. Puedes editar sus datos en su lugar.");
        }

        $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Cliente eliminado correctamente']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
