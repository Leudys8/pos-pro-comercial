<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$action = $_GET['action'] ?? 'sales';
$businessId = $_GET['business_id'] ?? 1;

try {
    if ($action === 'sales') {
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');
        $limitParam = (int)($_GET['limit'] ?? 15);
        if ($limitParam <= 0) $limitParam = 15;
        if ($limitParam > 500) $limitParam = 500;

        $where = ["s.business_id = ?"];
        $params = [$businessId];

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = "DATE(s.created_at) >= ?";
            $params[] = $dateFrom;
        }
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = "DATE(s.created_at) <= ?";
            $params[] = $dateTo;
        }

        // Si hay filtro de fechas, mostrar hasta 500 ventas del rango; si no, respetar la cantidad elegida
        $hasDateFilter = ($dateFrom !== '' || $dateTo !== '');
        $effectiveLimit = $hasDateFilter ? 500 : $limitParam;

        $whereSql = implode(' AND ', $where);
        $stmt = $pdo->prepare("
            SELECT s.*,
                   COALESCE(NULLIF(s.customer_name, ''), c.business_name) as customer_name,
                   c.rnc_cedula,
                   q.status as queue_status,
                   q.track_id,
                   q.last_error as queue_error
            FROM sales s
            LEFT JOIN customers c ON s.customer_id = c.id
            LEFT JOIN dgii_ecf_queue q ON q.id = (
                SELECT MAX(q2.id) FROM dgii_ecf_queue q2 WHERE q2.sale_id = s.id
            )
            WHERE {$whereSql}
            ORDER BY s.id DESC LIMIT {$effectiveLimit}
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $stmtPending = $pdo->prepare("SELECT COUNT(*) FROM dgii_ecf_queue WHERE business_id = ? AND status IN ('pending', 'failed')");
        $stmtPending->execute([$businessId]);
        $pendingQueueCount = (int)$stmtPending->fetchColumn();

        echo json_encode([
            'success'             => true,
            'data'                => $rows,
            'has_date_filter'     => $hasDateFilter,
            'pending_queue_count' => $pendingQueueCount,
        ]);
    } elseif ($action === 'summary') {
        $stmtToday = $pdo->prepare("
            SELECT COUNT(*) as total_sales, SUM(total) as revenue_today
            FROM sales
            WHERE business_id = ? AND DATE(created_at) = CURDATE() AND status = 'completed'
        ");
        $stmtToday->execute([$businessId]);
        $today = $stmtToday->fetch();

        $stmtAll = $pdo->prepare("
            SELECT COUNT(*) as total_sales_all, SUM(total) as revenue_all
            FROM sales
            WHERE business_id = ? AND status = 'completed'
        ");
        $stmtAll->execute([$businessId]);
        $all = $stmtAll->fetch();

        echo json_encode([
            'success' => true,
            'today' => $today,
            'all' => $all
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
