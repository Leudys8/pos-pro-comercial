<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($method === 'GET') {
        $businessId = $_GET['business_id'] ?? 1;
        $action = $_GET['action'] ?? '';

        if ($action === 'categories') {
            $stmt = $pdo->prepare("SELECT * FROM categories WHERE business_id = ? ORDER BY name ASC");
            $stmt->execute([$businessId]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } elseif ($action === 'brands') {
            $stmt = $pdo->prepare("SELECT * FROM brands WHERE business_id = ? ORDER BY name ASC");
            $stmt->execute([$businessId]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } else {
            $stmt = $pdo->prepare("
                SELECT p.*, c.name as category_name, b.name as brand_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN brands b ON p.brand_id = b.id
                WHERE p.business_id = ?
                ORDER BY p.name ASC
            ");
            $stmt->execute([$businessId]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        }
    } elseif ($method === 'POST') {
        $businessId = $input['business_id'] ?? 1;
        $action = $_GET['action'] ?? ($input['action'] ?? '');

        if ($action === 'create_category') {
            $name = $input['name'] ?? '';
            $description = $input['description'] ?? '';
            if (empty($name)) throw new Exception("El nombre de la categoría es obligatorio");

            $stmt = $pdo->prepare("INSERT INTO categories (business_id, name, description) VALUES (?, ?, ?)");
            $stmt->execute([$businessId, $name, $description]);
            $catId = $pdo->lastInsertId();

            echo json_encode(['success' => true, 'message' => 'Categoría creada exitosamente', 'id' => $catId]);
            exit;
        }

        $categoryId = !empty($input['category_id']) ? $input['category_id'] : null;
        $brandId = !empty($input['brand_id']) ? $input['brand_id'] : null;
        $barcode = trim($input['barcode'] ?? '');
        $name = trim($input['name'] ?? '');
        $productType = $input['product_type'] ?? 'standard'; // standard, prepared, service
        $costPrice = ($input['cost_price'] !== '' && $input['cost_price'] !== null) ? $input['cost_price'] : 0;
        $salePrice = ($input['sale_price'] !== '' && $input['sale_price'] !== null) ? $input['sale_price'] : 0;
        $wholesalePrice = ($input['wholesale_price'] !== '' && $input['wholesale_price'] !== null) ? $input['wholesale_price'] : null;
        $taxRate = ($input['tax_rate'] !== '' && $input['tax_rate'] !== null) ? (float)$input['tax_rate'] : 18.00;
        $stock = ($input['stock'] !== '' && $input['stock'] !== null) ? $input['stock'] : 0;
        $minStock = ($input['min_stock'] !== '' && $input['min_stock'] !== null) ? $input['min_stock'] : 5;
        $purchaseUnit = $input['purchase_unit'] ?? 'Unidad';
        $saleUnit = $input['sale_unit'] ?? 'Unidad';
        $conversionFactor = $input['conversion_factor'] ?? 1.0000;
        $allowsDecimals = $input['allows_decimals'] ?? 0;
        $hasExpiration = $input['has_expiration'] ?? 0;

        if (empty($name) || empty($barcode) || empty($salePrice)) {
            throw new Exception("Nombre, código de barras y precio de venta son obligatorios");
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO products (business_id, category_id, brand_id, barcode, name, product_type, cost_price, sale_price, wholesale_price, tax_rate, stock, min_stock, purchase_unit, sale_unit, conversion_factor, allows_decimals, has_expiration)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$businessId, $categoryId, $brandId, $barcode, $name, $productType, $costPrice, $salePrice, $wholesalePrice, $taxRate, $stock, $minStock, $purchaseUnit, $saleUnit, $conversionFactor, $allowsDecimals, $hasExpiration]);
        $productId = $pdo->lastInsertId();

        // Registrar movimiento inicial en Kardex (solo si es estándar)
        if ($stock > 0 && $productType === 'standard') {
            $stmtKardex = $pdo->prepare("
                INSERT INTO inventory_movements (business_id, product_id, user_id, type, quantity, previous_stock, new_stock, reason)
                VALUES (?, ?, ?, 'in', ?, 0, ?, 'Inventario inicial')
            ");
            $stmtKardex->execute([$businessId, $productId, 1, $stock, $stock]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Producto registrado exitosamente', 'id' => $productId]);
    } elseif ($method === 'PUT') {
        $id = $input['id'] ?? null;
        if (!$id) throw new Exception("ID de producto no proporcionado");

        $categoryId = !empty($input['category_id']) ? $input['category_id'] : null;
        $brandId = !empty($input['brand_id']) ? $input['brand_id'] : null;
        $barcode = trim($input['barcode'] ?? '');
        $name = trim($input['name'] ?? '');
        $productType = $input['product_type'] ?? 'standard';
        $costPrice = ($input['cost_price'] !== '' && $input['cost_price'] !== null) ? $input['cost_price'] : 0;
        $salePrice = ($input['sale_price'] !== '' && $input['sale_price'] !== null) ? $input['sale_price'] : 0;
        $wholesalePrice = ($input['wholesale_price'] !== '' && $input['wholesale_price'] !== null) ? $input['wholesale_price'] : null;
        $taxRate = ($input['tax_rate'] !== '' && $input['tax_rate'] !== null) ? (float)$input['tax_rate'] : 18.00;
        $minStock = ($input['min_stock'] !== '' && $input['min_stock'] !== null) ? $input['min_stock'] : 5;
        $purchaseUnit = $input['purchase_unit'] ?? 'Unidad';
        $saleUnit = $input['sale_unit'] ?? 'Unidad';
        $conversionFactor = $input['conversion_factor'] ?? 1.0000;
        $allowsDecimals = $input['allows_decimals'] ?? 0;
        $hasExpiration = $input['has_expiration'] ?? 0;

        $stmt = $pdo->prepare("
            UPDATE products
            SET category_id = ?, brand_id = ?, barcode = ?, name = ?, product_type = ?, cost_price = ?, sale_price = ?, wholesale_price = ?, tax_rate = ?, min_stock = ?, purchase_unit = ?, sale_unit = ?, conversion_factor = ?, allows_decimals = ?, has_expiration = ?
            WHERE id = ?
        ");
        $stmt->execute([$categoryId, $brandId, $barcode, $name, $productType, $costPrice, $salePrice, $wholesalePrice, $taxRate, $minStock, $purchaseUnit, $saleUnit, $conversionFactor, $allowsDecimals, $hasExpiration, $id]);

        echo json_encode(['success' => true, 'message' => 'Producto actualizado exitosamente']);
    } elseif ($method === 'DELETE') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception("ID de producto no proporcionado");

        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Producto eliminado exitosamente']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
