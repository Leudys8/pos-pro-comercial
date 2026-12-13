<?php
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/services/DgiiService.php';

$pdo = Database::getConnection();
$saleId = $_GET['id'] ?? null;

if (!$saleId) {
    die("ID de venta no proporcionado");
}

// 1. Obtener datos de la venta y cliente
$stmt = $pdo->prepare("
    SELECT s.*, c.business_name as registered_customer_name, c.rnc_cedula, b.business_name, b.trade_name, b.rnc, b.address, b.phone, b.dgii_enabled
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN businesses b ON s.business_id = b.id
    WHERE s.id = ?
");
$stmt->execute([$saleId]);
$sale = $stmt->fetch();

if (!$sale) {
    die("Venta no encontrada");
}

// 2. Obtener items de la venta
$stmtItems = $pdo->prepare("
    SELECT si.*, p.name as product_name, p.sale_unit
    FROM sale_items si
    LEFT JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
");
$stmtItems->execute([$saleId]);
$items = $stmtItems->fetchAll();

// 3. Obtener desglose de pagos (si aplica pago mixto)
$stmtPays = $pdo->prepare("SELECT payment_method, amount FROM sale_payments WHERE sale_id = ? ORDER BY id ASC");
$stmtPays->execute([$saleId]);
$salePayments = $stmtPays->fetchAll();
$methodLabels = ['cash' => 'Efectivo', 'card' => 'Tarjeta', 'transfer' => 'Transferencia', 'credit' => 'Crédito', 'mixed' => 'Mixto'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket de Venta #<?= $sale['id'] ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: 80mm auto;
            margin: 0mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #000;
        }
        @media print {
            html, body {
                width: 72mm !important;
                max-width: 72mm !important;
                min-height: 0 !important;
                height: auto !important;
                margin: 0 !important;
                padding: 1mm 1.5mm !important;
                background: #fff !important;
                display: block !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .ticket-box {
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                background: #fff !important;
            }
            .no-print {
                display: none !important;
            }
            * {
                color: #000 !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col items-center p-4">

    <!-- Botón No Imprimible para Cerrar o Volver al POS -->
    <div class="no-print mb-4 flex space-x-3">
        <button onclick="window.print()" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-4 py-2 rounded-xl shadow text-sm">
            🖨️ Imprimir Ticket
        </button>
        <button onclick="window.close()" class="bg-slate-700 hover:bg-slate-600 text-white px-4 py-2 rounded-xl text-sm">
            Cerrar Pestaña
        </button>
    </div>

    <!-- Ticket Térmico 80mm (72mm área imprimible) -->
    <div class="ticket-box bg-white text-black p-3 w-[80mm] shadow-2xl rounded-xl border border-slate-300 text-xs leading-snug font-medium">

        <!-- Encabezado -->
        <div class="text-center mb-3">
            <h2 class="font-bold text-sm uppercase"><?= htmlspecialchars($sale['trade_name'] ?: $sale['business_name'] ?: 'Comercial Pro') ?></h2>
            <p>RNC: <?= htmlspecialchars($sale['rnc'] ?: '130999991') ?></p>
            <p><?= htmlspecialchars($sale['address'] ?: 'Santo Domingo, Rep. Dom.') ?></p>
            <p>Tel: <?= htmlspecialchars($sale['phone'] ?: '809-555-1234') ?></p>
        </div>

        <!-- Identificación Fiscal / Comercial -->
        <div class="border-t border-b border-black py-1.5 my-2 text-[11px] space-y-0.5">
            <p class="font-bold text-center">
                <?php if ($sale['dgii_enabled'] == 1): ?>
                    <?= strtoupper(htmlspecialchars(DgiiService::getTypeName($sale['ecf_type'] ?? '32'))) ?>
                <?php else: ?>
                    TICKET DE VENTA COMERCIAL
                <?php endif; ?>
            </p>
            <p><strong>Factura N°:</strong> #<?= $sale['id'] ?></p>
            <?php if ($sale['dgii_enabled'] == 1 && !empty($sale['ecf_ncf'])): ?>
                <p><strong>e-NCF:</strong> <?= htmlspecialchars($sale['ecf_ncf']) ?></p>
            <?php endif; ?>
            <?php if (!empty($sale['reference_ncf'])): ?>
                <p><strong>NCF Modificado:</strong> <?= htmlspecialchars($sale['reference_ncf']) ?></p>
            <?php endif; ?>
            <p><strong>Fecha:</strong> <?= date('d/m/Y h:i A', strtotime($sale['created_at'])) ?></p>
            <p><strong>Cliente:</strong> <?= htmlspecialchars(!empty($sale['customer_name']) ? $sale['customer_name'] : ($sale['registered_customer_name'] ?: 'Consumidor Final')) ?></p>
            <p><strong>RNC/Cédula:</strong> <?= htmlspecialchars($sale['rnc_cedula'] ?: '000000000') ?></p>
            <?php if ($sale['dgii_enabled'] == 1 && $sale['ecf_cufe']): ?>
                <p class="break-all text-[9px] mt-1"><strong>Código Seguridad / e-NCF:</strong> <?= htmlspecialchars($sale['ecf_cufe']) ?></p>
            <?php endif; ?>
        </div>

        <!-- Tabla de Artículos -->
        <table class="w-full text-left my-2 border-collapse text-[11px]">
            <thead>
                <tr class="border-b border-black font-bold">
                    <th class="py-1">Cant / Desc</th>
                    <th class="py-1 text-right">Importe</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <?php $itemGross = (float)$item['subtotal'] + (float)$item['tax_amount']; ?>
                    <tr class="border-b border-slate-200">
                        <td class="py-1">
                            <?= (float)$item['quantity'] ?> x <?= htmlspecialchars($item['product_name']) ?>
                            <div class="text-[10px] text-gray-500">
                                RD$<?= number_format($item['unit_price'], 2) ?> base
                                <?php if ((float)$item['tax_amount'] > 0): ?>
                                    (PVP: RD$<?= number_format($itemGross, 2) ?> c/ITBIS)
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-1 text-right font-semibold">RD$<?= number_format($item['subtotal'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Totales -->
        <div class="border-t border-black pt-1.5 mt-2 space-y-1 text-[11px]">
            <div class="flex justify-between"><span>Subtotal (Sin ITBIS):</span><span>RD$<?= number_format($sale['subtotal'], 2) ?></span></div>
            <div class="flex justify-between"><span>ITBIS:</span><span>RD$<?= number_format($sale['tax_total'], 2) ?></span></div>
            <?php if ((float)($sale['tip_amount'] ?? 0) > 0): ?>
                <div class="flex justify-between"><span>Propina Legal (10%):</span><span>RD$<?= number_format((float)$sale['tip_amount'], 2) ?></span></div>
            <?php endif; ?>
            <div class="flex justify-between font-bold text-sm border-t border-black pt-1">
                <span>TOTAL:</span>
                <span>RD$<?= number_format($sale['total'], 2) ?></span>
            </div>
        </div>

        <!-- Pie de página -->
        <div class="border-t border-dashed border-black pt-2 mt-3 text-center text-[10px]">
            <?php if (count($salePayments) > 1): ?>
                <p class="font-semibold">Formas de Pago (Mixto):</p>
                <div class="my-1 space-y-0.5 text-[10px]">
                    <?php foreach ($salePayments as $sp): ?>
                        <div class="flex justify-between">
                            <span><?= $methodLabels[$sp['payment_method']] ?? strtoupper($sp['payment_method']) ?>:</span>
                            <span>RD$<?= number_format((float)$sp['amount'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>Forma de Pago: <span class="uppercase font-semibold"><?= htmlspecialchars($methodLabels[$sale['payment_method']] ?? $sale['payment_method']) ?></span></p>
            <?php endif; ?>
            <?php if ($sale['dgii_enabled'] == 1): ?>
                <p class="mt-2 font-bold">¡Comprobante Electrónico e-CF!</p>
                <?php if (!empty($sale['ecf_qr_url'])): ?>
                    <div class="mt-2 flex flex-col items-center">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=<?= urlencode($sale['ecf_qr_url']) ?>" alt="QR DGII" class="w-24 h-24 border border-slate-300 p-0.5 bg-white">
                        <p class="text-[8px] text-gray-600 mt-1 break-all">Validación DGII</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <p class="mt-1">¡Gracias por su compra!</p>
            <p class="text-[9px] text-gray-500 mt-2">Powered by POS Pro Comercial RD</p>
        </div>
    </div>

    <!-- Auto-abrir la ventana de impresión al cargar la pestaña -->
    <script>
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 300);
        });
    </script>
</body>
</html>
