<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Sesión no autorizada']);
    exit;
}

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$businessId = (int)($_GET['business_id'] ?? ($_SESSION['user']['business_id'] ?? 1));
$input = json_decode(file_get_contents('php://input'), true) ?: [];

function detectRequestIp(): string {
    $raw = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''));
    return trim(explode(',', $raw)[0]);
}

function ensureTablesSeeded(PDO $pdo, int $businessId, int $count): void {
    $stmt = $pdo->prepare("INSERT IGNORE INTO restaurant_tables (business_id, table_number, qr_token, is_active) VALUES (?, ?, ?, 1)");
    for ($n = 1; $n <= $count; $n++) {
        $stmt->execute([$businessId, $n, bin2hex(random_bytes(6))]);
    }
}

try {
    if ($method === 'GET') {
        $stmtBiz = $pdo->prepare("
            SELECT id, business_name, trade_name, tables_count, qr_ordering_enabled, qr_public_base_url,
                   qr_geofence_enabled, qr_lat, qr_lng, qr_radius_meters, qr_local_public_ip
            FROM businesses WHERE id = ?
        ");
        $stmtBiz->execute([$businessId]);
        $biz = $stmtBiz->fetch();
        if (!$biz) throw new Exception("Negocio no encontrado");

        $tCount = max(1, min(60, (int)($biz['tables_count'] ?: 15)));
        ensureTablesSeeded($pdo, $businessId, $tCount);

        $stmtTbl = $pdo->prepare("
            SELECT id, table_number, qr_token, is_active
            FROM restaurant_tables
            WHERE business_id = ? AND table_number <= ?
            ORDER BY table_number ASC
        ");
        $stmtTbl->execute([$businessId, $tCount]);

        echo json_encode([
            'success'      => true,
            'settings'     => $biz,
            'tables'       => $stmtTbl->fetchAll(),
            'detected_ip'  => detectRequestIp(),
        ]);
    } elseif ($method === 'POST') {
        if ($action === 'save_settings') {
            $tablesCount = max(1, min(60, (int)($input['tables_count'] ?? 15)));
            $qrEnabled = !empty($input['qr_ordering_enabled']) ? 1 : 0;
            $baseUrl = rtrim(trim($input['qr_public_base_url'] ?? ''), '/');
            $geoEnabled = !empty($input['qr_geofence_enabled']) ? 1 : 0;
            $lat = ($input['qr_lat'] !== '' && $input['qr_lat'] !== null) ? (float)$input['qr_lat'] : null;
            $lng = ($input['qr_lng'] !== '' && $input['qr_lng'] !== null) ? (float)$input['qr_lng'] : null;
            $radius = max(30, min(2000, (int)($input['qr_radius_meters'] ?? 150)));
            $publicIp = trim($input['qr_local_public_ip'] ?? '');

            $stmtUpd = $pdo->prepare("
                UPDATE businesses
                SET tables_count = ?, qr_ordering_enabled = ?, qr_public_base_url = ?,
                    qr_geofence_enabled = ?, qr_lat = ?, qr_lng = ?, qr_radius_meters = ?, qr_local_public_ip = ?
                WHERE id = ?
            ");
            $stmtUpd->execute([
                $tablesCount,
                $qrEnabled,
                $baseUrl !== '' ? $baseUrl : null,
                $geoEnabled,
                $lat,
                $lng,
                $radius,
                $publicIp !== '' ? $publicIp : null,
                $businessId
            ]);

            ensureTablesSeeded($pdo, $businessId, $tablesCount);

            echo json_encode(['success' => true, 'message' => 'Configuración de Mesas y QR guardada correctamente']);
        } elseif ($action === 'regenerate_token') {
            $target = $input['table_number'] ?? '';
            if ($target === 'all') {
                $stmtAll = $pdo->prepare("SELECT id FROM restaurant_tables WHERE business_id = ?");
                $stmtAll->execute([$businessId]);
                $stmtUpd = $pdo->prepare("UPDATE restaurant_tables SET qr_token = ? WHERE id = ?");
                foreach ($stmtAll->fetchAll() as $row) {
                    $stmtUpd->execute([bin2hex(random_bytes(6)), $row['id']]);
                }
                echo json_encode(['success' => true, 'message' => 'Se regeneraron los códigos QR de todas las mesas']);
            } else {
                $tNum = (int)$target;
                if ($tNum <= 0) throw new Exception("Número de mesa inválido");
                $stmtUpd = $pdo->prepare("UPDATE restaurant_tables SET qr_token = ? WHERE business_id = ? AND table_number = ?");
                $stmtUpd->execute([bin2hex(random_bytes(6)), $businessId, $tNum]);
                echo json_encode(['success' => true, 'message' => "Código QR de la Mesa {$tNum} regenerado"]);
            }
        } else {
            throw new Exception("Acción no válida");
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
