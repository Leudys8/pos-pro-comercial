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

if (!$input || empty($input['items'])) {
    echo json_encode(['success' => false, 'error' => 'El carrito está vacío']);
    exit;
}

$businessId = $input['business_id'] ?? 1;
$branchId = $input['branch_id'] ?? 1;
$customerId = $input['customer_id'] ?? 1;
$customCustomerName = trim($input['customer_name'] ?? '');
$userId = $input['user_id'] ?? 1;
$paymentMethod = $input['payment_method'] ?? 'cash';
$paymentsInput = $input['payments'] ?? [];
$ecfType = $input['ecf_type'] ?? 'TICKET';
$includeTip = !empty($input['include_tip']);
$items = $input['items'];

try {
    $pdo->beginTransaction();

    // 1. Obtener datos del negocio y verificar si tiene DGII habilitado
    $stmtBiz = $pdo->prepare("SELECT * FROM businesses WHERE id = ?");
    $stmtBiz->execute([$businessId]);
    $business = $stmtBiz->fetch() ?: [];
    $dgiiEnabled = !empty($business) ? (int)$business['dgii_enabled'] : 0;

    // 2. Obtener cliente y verificar caja abierta (Auto-abrir si no existe ninguna)
    $stmtCust = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmtCust->execute([$customerId]);
    $customer = $stmtCust->fetch();
    if (!$customer) throw new Exception("Cliente no encontrado");

    $stmtCashReg = $pdo->prepare("SELECT id FROM cash_registers WHERE business_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
    $stmtCashReg->execute([$businessId]);
    $openCash = $stmtCashReg->fetch();

    if (!$openCash) {
        $stmtOpenDefault = $pdo->prepare("INSERT INTO cash_registers (business_id, branch_id, user_id, opening_amount, status, notes) VALUES (?, ?, ?, 0.00, 'open', 'Apertura automática por venta')");
        $stmtOpenDefault->execute([$businessId, $branchId, $userId]);
        $cashRegisterId = $pdo->lastInsertId();
    } else {
        $cashRegisterId = $openCash['id'];
    }

    $subtotal = 0;
    $taxTotal = 0;
    $processedItems = [];
    $ingredientNeeds = [];

    // 3. Validar stock (en productos estándar e insumos de receta), bloquear filas y calcular totales
    foreach ($items as $item) {
        $stmtProd = $pdo->prepare("SELECT * FROM products WHERE id = ? FOR UPDATE");
        $stmtProd->execute([$item['id']]);
        $product = $stmtProd->fetch();

        if (!$product) throw new Exception("Producto ID {$item['id']} no encontrado");

        $productType = $product['product_type'] ?? 'standard';

        // Solo validar stock bloqueante en productos estándares inventariables
        if ($productType === 'standard') {
            if ($product['stock'] < $item['quantity']) {
                throw new Exception("Stock insuficiente para: {$product['name']}. Disponible: {$product['stock']}");
            }
        }

        // Acumular insumos / masas vinculados por receta al producto vendido
        $stmtRec = $pdo->prepare("SELECT ingredient_id, quantity FROM product_recipes WHERE product_id = ?");
        $stmtRec->execute([$product['id']]);
        foreach ($stmtRec->fetchAll() as $rec) {
            $ingId = (int)$rec['ingredient_id'];
            $needed = (float)$rec['quantity'] * (float)$item['quantity'];
            if (!isset($ingredientNeeds[$ingId])) {
                $ingredientNeeds[$ingId] = ['qty' => 0.0, 'sources' => []];
            }
            $ingredientNeeds[$ingId]['qty'] += $needed;
            $ingredientNeeds[$ingId]['sources'][] = ((float)$item['quantity']) . 'x ' . $product['name'];
        }

        $qty = (float)$item['quantity'];
        $useWholesale = !empty($item['use_wholesale']);
        $hasWholesale = $product['wholesale_price'] !== null && (float)$product['wholesale_price'] > 0;
        $grossUnitPrice = ($useWholesale && $hasWholesale) ? (float)$product['wholesale_price'] : (float)$product['sale_price'];
        $itemGross = round($grossUnitPrice * $qty, 2);
        $itemTaxRate = isset($product['tax_rate']) ? (float)$product['tax_rate'] : 18.00;
        // El precio registrado en inventario ya incluye ITBIS: se extrae la base imponible y el impuesto
        $itemSubtotal = $itemTaxRate > 0 ? round($itemGross / (1 + ($itemTaxRate / 100)), 2) : $itemGross;
        $itemTax = round($itemGross - $itemSubtotal, 2);
        $unitBasePrice = $qty > 0 ? round($itemSubtotal / $qty, 2) : $itemSubtotal;

        $subtotal += $itemSubtotal;
        $taxTotal += $itemTax;

        $processedItems[] = [
            'product_id' => $product['id'],
            'product_name' => $product['name'],
            'product_type' => $productType,
            'quantity' => $qty,
            'unit_price' => $unitBasePrice,
            'tax_rate' => $itemTaxRate,
            'tax_amount' => $itemTax,
            'subtotal' => $itemSubtotal,
            'previous_stock' => $product['stock']
        ];
    }

    $tipAmount = $includeTip ? round($subtotal * 0.10, 2) : 0.00;
    $total = round($subtotal + $taxTotal + $tipAmount, 2);

    // Validar disponibilidad de insumos / masas requeridos por receta
    $lockedIngredients = [];
    foreach ($ingredientNeeds as $ingId => $needInfo) {
        $stmtIng = $pdo->prepare("SELECT id, name, stock FROM products WHERE id = ? FOR UPDATE");
        $stmtIng->execute([$ingId]);
        $ingRow = $stmtIng->fetch();
        if (!$ingRow) {
            throw new Exception("Insumo ID {$ingId} vinculado en receta no encontrado");
        }
        $neededQty = (int)round($needInfo['qty']);
        if ($neededQty > 0 && (int)$ingRow['stock'] < $neededQty) {
            throw new Exception("Stock insuficiente del insumo \"{$ingRow['name']}\". Necesario: {$neededQty}, disponible: {$ingRow['stock']}");
        }
        $lockedIngredients[$ingId] = [
            'name' => $ingRow['name'],
            'previous_stock' => (int)$ingRow['stock'],
            'deduct_qty' => $neededQty,
            'reason' => 'Consumo por venta (' . implode(', ', array_unique($needInfo['sources'])) . ')'
        ];
    }

    // Normalizar desglose de pagos (soporta pago único o pago mixto)
    $normalizedPayments = [];
    if ($paymentMethod === 'mixed' || !empty($paymentsInput)) {
        $allowedMethods = ['cash', 'card', 'transfer', 'credit'];
        $sumPayments = 0.0;
        foreach ($paymentsInput as $p) {
            $m = $p['method'] ?? '';
            $amt = round((float)($p['amount'] ?? 0), 2);
            if ($amt > 0 && in_array($m, $allowedMethods, true)) {
                $normalizedPayments[] = ['method' => $m, 'amount' => $amt];
                $sumPayments += $amt;
            }
        }
        if (empty($normalizedPayments) || ($sumPayments + 0.01) < $total) {
            throw new Exception("El monto total de los pagos combinados (RD$" . number_format($sumPayments, 2) . ") es menor al total de la venta (RD$" . number_format($total, 2) . ").");
        }
        // Si hubo devuelta en efectivo, ajustar el efectivo neto aplicado al total exacto de la venta
        $excess = round($sumPayments - $total, 2);
        if ($excess > 0) {
            foreach ($normalizedPayments as &$np) {
                if ($np['method'] === 'cash' && $np['amount'] >= $excess) {
                    $np['amount'] = round($np['amount'] - $excess, 2);
                    break;
                }
            }
            unset($np);
            $normalizedPayments = array_values(array_filter($normalizedPayments, fn($np) => $np['amount'] > 0));
        }
        $paymentMethod = count($normalizedPayments) > 1 ? 'mixed' : $normalizedPayments[0]['method'];
    } else {
        $normalizedPayments[] = ['method' => $paymentMethod, 'amount' => round((float)$total, 2)];
    }

    // Si hay monto a crédito (total o parcial), verificar límite de crédito
    $creditAmount = 0.0;
    foreach ($normalizedPayments as $np) {
        if ($np['method'] === 'credit') {
            $creditAmount += $np['amount'];
        }
    }
    if ($creditAmount > 0) {
        if (($customer['current_balance'] + $creditAmount) > $customer['credit_limit'] && $customer['credit_limit'] > 0) {
            throw new Exception("El cliente ha superado su límite de crédito autorizado");
        }
    }

    // 4. Registrar Venta (Según si DGII está habilitado o es Ticket Comercial Libre)
    $ecfNcf = null;
    $cufe = null;
    $qrUrl = null;
    $ecfStatus = 'not_required';
    $expirationDate = '2027-12-31';
    $xmlPayload = null;
    $storedCustomerName = $customCustomerName !== '' ? $customCustomerName : null;

    if ($dgiiEnabled === 1) {
        if (!isset(DgiiService::SUPPORTED_TYPES[$ecfType])) {
            throw new Exception("Tipo de comprobante e-CF inválido: {$ecfType}");
        }

        // Validar que comprobantes 31, 44 y 45 (o Consumo >= RD$250,000) tengan un cliente con RNC/Cédula real
        $cleanRnc = preg_replace('/\D/', '', $customer['rnc_cedula'] ?? '');
        $hasValidRnc = strlen($cleanRnc) >= 9 && !preg_match('/^0+$/', $cleanRnc);
        if (in_array($ecfType, DgiiService::TYPES_REQUIRING_RNC, true) && !$hasValidRnc) {
            throw new Exception("El comprobante {$ecfType} (" . DgiiService::getTypeName($ecfType) . ") requiere seleccionar un cliente con RNC o Cédula válido.");
        }
        if ($ecfType === '32' && $total >= 250000 && !$hasValidRnc) {
            throw new Exception("Las facturas de Consumo (32) iguales o mayores a RD$250,000 requieren un cliente con RNC o Cédula válido según norma DGII.");
        }

        $seqData = DgiiService::nextEncf($pdo, (int)$businessId, $ecfType);
        $ecfNcf = $seqData['encf'];
        $expirationDate = $seqData['expiration_date'];
        $cufe = $ecfNcf;

        $customerForXml = $customer;
        if ($storedCustomerName !== null) {
            $customerForXml['business_name'] = $storedCustomerName;
        }

        $xmlPayload = DgiiService::buildEcfXml($business, [
            'ecf_type'        => $ecfType,
            'ecf_ncf'         => $ecfNcf,
            'expiration_date' => $expirationDate,
            'payment_method'  => $paymentMethod,
            'subtotal'        => $subtotal,
            'tax_total'       => $taxTotal,
            'tip_amount'      => $tipAmount,
            'total'           => $total,
        ], $processedItems, $customerForXml);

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
            (float)$total,
            date('d-m-Y'),
            $business['dgii_environment'] ?? 'test',
            $customer['rnc_cedula'] ?? null,
            $securityCode,
            $ecfType
        );
        $ecfStatus = 'offline_queued';
    } else {
        $ecfType = 'TICKET';
    }

    $stmtSale = $pdo->prepare("
        INSERT INTO sales (business_id, branch_id, customer_id, customer_name, user_id, cash_register_id, subtotal, tax_total, tip_amount, total, payment_method, ecf_type, ecf_ncf, ecf_cufe, ecf_qr_url, ecf_status, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed')
    ");
    $stmtSale->execute([$businessId, $branchId, $customerId, $storedCustomerName, $userId, $cashRegisterId, $subtotal, $taxTotal, $tipAmount, $total, $paymentMethod, $ecfType, $ecfNcf, $cufe, $qrUrl, $ecfStatus]);
    $saleId = $pdo->lastInsertId();

    // 5. Registrar Items, Descontar Stock y Kardex (solo si es estándar)
    foreach ($processedItems as $pItem) {
        $stmtItem = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, tax_amount, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtItem->execute([$saleId, $pItem['product_id'], $pItem['quantity'], $pItem['unit_price'], $pItem['tax_amount'], $pItem['subtotal']]);

        if ($pItem['product_type'] === 'standard') {
            $newStock = $pItem['previous_stock'] - $pItem['quantity'];
            $stmtUpd = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $stmtUpd->execute([$newStock, $pItem['product_id']]);

            $stmtKardex = $pdo->prepare("
                INSERT INTO inventory_movements (business_id, product_id, user_id, type, quantity, previous_stock, new_stock, reason)
                VALUES (?, ?, ?, 'sale', ?, ?, ?, ?)
            ");
            $stmtKardex->execute([$businessId, $pItem['product_id'], $userId, $pItem['quantity'], $pItem['previous_stock'], $newStock, "Venta ticket #{$saleId}"]);
        }
    }

    // 5b. Descontar insumos / masas vinculados por receta y registrar en Kardex
    foreach ($lockedIngredients as $ingId => $ingData) {
        if ($ingData['deduct_qty'] <= 0) continue;
        $newIngStock = $ingData['previous_stock'] - $ingData['deduct_qty'];
        $stmtUpdIng = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
        $stmtUpdIng->execute([$newIngStock, $ingId]);

        $stmtIngKardex = $pdo->prepare("
            INSERT INTO inventory_movements (business_id, product_id, user_id, type, quantity, previous_stock, new_stock, reason)
            VALUES (?, ?, ?, 'sale', ?, ?, ?, ?)
        ");
        $stmtIngKardex->execute([$businessId, $ingId, $userId, $ingData['deduct_qty'], $ingData['previous_stock'], $newIngStock, "Ticket #{$saleId} - " . $ingData['reason']]);
    }

    // 6. Guardar desglose de pagos y, si hubo crédito, actualizar balance del cliente
    $stmtPay = $pdo->prepare("INSERT INTO sale_payments (sale_id, payment_method, amount) VALUES (?, ?, ?)");
    foreach ($normalizedPayments as $np) {
        $stmtPay->execute([$saleId, $np['method'], $np['amount']]);
    }
    if ($creditAmount > 0) {
        $stmtCred = $pdo->prepare("UPDATE customers SET current_balance = current_balance + ? WHERE id = ?");
        $stmtCred->execute([$creditAmount, $customerId]);
    }

    // 7. Si DGII está activo, encolar XML oficial e-CF (firmado si hay .pfx)
    if ($dgiiEnabled === 1 && $xmlPayload !== null) {
        $stmtQueue = $pdo->prepare("INSERT INTO dgii_ecf_queue (business_id, sale_id, ecf_type, payload_xml, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmtQueue->execute([$businessId, $saleId, $ecfType, $xmlPayload]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => $dgiiEnabled === 1 ? "Venta procesada ({$ecfNcf}) y e-CF encolado correctamente" : 'Venta procesada y Ticket Comercial emitido correctamente',
        'sale_id' => $saleId,
        'total' => number_format($total, 2),
        'ecf_ncf' => $ecfNcf,
        'cufe' => $cufe,
        'dgii_enabled' => $dgiiEnabled
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
