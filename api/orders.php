<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($method === 'GET') {
        $businessId = (int)($_GET['business_id'] ?? 1);
        $includePaid = (int)($_GET['include_paid'] ?? 0);

        $statusFilter = $includePaid === 1
            ? "o.status IN ('pending', 'preparing', 'ready', 'paid')"
            : "o.status IN ('pending', 'preparing', 'ready')";

        $orderDir = $action === 'kitchen' ? 'ASC' : 'DESC';

        $stmt = $pdo->prepare("
            SELECT o.*, u.name as waiter_name
            FROM kitchen_orders o
            LEFT JOIN users u ON o.user_id = u.id
            WHERE o.business_id = ? AND {$statusFilter}
            ORDER BY o.id {$orderDir}
        ");
        $stmt->execute([$businessId]);
        $orders = $stmt->fetchAll();

        if (!empty($orders)) {
            $orderIds = array_column($orders, 'id');
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $stmtItems = $pdo->prepare("SELECT * FROM kitchen_order_items WHERE order_id IN ({$placeholders}) ORDER BY id ASC");
            $stmtItems->execute($orderIds);
            $allItems = $stmtItems->fetchAll();

            $itemsByOrder = [];
            foreach ($allItems as $it) {
                $itemsByOrder[$it['order_id']][] = $it;
            }
            foreach ($orders as &$ord) {
                $ord['items'] = $itemsByOrder[$ord['id']] ?? [];
            }
            unset($ord);
        }

        echo json_encode(['success' => true, 'data' => $orders]);
    } elseif ($method === 'POST') {
        $businessId = (int)($input['business_id'] ?? 1);
        $userId = (int)($input['user_id'] ?? 1);
        $items = $input['items'] ?? [];

        if ($action === 'add_items') {
            $orderId = (int)($input['order_id'] ?? 0);
            $extraNotes = trim($input['notes'] ?? '');
            if (!$orderId) throw new Exception("ID de orden no proporcionado");
            if (empty($items)) throw new Exception("Debe agregar al menos un plato o bebida");

            $pdo->beginTransaction();
            $stmtCheck = $pdo->prepare("SELECT * FROM kitchen_orders WHERE id = ? FOR UPDATE");
            $stmtCheck->execute([$orderId]);
            $existingOrder = $stmtCheck->fetch();
            if (!$existingOrder || in_array($existingOrder['status'], ['paid', 'cancelled'], true)) {
                throw new Exception("La orden #{$orderId} ya fue cerrada o cancelada");
            }

            $stmtItem = $pdo->prepare("
                INSERT INTO kitchen_order_items (order_id, product_id, product_name, quantity, unit_price, item_notes)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            foreach ($items as $item) {
                $qty = (float)($item['quantity'] ?? 1);
                if ($qty <= 0) continue;
                $itemNotes = trim($item['item_notes'] ?? '');
                $stmtItem->execute([
                    $orderId,
                    (int)$item['id'],
                    $item['name'] ?? 'Producto',
                    $qty,
                    (float)($item['sale_price'] ?? 0),
                    $itemNotes !== '' ? $itemNotes : null
                ]);
            }

            $newStatus = $existingOrder['status'] === 'ready' ? 'pending' : $existingOrder['status'];
            $mergedNotes = $existingOrder['notes'];
            if ($extraNotes !== '') {
                $mergedNotes = $mergedNotes ? ($mergedNotes . ' | ' . $extraNotes) : $extraNotes;
            }
            $stmtUpd = $pdo->prepare("UPDATE kitchen_orders SET status = ?, notes = ? WHERE id = ?");
            $stmtUpd->execute([$newStatus, $mergedNotes, $orderId]);

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => "Productos agregados a la orden #{$orderId}", 'id' => $orderId]);
            exit;
        }

        $orderType = $input['order_type'] ?? 'mesa';
        $tableOrCustomer = trim($input['table_or_customer'] ?? '');
        $notes = trim($input['notes'] ?? '');

        if (!in_array($orderType, ['mesa', 'llevar', 'delivery'], true)) {
            $orderType = 'mesa';
        }
        if ($tableOrCustomer === '') {
            throw new Exception("Indique la mesa o el nombre del cliente");
        }
        if (empty($items)) {
            throw new Exception("La orden debe tener al menos un producto");
        }

        $pdo->beginTransaction();

        $stmtOrder = $pdo->prepare("
            INSERT INTO kitchen_orders (business_id, user_id, order_type, table_or_customer, notes, status)
            VALUES (?, ?, ?, ?, ?, 'pending')
        ");
        $stmtOrder->execute([$businessId, $userId, $orderType, $tableOrCustomer, $notes !== '' ? $notes : null]);
        $orderId = (int)$pdo->lastInsertId();

        $stmtItem = $pdo->prepare("
            INSERT INTO kitchen_order_items (order_id, product_id, product_name, quantity, unit_price, item_notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        foreach ($items as $item) {
            $qty = (float)($item['quantity'] ?? 1);
            if ($qty <= 0) continue;
            $itemNotes = trim($item['item_notes'] ?? '');
            $stmtItem->execute([
                $orderId,
                (int)$item['id'],
                $item['name'] ?? 'Producto',
                $qty,
                (float)($item['sale_price'] ?? 0),
                $itemNotes !== '' ? $itemNotes : null
            ]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => "Orden #{$orderId} enviada a cocina", 'id' => $orderId]);
    } elseif ($method === 'PUT') {
        $orderId = (int)($input['id'] ?? 0);
        $newStatus = $input['status'] ?? '';
        $saleId = isset($input['sale_id']) ? (int)$input['sale_id'] : null;

        if (!$orderId) throw new Exception("ID de orden no proporcionado");
        if (!in_array($newStatus, ['pending', 'preparing', 'ready', 'paid', 'cancelled'], true)) {
            throw new Exception("Estado de orden no válido");
        }

        if ($saleId) {
            $stmt = $pdo->prepare("UPDATE kitchen_orders SET status = ?, sale_id = ? WHERE id = ?");
            $stmt->execute([$newStatus, $saleId, $orderId]);
        } else {
            $stmt = $pdo->prepare("UPDATE kitchen_orders SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $orderId]);
        }

        echo json_encode(['success' => true, 'message' => 'Estado de orden actualizado']);
    } elseif ($method === 'DELETE') {
        $orderId = (int)($_GET['id'] ?? 0);
        if (!$orderId) throw new Exception("ID de orden no proporcionado");

        $stmt = $pdo->prepare("UPDATE kitchen_orders SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$orderId]);
        echo json_encode(['success' => true, 'message' => 'Orden cancelada']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
