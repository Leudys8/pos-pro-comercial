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

        // ==================== ANALÍTICA EJECUTIVA EN TIEMPO REAL ====================
        $stmtBiz = $pdo->prepare("SELECT dgii_enabled FROM businesses WHERE id = ?");
        $stmtBiz->execute([$businessId]);
        $dgiiEnabled = (int)($stmtBiz->fetchColumn() ?: 0);

        // 1. Hoy vs Ayer
        $stmtToday = $pdo->prepare("
            SELECT COUNT(*) as tickets, COALESCE(SUM(total), 0) as revenue
            FROM sales
            WHERE business_id = ? AND DATE(created_at) = CURDATE() AND status = 'completed' AND ecf_type != '34'
        ");
        $stmtToday->execute([$businessId]);
        $todayStats = $stmtToday->fetch();

        $stmtYesterday = $pdo->prepare("
            SELECT COALESCE(SUM(total), 0) as revenue
            FROM sales
            WHERE business_id = ? AND DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND status = 'completed' AND ecf_type != '34'
        ");
        $stmtYesterday->execute([$businessId]);
        $yesterdayRev = (float)$stmtYesterday->fetchColumn();
        $todayRev = (float)($todayStats['revenue'] ?? 0);
        $growthPct = $yesterdayRev > 0
            ? round((($todayRev - $yesterdayRev) / $yesterdayRev) * 100, 1)
            : ($todayRev > 0 ? 100.0 : 0.0);

        // 2. KPIs del rango filtrado (o global si no hay filtro de fecha)
        $kpiWhere = implode(' AND ', array_merge($where, ["s.status = 'completed'", "s.ecf_type != '34'"]));
        $stmtKpi = $pdo->prepare("
            SELECT COUNT(*) as tickets,
                   COALESCE(SUM(s.total), 0) as revenue,
                   COALESCE(SUM(s.subtotal), 0) as subtotal,
                   COALESCE(SUM(s.tax_total), 0) as tax_total,
                   COALESCE(SUM(s.tip_amount), 0) as tip_total,
                   COALESCE(AVG(s.total), 0) as avg_ticket
            FROM sales s
            WHERE {$kpiWhere}
        ");
        $stmtKpi->execute($params);
        $periodKpi = $stmtKpi->fetch();

        // Ganancia estimada (Ingreso ítems - Costo productos)
        $revExpr = $dgiiEnabled === 1 ? "si.subtotal" : "(si.subtotal + si.tax_amount)";
        $stmtProfit = $pdo->prepare("
            SELECT COALESCE(SUM({$revExpr} - (si.quantity * COALESCE(p.cost_price, 0))), 0) as est_profit,
                   COALESCE(SUM({$revExpr}), 0) as base_rev
            FROM sale_items si
            INNER JOIN sales s ON si.sale_id = s.id
            LEFT JOIN products p ON si.product_id = p.id
            WHERE {$kpiWhere}
        ");
        $stmtProfit->execute($params);
        $profitRow = $stmtProfit->fetch();
        $estProfit = (float)($profitRow['est_profit'] ?? 0);
        $baseRev = (float)($profitRow['base_rev'] ?? 0);
        $marginPct = $baseRev > 0 ? round(($estProfit / $baseRev) * 100, 1) : 0.0;

        // 3. Desglose por método de pago
        $stmtPayBreak = $pdo->prepare("
            SELECT s.payment_method, COALESCE(SUM(s.total), 0) as total, COUNT(*) as count
            FROM sales s
            WHERE {$kpiWhere}
            GROUP BY s.payment_method
        ");
        $stmtPayBreak->execute($params);
        $byPayment = ['cash' => 0.0, 'card' => 0.0, 'transfer' => 0.0, 'credit' => 0.0, 'mixed' => 0.0];
        foreach ($stmtPayBreak->fetchAll() as $pb) {
            $pm = $pb['payment_method'];
            if (isset($byPayment[$pm])) {
                $byPayment[$pm] = round((float)$pb['total'], 2);
            }
        }

        // 4. Tendencia de los últimos 7 días (siempre 7 columnas completas)
        $stmt7d = $pdo->prepare("
            SELECT DATE(created_at) as d, COALESCE(SUM(total), 0) as rev, COUNT(*) as cnt
            FROM sales
            WHERE business_id = ? AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
              AND status = 'completed' AND ecf_type != '34'
            GROUP BY DATE(created_at)
        ");
        $stmt7d->execute([$businessId]);
        $map7d = [];
        foreach ($stmt7d->fetchAll() as $r7) {
            $map7d[$r7['d']] = ['total' => (float)$r7['rev'], 'count' => (int)$r7['cnt']];
        }
        $dayNames = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        $last7Days = [];
        for ($i = 6; $i >= 0; $i--) {
            $ts = strtotime("-{$i} days");
            $dKey = date('Y-m-d', $ts);
            $dow = (int)date('w', $ts);
            $last7Days[] = [
                'date'  => $dKey,
                'label' => ($i === 0 ? 'Hoy' : ($dayNames[$dow] . ' ' . date('d', $ts))),
                'total' => round($map7d[$dKey]['total'] ?? 0.0, 2),
                'count' => $map7d[$dKey]['count'] ?? 0,
            ];
        }

        // 5. Top 6 Platos / Productos Estrella en el rango filtrado
        $stmtTop = $pdo->prepare("
            SELECT COALESCE(p.name, CONCAT('Producto #', si.product_id)) as name,
                   COALESCE(c.name, 'Menú') as category_name,
                   SUM(si.quantity) as qty_sold,
                   SUM(si.subtotal + si.tax_amount) as revenue
            FROM sale_items si
            INNER JOIN sales s ON si.sale_id = s.id
            LEFT JOIN products p ON si.product_id = p.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE {$kpiWhere}
            GROUP BY si.product_id, p.name, c.name
            ORDER BY revenue DESC
            LIMIT 6
        ");
        $stmtTop->execute($params);
        $topProducts = $stmtTop->fetchAll();

        // 6. Horas Pico (Distribución por hora de venta)
        $stmtHours = $pdo->prepare("
            SELECT HOUR(s.created_at) as hr, COALESCE(SUM(s.total), 0) as total, COUNT(*) as count
            FROM sales s
            WHERE {$kpiWhere}
            GROUP BY HOUR(s.created_at)
            ORDER BY total DESC
            LIMIT 5
        ");
        $stmtHours->execute($params);
        $peakHours = [];
        foreach ($stmtHours->fetchAll() as $hRow) {
            $h = (int)$hRow['hr'];
            $ampm = $h >= 12 ? 'PM' : 'AM';
            $h12 = $h % 12;
            if ($h12 === 0) $h12 = 12;
            $peakHours[] = [
                'hour_label' => sprintf('%d:00 %s', $h12, $ampm),
                'total'      => round((float)$hRow['total'], 2),
                'count'      => (int)$hRow['count'],
            ];
        }

        echo json_encode([
            'success'             => true,
            'data'                => $rows,
            'has_date_filter'     => $hasDateFilter,
            'pending_queue_count' => $pendingQueueCount,
            'analytics'           => [
                'today_revenue'     => round($todayRev, 2),
                'today_tickets'     => (int)($todayStats['tickets'] ?? 0),
                'yesterday_revenue' => round($yesterdayRev, 2),
                'growth_pct'        => $growthPct,
                'period_revenue'    => round((float)($periodKpi['revenue'] ?? 0), 2),
                'period_tickets'    => (int)($periodKpi['tickets'] ?? 0),
                'avg_ticket'        => round((float)($periodKpi['avg_ticket'] ?? 0), 2),
                'period_tax'        => round((float)($periodKpi['tax_total'] ?? 0), 2),
                'period_tips'       => round((float)($periodKpi['tip_total'] ?? 0), 2),
                'estimated_profit'  => round($estProfit, 2),
                'margin_pct'        => $marginPct,
                'by_payment'        => $byPayment,
                'last_7_days'       => $last7Days,
                'top_products'      => $topProducts,
                'peak_hours'        => $peakHours,
            ],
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
