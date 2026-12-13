<?php
/**
 * Script CLI para limpiar facturas, órdenes, movimientos de caja y turnos de prueba,
 * dejando el inventario, clientes, usuarios, configuración del negocio y secuencias listos
 * para iniciar operaciones reales (con la caja cerrada para abrirla desde cero).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Acceso denegado: este script solo puede ejecutarse desde consola.\n");
}

require_once __DIR__ . '/app/Core/Database.php';

try {
    $pdo = Database::getConnection();

    $tablesToClear = [
        'sale_payments',
        'sale_items',
        'dgii_ecf_queue',
        'dgii_received_ecf',
        'dgii_auth_seeds',
        'kitchen_order_items',
        'kitchen_orders',
        'cash_movements',
        'cash_registers',
        'sales',
        'inventory_movements',
    ];

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($tablesToClear as $table) {
        $stmtExists = $pdo->query("SHOW TABLES LIKE '{$table}'");
        if ($stmtExists->rowCount() > 0) {
            $pdo->exec("TRUNCATE TABLE `{$table}`");
        }
    }
    $pdo->exec('UPDATE customers SET current_balance = 0.00');
    $pdo->exec('UPDATE dgii_sequences SET current_number = 0');
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    echo "[OK] Facturas, ordenes, movimientos y turnos de caja limpiados.\n";
    echo "[OK] Productos, clientes, usuarios y configuracion del negocio conservados.\n";
    echo "[OK] La caja quedo cerrada para abrirse nuevamente al iniciar.\n";
} catch (Throwable $e) {
    if (isset($pdo)) {
        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        } catch (Throwable $ignored) {
        }
    }
    fwrite(STDERR, "[ERROR] " . $e->getMessage() . "\n");
    exit(1);
}
