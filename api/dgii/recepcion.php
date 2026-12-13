<?php
/**
 * Endpoint público de Recepción de e-CF y emisión automática de Acuse de Recibo (<ARECF>)
 * URL esperada por estándar DGII: POST .../api/dgii/recepcion.php
 */
require_once __DIR__ . '/../../app/Core/Database.php';
require_once __DIR__ . '/../../app/services/DgiiService.php';

$pdo = Database::getConnection();
$businessId = (int)($_GET['business_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

try {
    $xmlContent = '';
    if (!empty($_FILES['xml']['tmp_name'])) {
        $xmlContent = file_get_contents($_FILES['xml']['tmp_name']);
    } else {
        $xmlContent = file_get_contents('php://input');
    }

    if (trim($xmlContent) === '') {
        throw new Exception("No se recibió el XML del e-CF");
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    if (!@$dom->loadXML($xmlContent)) {
        throw new Exception("El documento XML recibido está mal formado");
    }

    $xpath = new DOMXPath($dom);
    $getVal = function(string $path) use ($xpath): string {
        $nodes = $xpath->query($path);
        return ($nodes && $nodes->length > 0) ? trim($nodes->item(0)->nodeValue) : '';
    };

    $senderRnc = $getVal('//Emisor/RNCEmisor') ?: '000000000';
    $senderName = $getVal('//Emisor/RazonSocialEmisor') ?: 'Emisor Desconocido';
    $ecfType = $getVal('//IdDoc/TipoeCF') ?: '31';
    $encf = $getVal('//IdDoc/eNCF');
    $issueDate = $getVal('//Emisor/FechaEmision') ?: date('d-m-Y');
    $totalAmount = (float)($getVal('//Totales/MontoTotal') ?: 0);

    if ($encf === '') {
        throw new Exception("El XML recibido no contiene el campo <eNCF>");
    }

    $stmtBiz = $pdo->prepare("SELECT * FROM businesses WHERE id = ?");
    $stmtBiz->execute([$businessId]);
    $business = $stmtBiz->fetch() ?: ['rnc' => '130999991'];

    $arecfXml = DgiiService::buildArecfXml($business, $senderRnc, $encf, '0');
    $certStatus = DgiiService::checkCertificate($business['dgii_certificate_path'] ?? null, $business['dgii_certificate_password'] ?? null);
    if ($certStatus['ready']) {
        $signedArecf = DgiiService::signXml($arecfXml, $certStatus['certs']);
        $arecfXml = $signedArecf['xml'];
    }

    $stmtIns = $pdo->prepare("
        INSERT INTO dgii_received_ecf (business_id, sender_rnc, sender_name, ecf_type, encf, issue_date, total_amount, xml_content, arecf_xml, arecf_status, acecf_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'generated', 'pending')
    ");
    $stmtIns->execute([$businessId, $senderRnc, $senderName, $ecfType, $encf, $issueDate, $totalAmount, $xmlContent, $arecfXml]);

    // La DGII espera el XML <ARECF> en la respuesta de recepción
    header('Content-Type: application/xml; charset=utf-8');
    echo $arecfXml;
} catch (Exception $e) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $e->getMessage()]);
}
