<?php
session_start();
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

            $newStatus = $existingOrder['status'] === 'ready' ? 'preparing' : $existingOrder['status'];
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
        if (!isset($_SESSION['user'])) {
            http_response_code(401);
            throw new Exception("Solo el personal autorizado puede modificar las órdenes");
        }

        if ($action === 'move_table') {
            $orderId = (int)($input['id'] ?? 0);
            $newTable = trim((string)($input['new_table'] ?? ''));
            if (!$orderId || $newTable === '') {
                throw new Exception("Indica la orden y la nueva mesa destino");
            }
            $stmtCur = $pdo->prepare("SELECT business_id, table_or_customer, status FROM kitchen_orders WHERE id = ?");
            $stmtCur->execute([$orderId]);
            $curOrd = $stmtCur->fetch();
            if (!$curOrd || in_array($curOrd['status'], ['paid', 'cancelled'], true)) {
                throw new Exception("La orden seleccionada ya no está abierta");
            }
            $stmtOccupied = $pdo->prepare("
                SELECT id FROM kitchen_orders
                WHERE business_id = ? AND LOWER(table_or_customer) = LOWER(?) AND status IN ('pending', 'preparing', 'ready') AND id != ?
                LIMIT 1
            ");
            $stmtOccupied->execute([$curOrd['business_id'], $newTable, $orderId]);
            if ($stmtOccupied->fetch()) {
                throw new Exception("La {$newTable} ya tiene una cuenta abierta activa. Elige una mesa libre.");
            }
            $stmtMove = $pdo->prepare("UPDATE kitchen_orders SET table_or_customer = ?, order_type = 'mesa' WHERE id = ?");
            $stmtMove->execute([$newTable, $orderId]);
            echo json_encode(['success' => true, 'message' => "Cuenta trasladada exitosamente a {$newTable}"]);
            exit;
        }

        $orderId = (int)($input['id'] ?? 0);
        $newStatus = $input['status'] ?? '';
        $saleId = isset($input['sale_id']) ? (int)$input['sale_id'] : null;

        if (!$orderId) throw new Exception("ID de orden no proporcionado");
        if (!in_array($newStatus, ['pending', 'preparing', 'ready', 'paid', 'cancelled'], true)) {
            throw new Exception("Estado de orden no válido");
        }

        if ($newStatus === 'cancelled') {
            $stmtCur = $pdo->prepare("SELECT status FROM kitchen_orders WHERE id = ?");
            $stmtCur->execute([$orderId]);
            $curRow = $stmtCur->fetch();
            if (!$curRow) throw new Exception("Orden no encontrada");
            if ($curRow['status'] !== 'pending') {
                throw new Exception("No se puede cancelar la orden #{$orderId} porque ya pasó a preparación o está lista. Solo se cancelan órdenes En Espera.");
            }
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
        if (!isset($_SESSION['user'])) {
            http_response_code(401);
            throw new Exception("Solo el personal o encargado puede cancelar una orden");
        }
        $orderId = (int)($_GET['id'] ?? 0);
        if (!$orderId) throw new Exception("ID de orden no proporcionado");

        $stmtCur = $pdo->prepare("SELECT status FROM kitchen_orders WHERE id = ?");
        $stmtCur->execute([$orderId]);
        $curRow = $stmtCur->fetch();
        if (!$curRow) throw new Exception("Orden no encontrada");
        if ($curRow['status'] !== 'pending') {
            throw new Exception("No se puede cancelar la orden #{$orderId} porque ya se está preparando o está lista. Solo se pueden cancelar órdenes En Espera.");
        }

        $stmt = $pdo->prepare("UPDATE kitchen_orders SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$orderId]);
        echo json_encode(['success' => true, 'message' => 'Orden en espera cancelada por el personal']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
