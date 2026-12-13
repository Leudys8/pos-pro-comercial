<?php
/**
 * API interna para el POS:
 * - Listar comprobantes recibidos (Buzón e-CF)
 * - Simular recepción de prueba (antes de tener HTTPS público)
 * - Emitir Aprobación/Rechazo Comercial (<ACECF>)
 * - Consultar estado de un TrackId en DGII
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/services/DgiiService.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$businessId = (int)($_GET['business_id'] ?? 1);
$input = json_decode(file_get_contents('php://input'), true) ?: [];

try {
    if ($method === 'GET' && $action === 'received') {
        $stmt = $pdo->prepare("SELECT * FROM dgii_received_ecf WHERE business_id = ? ORDER BY id DESC LIMIT 50");
        $stmt->execute([$businessId]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } elseif ($method === 'GET' && $action === 'download_arecf') {
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT encf, arecf_xml FROM dgii_received_ecf WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || empty($row['arecf_xml'])) {
            throw new Exception("Acuse de recibo no encontrado");
        }
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="ARECF_' . $row['encf'] . '.xml"');
        echo $row['arecf_xml'];
        exit;
    } elseif ($method === 'POST' && $action === 'simulate_receive') {
        $stmtBiz = $pdo->prepare("SELECT * FROM businesses WHERE id = ?");
        $stmtBiz->execute([$businessId]);
        $business = $stmtBiz->fetch() ?: ['rnc' => '130999991', 'business_name' => 'Comercial Pro'];

        $senderRnc = trim($input['sender_rnc'] ?? '101000001');
        $senderName = trim($input['sender_name'] ?? 'Suplidor Demo SRL');
        $encf = 'E31' . str_pad((string)rand(1, 99999), 10, '0', STR_PAD_LEFT);
        $total = (float)($input['total'] ?? 1180.00);

        $sampleXml = DgiiService::buildEcfXml(
            ['rnc' => $senderRnc, 'business_name' => $senderName, 'address' => 'Santo Domingo, RD'],
            ['ecf_type' => '31', 'ecf_ncf' => $encf, 'subtotal' => round($total / 1.18, 2), 'tax_total' => round($total - ($total / 1.18), 2), 'total' => $total],
            [['product_name' => 'Insumos de prueba', 'quantity' => 1, 'unit_price' => round($total / 1.18, 2), 'subtotal' => round($total / 1.18, 2), 'tax_amount' => round($total - ($total / 1.18), 2), 'tax_rate' => 18]],
            ['rnc_cedula' => $business['rnc'] ?? '130999991', 'business_name' => $business['business_name'] ?? 'Comercial Pro']
        );

        $arecfXml = DgiiService::buildArecfXml($business, $senderRnc, $encf, '0');
        $stmtIns = $pdo->prepare("
            INSERT INTO dgii_received_ecf (business_id, sender_rnc, sender_name, ecf_type, encf, issue_date, total_amount, xml_content, arecf_xml, arecf_status, acecf_status)
            VALUES (?, ?, ?, '31', ?, ?, ?, ?, ?, 'generated', 'pending')
        ");
        $stmtIns->execute([$businessId, $senderRnc, $senderName, $encf, date('d-m-Y'), $total, $sampleXml, $arecfXml]);

        echo json_encode(['success' => true, 'message' => "e-CF simulado {$encf} recibido y Acuse ARECF generado"]);
    } elseif ($method === 'POST' && $action === 'commercial_approval') {
        $id = (int)($input['id'] ?? 0);
        $decision = ($input['decision'] ?? 'accepted') === 'rejected' ? 'rejected' : 'accepted';
        $motivo = trim($input['reason'] ?? '');

        $stmtRec = $pdo->prepare("SELECT * FROM dgii_received_ecf WHERE id = ?");
        $stmtRec->execute([$id]);
        $rec = $stmtRec->fetch();
        if (!$rec) throw new Exception("Comprobante recibido no encontrado");

        $stmtBiz = $pdo->prepare("SELECT * FROM businesses WHERE id = ?");
        $stmtBiz->execute([$rec['business_id']]);
        $business = $stmtBiz->fetch() ?: [];

        $estadoCode = $decision === 'rejected' ? '2' : '1';
        $acecfXml = DgiiService::buildAcecfXml(
            $business,
            $rec['sender_rnc'],
            $rec['encf'],
            $rec['issue_date'] ?: date('d-m-Y'),
            (float)$rec['total_amount'],
            $estadoCode,
            $decision === 'rejected' ? ($motivo ?: 'Comprobante rechazado comercialmente') : null
        );

        $sendRes = DgiiService::sendCommercialApproval($business, $acecfXml);

        $stmtUpd = $pdo->prepare("UPDATE dgii_received_ecf SET acecf_xml = ?, acecf_status = ?, reject_reason = ? WHERE id = ?");
        $stmtUpd->execute([$sendRes['xml'], $decision, $decision === 'rejected' ? $motivo : null, $id]);

        echo json_encode([
            'success' => true,
            'message' => $decision === 'accepted' ? "Aprobación comercial (ACECF) generada para {$rec['encf']}" : "Rechazo comercial (ACECF) generado para {$rec['encf']}",
            'mode'    => $sendRes['mode'],
        ]);
    } elseif ($method === 'POST' && $action === 'query_trackid') {
        $trackId = trim($input['track_id'] ?? '');
        $saleId = (int)($input['sale_id'] ?? 0);
        if ($trackId === '') throw new Exception("TrackId no proporcionado");

        if (strpos($trackId, 'SIM-') === 0) {
            echo json_encode(['success' => true, 'mode' => 'simulation', 'message' => "Envío {$trackId} en modo simulación local (sin certificado .pfx).", 'status_data' => ['estado' => 'Simulado Aprobado']]);
            exit;
        }

        $stmtBiz = $pdo->prepare("SELECT dgii_environment, dgii_certificate_path, dgii_certificate_password FROM businesses WHERE id = ?");
        $stmtBiz->execute([$businessId]);
        $biz = $stmtBiz->fetch() ?: [];
        $certStatus = DgiiService::checkCertificate($biz['dgii_certificate_path'] ?? null, $biz['dgii_certificate_password'] ?? null);
        if (!$certStatus['ready']) {
            throw new Exception($certStatus['reason']);
        }

        $env = ($biz['dgii_environment'] ?? 'test') === 'production' ? 'production' : 'test';
        $token = DgiiService::authenticateWithSeed($env, $certStatus['certs']);
        $resp = DgiiService::queryTrackId($env, $token, $trackId);

        if ($saleId && !empty($resp['estado'])) {
            $est = strtolower($resp['estado']);
            $newSaleStatus = str_contains($est, 'rechaz') ? 'rejected' : (str_contains($est, 'acept') ? 'approved' : 'pending');
            $pdo->prepare("UPDATE sales SET ecf_status = ? WHERE id = ?")->execute([$newSaleStatus, $saleId]);
        }

        echo json_encode(['success' => true, 'mode' => 'dgii', 'message' => 'Estado consultado en DGII', 'status_data' => $resp]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
