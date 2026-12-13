<?php
/**
 * Endpoint público de Recepción de Aprobación Comercial (<ACECF>) de compradores
 * URL esperada por estándar DGII: POST .../api/dgii/aprobacion.php
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../app/Core/Database.php';

$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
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
        throw new Exception("No se recibió el XML <ACECF>");
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    if (!@$dom->loadXML($xmlContent)) {
        throw new Exception("XML <ACECF> mal formado");
    }

    $xpath = new DOMXPath($dom);
    $getVal = function(string $path) use ($xpath): string {
        $nodes = $xpath->query($path);
        return ($nodes && $nodes->length > 0) ? trim($nodes->item(0)->nodeValue) : '';
    };

    $encf = $getVal('//DetalleAprobacionComercial/eNCF');
    $estado = $getVal('//DetalleAprobacionComercial/Estado'); // 1=Aprobado, 2=Rechazado

    if ($encf !== '') {
        $newStatus = $estado === '2' ? 'rejected' : 'approved';
        $stmtUpd = $pdo->prepare("UPDATE sales SET ecf_status = ? WHERE ecf_ncf = ?");
        $stmtUpd->execute([$newStatus, $encf]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Aprobación comercial procesada',
        'encf'    => $encf,
        'estado'  => $estado,
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
