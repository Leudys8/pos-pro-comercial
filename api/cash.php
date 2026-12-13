<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET') {
        $businessId = $_GET['business_id'] ?? 1;

        if ($action === 'status') {
            $stmt = $pdo->prepare("SELECT * FROM cash_registers WHERE business_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
            $stmt->execute([$businessId]);
            $cash = $stmt->fetch();

            if ($cash) {
                $openedAt = $cash['opened_at'];
                $stmtSales = $pdo->prepare("
                    SELECT
                        SUM(CASE WHEN COALESCE(sp.payment_method, s.payment_method) = 'cash' THEN COALESCE(sp.amount, s.total) ELSE 0 END) as cash_total,
                        SUM(CASE WHEN COALESCE(sp.payment_method, s.payment_method) = 'card' THEN COALESCE(sp.amount, s.total) ELSE 0 END) as card_total,
                        SUM(CASE WHEN COALESCE(sp.payment_method, s.payment_method) = 'transfer' THEN COALESCE(sp.amount, s.total) ELSE 0 END) as transfer_total,
                        SUM(CASE WHEN COALESCE(sp.payment_method, s.payment_method) = 'credit' THEN COALESCE(sp.amount, s.total) ELSE 0 END) as credit_total,
                        COUNT(DISTINCT s.id) as total_transactions
                    FROM sales s
                    LEFT JOIN sale_payments sp ON sp.sale_id = s.id
                    WHERE s.business_id = ? AND s.status = 'completed'
                      AND (s.cash_register_id = ? OR (s.cash_register_id IS NULL AND s.created_at >= ?))
                ");
                $stmtSales->execute([$businessId, $cash['id'], $openedAt]);
                $salesSummary = $stmtSales->fetch();

                $cash['sales_summary'] = $salesSummary;

                $stmtMov = $pdo->prepare("
                    SELECT cm.*, u.name as user_name
                    FROM cash_movements cm
                    LEFT JOIN users u ON cm.user_id = u.id
                    WHERE cm.cash_register_id = ?
                    ORDER BY cm.id DESC
                ");
                $stmtMov->execute([$cash['id']]);
                $movements = $stmtMov->fetchAll();

                $cashIn = 0.0;
                $cashOut = 0.0;
                foreach ($movements as $m) {
                    if ($m['type'] === 'in') $cashIn += (float)$m['amount'];
                    else $cashOut += (float)$m['amount'];
                }

                $cash['movements'] = $movements;
                $cash['cash_in_total'] = $cashIn;
                $cash['cash_out_total'] = $cashOut;
                $cash['expected_cash'] = (float)$cash['opening_amount'] + (float)($salesSummary['cash_total'] ?? 0) + $cashIn - $cashOut;
            }

            echo json_encode(['success' => true, 'data' => $cash]);
        } elseif ($action === 'history') {
            $stmt = $pdo->prepare("SELECT * FROM cash_registers WHERE business_id = ? AND status = 'closed' ORDER BY id DESC LIMIT 10");
            $stmt->execute([$businessId]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM cash_registers WHERE business_id = ? ORDER BY id DESC LIMIT 20");
            $stmt->execute([$businessId]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        }
    } elseif ($method === 'POST') {
        $businessId = $input['business_id'] ?? 1;
        $userId = $input['user_id'] ?? 1;
        $branchId = $input['branch_id'] ?? 1;

        if ($action === 'open') {
            $stmtCheck = $pdo->prepare("SELECT id FROM cash_registers WHERE business_id = ? AND status = 'open'");
            $stmtCheck->execute([$businessId]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Ya existe una caja abierta para este negocio");
            }

            $openingAmount = $input['opening_amount'] ?? 0.00;
            $notes = $input['notes'] ?? 'Apertura de turno';

            $stmt = $pdo->prepare("INSERT INTO cash_registers (business_id, branch_id, user_id, opening_amount, status, notes) VALUES (?, ?, ?, ?, 'open', ?)");
            $stmt->execute([$businessId, $branchId, $userId, $openingAmount, $notes]);

            echo json_encode(['success' => true, 'message' => 'Caja abierta correctamente', 'cash_register_id' => $pdo->lastInsertId()]);
        } elseif ($action === 'movement') {
            $type = $input['type'] ?? '';
            $amount = (float)($input['amount'] ?? 0);
            $reason = trim($input['reason'] ?? '');

            if (!in_array($type, ['in', 'out'], true)) {
                throw new Exception("Tipo de movimiento inválido");
            }
            if ($amount <= 0) {
                throw new Exception("El monto debe ser mayor que cero");
            }
            if ($reason === '') {
                throw new Exception("Indique el motivo del movimiento");
            }

            $stmtFindOpen = $pdo->prepare("SELECT id FROM cash_registers WHERE business_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
            $stmtFindOpen->execute([$businessId]);
            $openReg = $stmtFindOpen->fetch();
            if (!$openReg) {
                throw new Exception("Debe abrir la caja antes de registrar movimientos");
            }

            $stmtMov = $pdo->prepare("INSERT INTO cash_movements (cash_register_id, business_id, user_id, type, amount, reason) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtMov->execute([$openReg['id'], $businessId, $userId, $type, $amount, $reason]);

            echo json_encode(['success' => true, 'message' => 'Movimiento de caja registrado']);
        } elseif ($action === 'close') {
            $cashRegisterId = $input['cash_register_id'] ?? null;
            $closingAmount = $input['closing_amount'] ?? 0.00;

            if (!$cashRegisterId) {
                $stmtFindOpen = $pdo->prepare("SELECT id FROM cash_registers WHERE business_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
                $stmtFindOpen->execute([$businessId]);
                $openReg = $stmtFindOpen->fetch();
                if ($openReg) {
                    $cashRegisterId = $openReg['id'];
                } else {
                    throw new Exception("No hay ninguna caja abierta para cerrar");
                }
            }

            $stmtCash = $pdo->prepare("SELECT * FROM cash_registers WHERE id = ?");
            $stmtCash->execute([$cashRegisterId]);
            $cashReg = $stmtCash->fetch();
            if (!$cashReg) throw new Exception("Caja no encontrada");

            $businessId = $cashReg['business_id'];
            $openedAt = $cashReg['opened_at'];
            $openingAmount = $cashReg['opening_amount'];

            $stmtSales = $pdo->prepare("
                SELECT
                    SUM(CASE WHEN COALESCE(sp.payment_method, s.payment_method) = 'cash' THEN COALESCE(sp.amount, s.total) ELSE 0 END) as cash_total,
                    SUM(CASE WHEN COALESCE(sp.payment_method, s.payment_method) = 'card' THEN COALESCE(sp.amount, s.total) ELSE 0 END) as card_total,
                    SUM(CASE WHEN COALESCE(sp.payment_method, s.payment_method) = 'transfer' THEN COALESCE(sp.amount, s.total) ELSE 0 END) as transfer_total,
                    SUM(CASE WHEN COALESCE(sp.payment_method, s.payment_method) = 'credit' THEN COALESCE(sp.amount, s.total) ELSE 0 END) as credit_total
                FROM sales s
                LEFT JOIN sale_payments sp ON sp.sale_id = s.id
                WHERE s.business_id = ? AND s.status = 'completed'
                  AND (s.cash_register_id = ? OR (s.cash_register_id IS NULL AND s.created_at >= ?))
            ");
            $stmtSales->execute([$businessId, $cashRegisterId, $openedAt]);
            $salesSummary = $stmtSales->fetch();

            $stmtMovSum = $pdo->prepare("
                SELECT
                    SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END) as cash_in,
                    SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END) as cash_out
                FROM cash_movements
                WHERE cash_register_id = ?
            ");
            $stmtMovSum->execute([$cashRegisterId]);
            $movSum = $stmtMovSum->fetch() ?: ['cash_in' => 0, 'cash_out' => 0];

            $expectedCash = (float)$openingAmount + (float)($salesSummary['cash_total'] ?? 0) + (float)($movSum['cash_in'] ?? 0) - (float)($movSum['cash_out'] ?? 0);
            $difference = $closingAmount - $expectedCash;

            // Actualizar ventas sin cash_register_id para que queden vinculadas a esta caja
            $stmtLinkSales = $pdo->prepare("
                UPDATE sales
                SET cash_register_id = ?
                WHERE business_id = ? AND status = 'completed' AND cash_register_id IS NULL AND created_at >= ?
            ");
            $stmtLinkSales->execute([$cashRegisterId, $businessId, $openedAt]);

            $stmtUpdate = $pdo->prepare("
                UPDATE cash_registers
                SET closing_amount = ?, expected_amount = ?,
                    total_sales_cash = ?, total_sales_card = ?, total_sales_transfer = ?, total_sales_credit = ?,
                    status = 'closed', closed_at = NOW()
                WHERE id = ?
            ");
            $stmtUpdate->execute([
                $closingAmount,
                $expectedCash,
                $salesSummary['cash_total'] ?? 0,
                $salesSummary['card_total'] ?? 0,
                $salesSummary['transfer_total'] ?? 0,
                $salesSummary['credit_total'] ?? 0,
                $cashRegisterId
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Caja cerrada correctamente',
                'opening_amount' => $openingAmount,
                'expected_cash' => $expectedCash,
                'closing_amount' => $closingAmount,
                'difference' => $difference,
                'summary' => $salesSummary
            ]);
        } else {
            throw new Exception("Acción no válida");
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
