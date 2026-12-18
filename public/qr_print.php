<?php
session_start();
require_once __DIR__ . '/../app/Core/Database.php';

if (!isset($_SESSION['user'])) {
    die("Inicia sesión como Administrador en el POS para imprimir los códigos QR.");
}

$pdo = Database::getConnection();
$businessId = (int)($_SESSION['user']['business_id'] ?? 1);
$singleTable = isset($_GET['mesa']) ? (int)$_GET['mesa'] : 0;

$stmtBiz = $pdo->prepare("SELECT * FROM businesses WHERE id = ?");
$stmtBiz->execute([$businessId]);
$biz = $stmtBiz->fetch() ?: [];
$tCount = max(1, min(60, (int)($biz['tables_count'] ?? 15)));

if ($singleTable > 0) {
    $stmtTbl = $pdo->prepare("SELECT * FROM restaurant_tables WHERE business_id = ? AND table_number = ?");
    $stmtTbl->execute([$businessId, $singleTable]);
} else {
    $stmtTbl = $pdo->prepare("SELECT * FROM restaurant_tables WHERE business_id = ? AND table_number <= ? ORDER BY table_number ASC");
    $stmtTbl->execute([$businessId, $tCount]);
}
$tables = $stmtTbl->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dirPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/pos-system/public/qr_print.php')), '/');
$autoBase = "{$scheme}://{$host}{$dirPath}";
$configuredBase = rtrim(trim($biz['qr_public_base_url'] ?? ''), '/');
$effectiveBase = $configuredBase !== '' ? $configuredBase : $autoBase;
// Si pusieron solo el dominio raíz (ej. https://asados.tudominio.com) sin /menu.php, detectar si incluye /public
$menuEndpoint = str_ends_with($effectiveBase, 'menu.php')
    ? $effectiveBase
    : ($effectiveBase . '/menu.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Imprimir Tarjetas QR de Mesas - <?= htmlspecialchars($biz['trade_name'] ?: ($biz['business_name'] ?? 'Restaurante')) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .qr-card { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen p-6 text-slate-900">
    <div class="no-print max-w-5xl mx-auto mb-6 bg-white border border-slate-300 rounded-2xl p-4 shadow flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-extrabold text-lg">Tarjetas QR por Mesa (Listas para Imprimir y Laminar)</h1>
            <p class="text-xs text-slate-500">URL base activa: <code class="bg-slate-100 px-2 py-0.5 rounded font-mono text-indigo-700"><?= htmlspecialchars($menuEndpoint) ?></code></p>
        </div>
        <div class="flex space-x-2">
            <button onclick="window.print()" class="bg-orange-600 hover:bg-orange-500 text-white font-bold px-5 py-2.5 rounded-xl text-sm shadow">
                🖨️ Imprimir Tarjetas QR
            </button>
            <button onclick="window.close()" class="bg-slate-700 hover:bg-slate-600 text-white px-4 py-2.5 rounded-xl text-sm">
                Cerrar
            </button>
        </div>
    </div>

    <div class="max-w-5xl mx-auto grid grid-cols-2 sm:grid-cols-3 gap-5">
        <?php foreach ($tables as $tbl):
            $url = $menuEndpoint . '?mesa=' . (int)$tbl['table_number'] . '&k=' . urlencode($tbl['qr_token']);
        ?>
            <div class="qr-card bg-white border-2 border-slate-900 rounded-3xl p-5 text-center flex flex-col items-center justify-between shadow-sm">
                <div class="w-full">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-orange-600">Menú Digital</p>
                    <h2 class="text-base font-extrabold uppercase text-slate-900 truncate mt-0.5"><?= htmlspecialchars($biz['trade_name'] ?: ($biz['business_name'] ?? 'Restaurante')) ?></h2>
                    <div class="my-2 inline-block bg-slate-900 text-white font-extrabold text-xl px-5 py-1 rounded-full">
                        MESA <?= (int)$tbl['table_number'] ?>
                    </div>
                </div>

                <div class="qr-holder my-2 p-2 bg-white border border-slate-200 rounded-2xl flex items-center justify-center"
                     data-url="<?= htmlspecialchars($url) ?>"></div>

                <div class="w-full mt-1">
                    <p class="text-xs font-bold text-slate-800">📱 Escanea con tu cámara para ver la carta y ordenar</p>
                    <p class="text-[9px] text-slate-400 font-mono mt-1 break-all"><?= htmlspecialchars($url) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <script>
        document.querySelectorAll('.qr-holder').forEach(function(el) {
            var url = el.getAttribute('data-url');
            if (typeof qrcode === 'function') {
                var qr = qrcode(0, 'M');
                qr.addData(url);
                qr.make();
                el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2 });
            } else {
                var img = document.createElement('img');
                img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' + encodeURIComponent(url);
                img.className = 'w-40 h-40';
                el.appendChild(img);
            }
        });
    </script>
</body>
</html>
