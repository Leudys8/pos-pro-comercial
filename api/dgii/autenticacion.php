<?php
/**
 * Endpoint público de Autenticación DGII (Semilla / Validación de Semilla)
 * URLs esperadas por estándar DGII:
 * - GET  .../autenticacion.php?action=semilla
 * - POST .../autenticacion.php?action=validar
 */
require_once __DIR__ . '/../../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? ($method === 'GET' ? 'semilla' : 'validar');

try {
    if ($method === 'GET' && $action === 'semilla') {
        header('Content-Type: application/xml; charset=utf-8');
        $seedValue = bin2hex(random_bytes(24));
        $expiresAt = date('Y-m-d H:i:s', time() + 300);

        $stmt = $pdo->prepare("INSERT INTO dgii_auth_seeds (seed_value, expires_at) VALUES (?, ?)");
        $stmt->execute([$seedValue, $expiresAt]);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $root = $dom->createElement('SemillaModel');
        $root->appendChild($dom->createElement('valor', $seedValue));
        $root->appendChild($dom->createElement('fecha', date('c')));
        $dom->appendChild($root);
        echo $dom->saveXML();
        exit;
    }

    if ($method === 'POST' && $action === 'validar') {
        header('Content-Type: application/json; charset=utf-8');
        $xmlContent = '';
        if (!empty($_FILES['xml']['tmp_name'])) {
            $xmlContent = file_get_contents($_FILES['xml']['tmp_name']);
        } else {
            $xmlContent = file_get_contents('php://input');
        }

        if (trim($xmlContent) === '') {
            http_response_code(400);
            echo json_encode(['error' => 'XML de semilla no recibido']);
            exit;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        if (!@$dom->loadXML($xmlContent)) {
            http_response_code(400);
            echo json_encode(['error' => 'XML inválido']);
            exit;
        }

        $valorNodes = $dom->getElementsByTagName('valor');
        $seedVal = $valorNodes->length > 0 ? trim($valorNodes->item(0)->nodeValue) : '';
        if ($seedVal === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Elemento <valor> no encontrado']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM dgii_auth_seeds WHERE seed_value = ? AND used = 0 AND expires_at >= NOW() ORDER BY id DESC LIMIT 1");
        $stmt->execute([$seedVal]);
        $seedRow = $stmt->fetch();
        if (!$seedRow) {
            http_response_code(401);
            echo json_encode(['error' => 'Semilla inválida, usada o expirada']);
            exit;
        }

        $pdo->prepare("UPDATE dgii_auth_seeds SET used = 1 WHERE id = ?")->execute([$seedRow['id']]);

        $expiraTs = time() + 3600;
        $payload = base64_encode(json_encode(['seed' => $seedVal, 'exp' => $expiraTs]));
        $sig = hash_hmac('sha256', $payload, __DIR__);
        $token = $payload . '.' . $sig;

        echo json_encode([
            'token'    => $token,
            'expira'   => date('c', $expiraTs),
            'expedido' => date('c'),
        ]);
        exit;
    }

    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Método o acción no permitida']);
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $e->getMessage()]);
}
