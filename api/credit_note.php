<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/services/DgiiService.php';

$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$origSaleId = (int)($input['sale_id'] ?? 0);
$userId = (int)($input['user_id'] ?? 1);
$reason = trim($input['reason'] ?? 'Anulación / Devolución de factura');

if (!$origSaleId) {
    echo json_encode(['success' => false, 'error' => 'ID de venta original no proporcionado']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtSale = $pdo->prepare("SELECT * FROM sales WHERE id = ? FOR UPDATE");
    $stmtSale->execute([$origSaleId]);
    $origSale = $stmtSale->fetch();

    if (!$origSale) {
        throw new Exception("Venta #{$origSaleId} no encontrada");
    }
    if ($origSale['status'] === 'cancelled') {
        throw new Exception("La venta #{$origSaleId} ya fue anulada anteriormente");
    }
    if ($origSale['ecf_type'] === '34') {
        throw new Exception("No se puede emitir una Nota de Crédito sobre otra Nota de Crédito");
    }

    $businessId = (int)$origSale['business_id'];
    $stmtBiz = $pdo->prepare("SELECT * FROM businesses WHERE id = ?");
    $stmtBiz->execute([$businessId]);
    $business = $stmtBiz->fetch() ?: [];
    $dgiiEnabled = !empty($business) ? (int)$business['dgii_enabled'] : 0;

    $stmtCust = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmtCust->execute([$origSale['customer_id']]);
    $customer = $stmtCust->fetch() ?: ['business_name' => 'Consumidor Final', 'rnc_cedula' => '000000000'];

    $stmtItems = $pdo->prepare("
        SELECT si.*, p.name as product_name, p.product_type, p.tax_rate, p.stock
        FROM sale_items si
        LEFT JOIN products p ON si.product_id = p.id
        WHERE si.sale_id = ?
    ");
    $stmtItems->execute([$origSaleId]);
    $origItems = $stmtItems->fetchAll();

    if (empty($origItems)) {
        throw new Exception("La venta original no tiene artículos registrados");
    }

    $ecfType = $dgiiEnabled === 1 ? '34' : 'TICKET';
    $ecfNcf = null;
    $cufe = null;
    $qrUrl = null;
    $ecfStatus = 'not_required';
    $expirationDate = '2027-12-31';
    $xmlPayload = null;

    if ($dgiiEnabled === 1) {
        $seqData = DgiiService::nextEncf($pdo, $businessId, '34');
        $ecfNcf = $seqData['encf'];
        $expirationDate = $seqData['expiration_date'];
        $cufe = $ecfNcf;

        $customerForXml = $customer;
        if (!empty($origSale['customer_name'])) {
            $customerForXml['business_name'] = $origSale['customer_name'];
        }

        $xmlPayload = DgiiService::buildEcfXml($business, [
            'ecf_type'          => '34',
            'ecf_ncf'           => $ecfNcf,
            'expiration_date'   => $expirationDate,
            'payment_method'    => $origSale['payment_method'],
            'subtotal'          => $origSale['subtotal'],
            'tax_total'         => $origSale['tax_total'],
            'tip_amount'        => $origSale['tip_amount'] ?? 0,
            'total'             => $origSale['total'],
            'reference_ncf'     => $origSale['ecf_ncf'] ?: $origSale['ecf_cufe'],
            'reference_date'    => $origSale['created_at'],
            'modification_code' => '1',
        ], $origItems, $customerForXml);

        $securityCode = '000000';
        $certStatus = DgiiService::checkCertificate($business['dgii_certificate_path'] ?? null, $business['dgii_certificate_password'] ?? null);
        if ($certStatus['ready']) {
            $signed = DgiiService::signXml($xmlPayload, $certStatus['certs']);
            $xmlPayload = $signed['xml'];
            $securityCode = $signed['security_code'];
        }

        $qrUrl = DgiiService::buildQrUrl(
            $business['rnc'] ?? '130999991',
            $ecfNcf,
            (float)$origSale['total'],
            date('d-m-Y'),
            $business['dgii_environment'] ?? 'test',
            $customer['rnc_cedula'] ?? null,
            $securityCode,
            '34'
        );
        $ecfStatus = 'offline_queued';
    }

    // 1. Insertar Nota de Crédito (34) o registro de anulación
    $stmtNc = $pdo->prepare("
        INSERT INTO sales (business_id, branch_id, customer_id, customer_name, user_id, cash_register_id, subtotal, tax_total, tip_amount, total, payment_method, ecf_type, ecf_ncf, ecf_cufe, ecf_qr_url, ecf_status, reference_sale_id, reference_ncf, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed')
    ");
    $stmtNc->execute([
        $businessId,
        $origSale['branch_id'],
        $origSale['customer_id'],
        $origSale['customer_name'],
        $userId,
        $origSale['cash_register_id'],
        $origSale['subtotal'],
        $origSale['tax_total'],
        $origSale['tip_amount'] ?? 0,
        $origSale['total'],
        $origSale['payment_method'],
        $ecfType,
        $ecfNcf,
        $cufe,
        $qrUrl,
        $ecfStatus,
        $origSaleId,
        $origSale['ecf_ncf'] ?: ('#' . $origSaleId)
    ]);
    $ncId = (int)$pdo->lastInsertId();

    // 2. Copiar ítems y devolver stock al inventario (productos estándar)
    $stmtInsItem = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, tax_amount, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($origItems as $it) {
        $stmtInsItem->execute([$ncId, $it['product_id'], $it['quantity'], $it['unit_price'], $it['tax_amount'], $it['subtotal']]);

        if (($it['product_type'] ?? 'standard') === 'standard') {
            $prevStock = (float)$it['stock'];
            $newStock = $prevStock + (float)$it['quantity'];
            $stmtUpdProd = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $stmtUpdProd->execute([$newStock, $it['product_id']]);

            $stmtKardex = $pdo->prepare("
                INSERT INTO inventory_movements (business_id, product_id, user_id, type, quantity, previous_stock, new_stock, reason)
                VALUES (?, ?, ?, 'in', ?, ?, ?, ?)
            ");
            $stmtKardex->execute([$businessId, $it['product_id'], $userId, $it['quantity'], $prevStock, $newStock, "Nota Crédito #{$ncId} (anula #{$origSaleId}): {$reason}"]);
        }

        // Devolver también insumos / masas vinculados por receta al producto
        $stmtRec = $pdo->prepare("SELECT pr.ingredient_id, pr.quantity, ing.stock as ing_stock FROM product_recipes pr JOIN products ing ON pr.ingredient_id = ing.id WHERE pr.product_id = ?");
        $stmtRec->execute([$it['product_id']]);
        foreach ($stmtRec->fetchAll() as $rec) {
            $returnQty = (int)round((float)$rec['quantity'] * (float)$it['quantity']);
            if ($returnQty <= 0) continue;
            $prevIng = (int)$rec['ing_stock'];
            $newIng = $prevIng + $returnQty;
            $stmtUpdIng = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $stmtUpdIng->execute([$newIng, $rec['ingredient_id']]);

            $stmtIngKardex = $pdo->prepare("
                INSERT INTO inventory_movements (business_id, product_id, user_id, type, quantity, previous_stock, new_stock, reason)
                VALUES (?, ?, ?, 'in', ?, ?, ?, ?)
            ");
            $stmtIngKardex->execute([$businessId, $rec['ingredient_id'], $userId, $returnQty, $prevIng, $newIng, "Devolución insumo NC #{$ncId} (anula #{$origSaleId})"]);
        }
    }

    // 3. Si hubo crédito en la venta original, rebajar balance del cliente
    $stmtCredPays = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM sale_payments WHERE sale_id = ? AND payment_method = 'credit'");
    $stmtCredPays->execute([$origSaleId]);
    $creditAmount = (float)$stmtCredPays->fetchColumn();
    if ($creditAmount == 0.0 && $origSale['payment_method'] === 'credit') {
        $creditAmount = (float)$origSale['total'];
    }
    if ($creditAmount > 0 && !empty($origSale['customer_id'])) {
        $stmtCred = $pdo->prepare("UPDATE customers SET current_balance = GREATEST(0, current_balance - ?) WHERE id = ?");
        $stmtCred->execute([$creditAmount, $origSale['customer_id']]);
    }

    // 4. Marcar venta original como anulada
    $stmtCancelOrig = $pdo->prepare("UPDATE sales SET status = 'cancelled' WHERE id = ?");
    $stmtCancelOrig->execute([$origSaleId]);

    // 5. Encolar XML e-CF (34) si DGII está activo
    if ($dgiiEnabled === 1 && $xmlPayload !== null) {
        $stmtQueue = $pdo->prepare("INSERT INTO dgii_ecf_queue (business_id, sale_id, ecf_type, payload_xml, status) VALUES (?, ?, '34', ?, 'pending')");
        $stmtQueue->execute([$businessId, $ncId, $xmlPayload]);
    }

    $pdo->commit();

    echo json_encode([
        'success'        => true,
        'message'        => $dgiiEnabled === 1 ? "Nota de Crédito {$ecfNcf} emitida y encolada para DGII" : "Venta #{$origSaleId} anulada correctamente",
        'credit_note_id' => $ncId,
        'ecf_ncf'        => $ecfNcf,
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
