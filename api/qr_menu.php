<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'menu';
$input = json_decode(file_get_contents('php://input'), true) ?: [];

function qrClientIp(): string {
    $raw = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''));
    return trim(explode(',', $raw)[0]);
}

function isRestaurantWifiOrLan(string $ip, ?string $savedPublicIp): bool {
    if ($ip === '' || $ip === '127.0.0.1' || $ip === '::1') {
        return true;
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return true; // Red local 192.168.x.x / 10.x.x.x / 172.16-31.x.x
    }
    if (!empty($savedPublicIp) && trim($savedPublicIp) === $ip) {
        return true; // Misma IP pública del Wi-Fi del restaurante a través de Cloudflare Tunnel
    }
    return false;
}

function haversineDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $earthRadius = 6371000.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLng / 2) * sin($dLng / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c;
}

try {
    $businessId = 1;
    $mesa = (int)($_GET['mesa'] ?? ($input['mesa'] ?? 0));
    $token = trim($_GET['k'] ?? ($input['k'] ?? ''));

    if ($mesa <= 0 || $token === '') {
        throw new Exception("Enlace QR incompleto. Por favor vuelve a escanear el código QR de tu mesa.");
    }

    $stmtBiz = $pdo->prepare("SELECT * FROM businesses WHERE id = ?");
    $stmtBiz->execute([$businessId]);
    $biz = $stmtBiz->fetch();
    if (!$biz) {
        throw new Exception("Establecimiento no disponible.");
    }
    if ((int)($biz['qr_ordering_enabled'] ?? 1) !== 1) {
        throw new Exception("Los pedidos por QR están desactivados temporalmente. Solicita atención a tu mesero.");
    }
    if ($mesa > (int)($biz['tables_count'] ?? 15)) {
        throw new Exception("Esta mesa no está habilitada.");
    }

    $stmtTbl = $pdo->prepare("SELECT * FROM restaurant_tables WHERE business_id = ? AND table_number = ? AND is_active = 1");
    $stmtTbl->execute([$businessId, $mesa]);
    $tableRow = $stmtTbl->fetch();
    if (!$tableRow || !hash_equals((string)$tableRow['qr_token'], $token)) {
        throw new Exception("Código QR inválido o actualizado. Pide al mesero el código vigente de la Mesa {$mesa}.");
    }

    $stmtCash = $pdo->prepare("SELECT id FROM cash_registers WHERE business_id = ? AND status = 'open' LIMIT 1");
    $stmtCash->execute([$businessId]);
    $cashOpen = (bool)$stmtCash->fetch();

    $clientIp = qrClientIp();
    $wifiVerified = isRestaurantWifiOrLan($clientIp, $biz['qr_local_public_ip'] ?? null);
    $geofenceConfigured = (int)($biz['qr_geofence_enabled'] ?? 0) === 1 && $biz['qr_lat'] !== null && $biz['qr_lng'] !== null;
    $geofenceRequired = $geofenceConfigured && !$wifiVerified;
    $tableName = 'Mesa ' . $mesa;

    if ($method === 'GET') {
        $stmtProd = $pdo->prepare("
            SELECT p.id, p.name, p.sale_price, p.product_type, p.stock, p.sale_unit, c.name as category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.business_id = ? AND p.is_ingredient = 0
              AND (p.product_type != 'standard' OR p.stock > 0)
            ORDER BY c.name ASC, p.name ASC
        ");
        $stmtProd->execute([$businessId]);
        $products = $stmtProd->fetchAll();

        $categories = [];
        foreach ($products as $pr) {
            $cat = $pr['category_name'] ?: 'Menú';
            if (!in_array($cat, $categories, true)) {
                $categories[] = $cat;
            }
        }

        // Consultar si la mesa tiene una orden activa en curso
        $stmtOrd = $pdo->prepare("
            SELECT id, guest_name, status, notes, bill_requested, created_at
            FROM kitchen_orders
            WHERE business_id = ? AND table_or_customer = ? AND status IN ('pending', 'preparing', 'ready')
            ORDER BY id DESC LIMIT 1
        ");
        $stmtOrd->execute([$businessId, $tableName]);
        $activeOrder = $stmtOrd->fetch() ?: null;

        if ($activeOrder) {
            $stmtItems = $pdo->prepare("SELECT product_name, quantity, unit_price, item_notes FROM kitchen_order_items WHERE order_id = ? ORDER BY id ASC");
            $stmtItems->execute([$activeOrder['id']]);
            $activeOrder['items'] = $stmtItems->fetchAll();
        }

        echo json_encode([
            'success'           => true,
            'business_name'     => $biz['trade_name'] ?: $biz['business_name'],
            'phone'             => $biz['phone'] ?? '',
            'table_number'      => $mesa,
            'table_label'       => $tableName,
            'cash_open'         => $cashOpen,
            'wifi_verified'     => $wifiVerified,
            'geofence_required' => $geofenceRequired,
            'radius_meters'     => (int)($biz['qr_radius_meters'] ?? 150),
            'categories'        => $categories,
            'products'          => $products,
            'active_order'      => $activeOrder,
        ]);
    } elseif ($method === 'POST') {
        if ($action === 'request_bill') {
            $stmtOrd = $pdo->prepare("
                SELECT id FROM kitchen_orders
                WHERE business_id = ? AND table_or_customer = ? AND status IN ('pending', 'preparing', 'ready')
                ORDER BY id DESC LIMIT 1
            ");
            $stmtOrd->execute([$businessId, $tableName]);
            $ord = $stmtOrd->fetch();
            if (!$ord) {
                throw new Exception("No hay una cuenta activa abierta en esta mesa.");
            }
            $stmtUpd = $pdo->prepare("UPDATE kitchen_orders SET bill_requested = 1 WHERE id = ?");
            $stmtUpd->execute([$ord['id']]);

            echo json_encode(['success' => true, 'message' => "¡Listo! Avisamos al personal para llevar la cuenta a la {$tableName}."]);
            exit;
        }

        if ($action !== 'place_order') {
            throw new Exception("Acción no válida");
        }

        if (!$cashOpen) {
            throw new Exception("En este momento no estamos recibiendo pedidos por QR (turno cerrado). Consulta a tu mesero.");
        }

        // Validación de ubicación GPS si no está en el Wi-Fi del local y la geocerca está activa
        if ($geofenceRequired) {
            if (!isset($input['lat']) || !isset($input['lng']) || !is_numeric($input['lat']) || !is_numeric($input['lng'])) {
                throw new Exception("Para ordenar con datos móviles debes permitir la ubicación GPS para confirmar que estás en el restaurante.");
            }
            $dist = haversineDistanceMeters(
                (float)$biz['qr_lat'],
                (float)$biz['qr_lng'],
                (float)$input['lat'],
                (float)$input['lng']
            );
            $allowedRadius = max(30, (int)($biz['qr_radius_meters'] ?? 150));
            if ($dist > $allowedRadius) {
                throw new Exception("Ubicación fuera del establecimiento (" . round($dist) . " m). Debes estar dentro del local para ordenar en mesa.");
            }
        }

        $guestName = mb_substr(trim($input['guest_name'] ?? ''), 0, 80);
        if ($guestName === '') {
            throw new Exception("Por favor escribe tu nombre para identificar tu pedido.");
        }

        $itemsInput = is_array($input['items'] ?? null) ? $input['items'] : [];
        $notes = mb_substr(trim($input['notes'] ?? ''), 0, 220);
        if (empty($itemsInput)) {
            throw new Exception("Agrega al menos un plato o bebida antes de enviar tu orden.");
        }

        $pdo->beginTransaction();

        // Verificar orden abierta existente y aplicar enfriamiento anti-spam (12s)
        $stmtExisting = $pdo->prepare("
            SELECT * FROM kitchen_orders
            WHERE business_id = ? AND table_or_customer = ? AND status IN ('pending', 'preparing', 'ready')
            ORDER BY id DESC LIMIT 1 FOR UPDATE
        ");
        $stmtExisting->execute([$businessId, $tableName]);
        $existingOrder = $stmtExisting->fetch();

        if ($existingOrder && !empty($existingOrder['updated_at'])) {
            $elapsedSec = time() - strtotime($existingOrder['updated_at']);
            if ($elapsedSec >= 0 && $elapsedSec < 12) {
                throw new Exception("Tu pedido anterior acaba de enviarse. Espera unos segundos antes de agregar más platos.");
            }
        }

        // Validar productos directamente contra la base de datos
        $validatedItems = [];
        $totalUnits = 0;
        $stmtProdCheck = $pdo->prepare("SELECT id, name, sale_price, product_type, is_ingredient, stock FROM products WHERE id = ? AND business_id = ?");

        foreach ($itemsInput as $it) {
            $pId = (int)($it['id'] ?? 0);
            $qty = (int)($it['quantity'] ?? 0);
            if ($pId <= 0 || $qty <= 0) continue;

            $stmtProdCheck->execute([$pId, $businessId]);
            $dbProd = $stmtProdCheck->fetch();
            if (!$dbProd || (int)$dbProd['is_ingredient'] === 1) {
                throw new Exception("Uno de los productos seleccionados ya no está disponible.");
            }
            if ($dbProd['product_type'] === 'standard' && (int)$dbProd['stock'] < $qty) {
                throw new Exception("Stock insuficiente para \"{$dbProd['name']}\" (disponible: {$dbProd['stock']}).");
            }
            $totalUnits += $qty;
            if ($totalUnits > 25) {
                throw new Exception("Para pedidos mayores a 25 unidades, por favor solicita asistencia directa a tu mesero.");
            }

            $itemNote = mb_substr(trim($it['item_notes'] ?? ''), 0, 140);
            $validatedItems[] = [
                'product_id'   => (int)$dbProd['id'],
                'product_name' => $dbProd['name'],
                'quantity'     => $qty,
                'unit_price'   => (float)$dbProd['sale_price'],
                'item_notes'   => $itemNote !== '' ? $itemNote : null,
            ];
        }

        if (empty($validatedItems)) {
            throw new Exception("No hay platos válidos en el pedido.");
        }

        if ($existingOrder) {
            $orderId = (int)$existingOrder['id'];
            $wasAlreadyStarted = ($existingOrder['status'] !== 'pending');
            $newStatus = $existingOrder['status'] === 'ready' ? 'preparing' : $existingOrder['status'];
            $mergedNotes = $existingOrder['notes'];
            if ($notes !== '') {
                $mergedNotes = $mergedNotes ? ($mergedNotes . ' | ' . $notes) : $notes;
            }
            $prevGuest = trim((string)($existingOrder['guest_name'] ?? ''));
            $isNewPersonOnTable = ($prevGuest !== '' && stripos($prevGuest, $guestName) === false);
            $mergedGuest = $prevGuest === ''
                ? $guestName
                : ($isNewPersonOnTable ? mb_substr($prevGuest . ' / ' . $guestName, 0, 120) : $prevGuest);

            foreach ($validatedItems as &$viRef) {
                $tags = [];
                if ($wasAlreadyStarted) $tags[] = '+Extra';
                if ($isNewPersonOnTable) $tags[] = $guestName;
                if (!empty($tags)) {
                    $prefix = '[' . implode(' · ', $tags) . ']';
                    $viRef['item_notes'] = $viRef['item_notes']
                        ? ($prefix . ' ' . $viRef['item_notes'])
                        : $prefix;
                }
            }
            unset($viRef);

            $stmtUpdOrd = $pdo->prepare("UPDATE kitchen_orders SET status = ?, source = 'qr', guest_name = ?, notes = ? WHERE id = ?");
            $stmtUpdOrd->execute([$newStatus, $mergedGuest, $mergedNotes, $orderId]);
        } else {
            $stmtUser = $pdo->prepare("SELECT id FROM users WHERE business_id = ? ORDER BY id ASC LIMIT 1");
            $stmtUser->execute([$businessId]);
            $defaultUserId = (int)($stmtUser->fetchColumn() ?: 1);

            $stmtInsOrd = $pdo->prepare("
                INSERT INTO kitchen_orders (business_id, user_id, order_type, source, bill_requested, table_or_customer, guest_name, notes, status)
                VALUES (?, ?, 'mesa', 'qr', 0, ?, ?, ?, 'pending')
            ");
            $stmtInsOrd->execute([$businessId, $defaultUserId, $tableName, $guestName, $notes !== '' ? $notes : null]);
            $orderId = (int)$pdo->lastInsertId();
        }

        $stmtInsItem = $pdo->prepare("
            INSERT INTO kitchen_order_items (order_id, product_id, product_name, quantity, unit_price, item_notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        foreach ($validatedItems as $vi) {
            $stmtInsItem->execute([$orderId, $vi['product_id'], $vi['product_name'], $vi['quantity'], $vi['unit_price'], $vi['item_notes']]);
        }

        $pdo->commit();

        echo json_encode([
            'success'  => true,
            'order_id' => $orderId,
            'message'  => "¡Pedido enviado a cocina para la {$tableName}!",
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
