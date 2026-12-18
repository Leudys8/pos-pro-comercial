<?php
/**
 * Seeder CLI de menú de prueba para Restaurante de Asados / Parrilla.
 * Crea categorías y platos (Cortes, Guarniciones, Jugos, Bebidas y Postres)
 * y garantiza que exista una caja abierta para poder probar pedidos QR de inmediato.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ejecutar solo desde consola.\n");
}

require_once __DIR__ . '/app/Core/Database.php';

$pdo = Database::getConnection();
$businessId = 1;

$catalog = [
    'Cortes y Asados' => [
        ['ASA-101', 'Churrasco Angus 12oz a la Parrilla', 'prepared', 550, 1150.00, 0],
        ['ASA-102', 'Picaña Importada al Carbón 10oz', 'prepared', 480, 980.00, 0],
        ['ASA-103', 'Costillas BBQ Ahumadas', 'prepared', 400, 850.00, 0],
        ['ASA-104', 'Pechuga de Pollo al Grill', 'prepared', 220, 520.00, 0],
        ['ASA-105', 'Parrillada Mixta (2 Personas)', 'prepared', 850, 1850.00, 0],
        ['ASA-106', 'Longaniza Artesanal Asada', 'prepared', 160, 380.00, 0],
    ],
    'Guarniciones' => [
        ['ASA-201', 'Tostones Crujientes', 'prepared', 50, 150.00, 0],
        ['ASA-202', 'Yuca al Mojo de Ajo', 'prepared', 50, 150.00, 0],
        ['ASA-203', 'Papas Fritas con Romero', 'prepared', 65, 180.00, 0],
        ['ASA-204', 'Vegetales a la Parrilla', 'prepared', 80, 220.00, 0],
    ],
    'Jugos Naturales' => [
        ['ASA-301', 'Jugo de Chinola Natural 16oz', 'prepared', 45, 160.00, 0],
        ['ASA-302', 'Limonada Frappé con Hierbabuena', 'prepared', 55, 180.00, 0],
        ['ASA-303', 'Jugo de Tamarindo Natural', 'prepared', 40, 140.00, 0],
        ['ASA-304', 'Morir Soñando', 'prepared', 70, 200.00, 0],
    ],
    'Bebidas y Cervezas' => [
        ['ASA-401', 'Agua Dasani 500ml', 'standard', 25, 60.00, 48],
        ['ASA-402', 'Coca-Cola Original 20oz', 'standard', 45, 90.00, 36],
        ['ASA-403', 'Cerveza Presidente Pequeña Fría', 'standard', 95, 175.00, 60],
        ['ASA-404', 'Agua con Gas / Club Soda', 'standard', 40, 85.00, 24],
    ],
    'Postres' => [
        ['ASA-501', 'Flan Napolitano Casero', 'prepared', 75, 220.00, 0],
        ['ASA-502', 'Tres Leches de la Casa', 'prepared', 90, 260.00, 0],
        ['ASA-503', 'Brownie Caliente con Helado', 'prepared', 120, 320.00, 0],
    ],
];

$stmtFindCat = $pdo->prepare("SELECT id FROM categories WHERE business_id = ? AND name = ? LIMIT 1");
$stmtInsCat = $pdo->prepare("INSERT INTO categories (business_id, name, description) VALUES (?, ?, ?)");

$stmtUpsertProd = $pdo->prepare("
    INSERT INTO products (business_id, category_id, barcode, name, product_type, is_ingredient, cost_price, sale_price, tax_rate, stock, min_stock, purchase_unit, sale_unit)
    VALUES (?, ?, ?, ?, ?, 0, ?, ?, 18.00, ?, 5, 'Unidad', 'Unidad')
    ON DUPLICATE KEY UPDATE
        category_id = VALUES(category_id),
        name = VALUES(name),
        product_type = VALUES(product_type),
        sale_price = VALUES(sale_price),
        stock = GREATEST(stock, VALUES(stock))
");

$inserted = 0;
foreach ($catalog as $catName => $items) {
    $stmtFindCat->execute([$businessId, $catName]);
    $catId = $stmtFindCat->fetchColumn();
    if (!$catId) {
        $stmtInsCat->execute([$businessId, $catName, "Categoría {$catName}"]);
        $catId = (int)$pdo->lastInsertId();
    }

    foreach ($items as [$code, $name, $type, $cost, $price, $stock]) {
        $stmtUpsertProd->execute([$businessId, $catId, $code, $name, $type, $cost, $price, $stock]);
        $inserted++;
    }
}

// Asegurar que exista una caja abierta para poder probar pedidos QR de inmediato
$stmtCash = $pdo->prepare("SELECT id FROM cash_registers WHERE business_id = ? AND status = 'open' LIMIT 1");
$stmtCash->execute([$businessId]);
if (!$stmtCash->fetch()) {
    $stmtOpen = $pdo->prepare("INSERT INTO cash_registers (business_id, branch_id, user_id, opening_amount, status, notes) VALUES (?, 1, 1, 2000.00, 'open', 'Caja abierta para pruebas Menú QR')");
    $stmtOpen->execute([$businessId]);
}

echo "[OK] Se cargaron {$inserted} platos/bebidas en 5 categorias y la Caja esta abierta para pruebas QR.\n";
