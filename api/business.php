<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/services/DgiiService.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$businessId = (int)($_GET['business_id'] ?? 1);

try {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM businesses WHERE id = ?");
        $stmt->execute([$businessId]);
        $business = $stmt->fetch();

        if (!$business) {
            throw new Exception("Negocio no encontrado");
        }

        $certStatus = DgiiService::checkCertificate(
            $business['dgii_certificate_path'] ?? null,
            $business['dgii_certificate_password'] ?? null
        );
        $hasCertFile = !empty($business['dgii_certificate_path']) && file_exists($business['dgii_certificate_path']);
        $hasPassword = !empty($business['dgii_certificate_password']);

        // No exponer contraseña real ni ruta absoluta completa innecesariamente
        unset($business['dgii_certificate_password']);
        $business['has_certificate_file'] = $hasCertFile;
        $business['has_certificate_password'] = $hasPassword;
        $business['certificate_ready'] = $certStatus['ready'];
        $business['certificate_message'] = $certStatus['ready'] ? 'Certificado digital válido y listo para firmar' : ($certStatus['reason'] ?? 'No configurado');

        $stmtSeq = $pdo->prepare("SELECT * FROM dgii_sequences WHERE business_id = ? ORDER BY ecf_type ASC");
        $stmtSeq->execute([$businessId]);
        $sequences = $stmtSeq->fetchAll();

        echo json_encode([
            'success'   => true,
            'data'      => $business,
            'sequences' => $sequences,
            'endpoints' => DgiiService::getEndpoints($business['dgii_environment'] ?? 'test'),
        ]);
    } elseif ($method === 'POST' && $action === 'upload_certificate') {
        $certPassword = $_POST['certificate_password'] ?? null;

        $stmtCurr = $pdo->prepare("SELECT dgii_certificate_path, dgii_certificate_password FROM businesses WHERE id = ?");
        $stmtCurr->execute([$businessId]);
        $curr = $stmtCurr->fetch() ?: [];

        $certPath = $curr['dgii_certificate_path'] ?? null;
        $finalPassword = ($certPassword !== null && $certPassword !== '') ? $certPassword : ($curr['dgii_certificate_password'] ?? '');

        if (!empty($_FILES['certificate']['tmp_name'])) {
            $origName = $_FILES['certificate']['name'] ?? 'cert.pfx';
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, ['pfx', 'p12'], true)) {
                throw new Exception("Solo se permiten certificados en formato .pfx o .p12");
            }

            $certsDir = __DIR__ . '/../storage/certs';
            if (!is_dir($certsDir)) {
                mkdir($certsDir, 0750, true);
            }
            $htaccess = $certsDir . '/.htaccess';
            if (!file_exists($htaccess)) {
                file_put_contents($htaccess, "Require all denied\nDeny from all\n");
            }

            $destPath = $certsDir . "/cert_biz_{$businessId}.pfx";
            if (!move_uploaded_file($_FILES['certificate']['tmp_name'], $destPath)) {
                throw new Exception("No se pudo guardar el archivo del certificado");
            }
            $certPath = $destPath;
        }

        if (empty($certPath) || !file_exists($certPath)) {
            throw new Exception("Seleccione un archivo .pfx o .p12 para subir");
        }

        $check = DgiiService::checkCertificate($certPath, $finalPassword);
        if (!$check['ready']) {
            throw new Exception($check['reason'] ?? "No se pudo validar el certificado");
        }

        $stmtUpd = $pdo->prepare("UPDATE businesses SET dgii_certificate_path = ?, dgii_certificate_password = ? WHERE id = ?");
        $stmtUpd->execute([$certPath, $finalPassword, $businessId]);

        echo json_encode([
            'success' => true,
            'message' => 'Certificado digital verificado y guardado correctamente'
        ]);
    } elseif ($method === 'PUT') {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        if ($action === 'sequences') {
            $sequences = $input['sequences'] ?? [];
            if (empty($sequences)) {
                throw new Exception("No se recibieron secuencias para actualizar");
            }
            $stmtUpd = $pdo->prepare("
                UPDATE dgii_sequences
                SET current_number = ?, max_number = ?, expiration_date = ?, is_active = ?
                WHERE id = ? AND business_id = ?
            ");
            foreach ($sequences as $seq) {
                $currNum = max(0, (int)($seq['current_number'] ?? 0));
                $maxNum = max(1, (int)($seq['max_number'] ?? 100000));
                if ($currNum > $maxNum) {
                    throw new Exception("El número actual no puede superar el rango máximo en {$seq['prefix']}");
                }
                $expDate = !empty($seq['expiration_date']) ? $seq['expiration_date'] : '2027-12-31';
                $isActive = !empty($seq['is_active']) ? 1 : 0;
                $stmtUpd->execute([$currNum, $maxNum, $expDate, $isActive, (int)$seq['id'], $businessId]);
            }
            echo json_encode(['success' => true, 'message' => 'Secuencias e-NCF actualizadas correctamente']);
            exit;
        }

        $stmtCurr = $pdo->prepare("SELECT * FROM businesses WHERE id = ?");
        $stmtCurr->execute([$businessId]);
        $curr = $stmtCurr->fetch();
        if (!$curr) throw new Exception("Negocio no encontrado");

        $dgiiEnabled = isset($input['dgii_enabled']) ? (int)$input['dgii_enabled'] : (int)$curr['dgii_enabled'];
        $businessName = trim($input['business_name'] ?? $curr['business_name']);
        $tradeName = trim($input['trade_name'] ?? ($curr['trade_name'] ?? ''));
        $rnc = trim($input['rnc'] ?? $curr['rnc']);
        $address = trim($input['address'] ?? ($curr['address'] ?? ''));
        $phone = trim($input['phone'] ?? ($curr['phone'] ?? ''));
        $email = trim($input['email'] ?? ($curr['email'] ?? ''));
        $environment = ($input['dgii_environment'] ?? $curr['dgii_environment'] ?? 'test') === 'production' ? 'production' : 'test';

        if ($businessName === '' || $rnc === '') {
            throw new Exception("Razón social y RNC son obligatorios");
        }

        $stmt = $pdo->prepare("
            UPDATE businesses
            SET business_name = ?, trade_name = ?, rnc = ?, address = ?, phone = ?, email = ?, dgii_enabled = ?, dgii_environment = ?
            WHERE id = ?
        ");
        $stmt->execute([$businessName, $tradeName ?: null, $rnc, $address, $phone ?: null, $email ?: null, $dgiiEnabled, $environment, $businessId]);

        echo json_encode(['success' => true, 'message' => 'Configuración fiscal del negocio actualizada']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
