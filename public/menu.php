<?php
$mesa = (int)($_GET['mesa'] ?? 0);
$token = trim($_GET['k'] ?? '');
?>
<!DOCTYPE html>
<html lang="es" class="bg-stone-950 text-stone-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ea580c">
    <link rel="icon" type="image/png" href="assets/icon-192.png">
    <title>Menú Digital · Mesa <?= htmlspecialchars((string)$mesa) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="min-h-screen font-sans antialiased pb-28" x-data="qrMenuApp(<?= (int)$mesa ?>, '<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>')">

    <!-- Pantalla de Carga -->
    <div x-show="loading" class="min-h-screen flex flex-col items-center justify-center p-6 text-center">
        <img src="assets/asados-logo.png" alt="Logo" class="w-20 h-20 rounded-3xl shadow-2xl border border-orange-500/40 mb-4 animate-pulse">
        <p class="text-sm text-stone-400">Cargando menú de tu mesa...</p>
    </div>

    <!-- Pantalla de Error (QR Inválido / Mesa Deshabilitada) -->
    <div x-show="!loading && fatalError" class="min-h-screen flex flex-col items-center justify-center p-6 text-center">
        <div class="bg-stone-900 border border-rose-500/40 rounded-3xl p-7 max-w-sm w-full shadow-2xl space-y-4">
            <div class="w-16 h-16 rounded-2xl bg-rose-500/15 text-rose-400 flex items-center justify-center mx-auto text-2xl">
                <i class="fa-solid fa-qrcode"></i>
            </div>
            <h1 class="text-lg font-extrabold text-white">No pudimos abrir esta mesa</h1>
            <p class="text-xs text-stone-300 leading-relaxed" x-text="fatalError"></p>
        </div>
    </div>

    <!-- Contenido Principal del Menú -->
    <div x-show="!loading && !fatalError" class="max-w-lg mx-auto">
        <!-- Encabezado Fijo -->
        <header class="sticky top-0 z-30 bg-stone-950/95 backdrop-blur-md border-b border-stone-800 px-4 py-3">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center space-x-3 min-w-0">
                    <img src="assets/asados-logo.png" alt="Logo" class="w-11 h-11 rounded-2xl border border-orange-500/40 shadow object-cover shrink-0">
                    <div class="min-w-0">
                        <h1 class="font-extrabold text-base text-white truncate" x-text="businessName"></h1>
                        <div class="flex items-center space-x-1.5 text-[11px]">
                            <span class="bg-orange-600 text-white font-extrabold px-2 py-0.5 rounded-full" x-text="'Mesa #' + tableNumber"></span>
                            <span x-show="cashOpen" class="text-emerald-400 font-semibold">● Abierto</span>
                            <span x-show="!cashOpen" class="text-rose-400 font-semibold">● Cerrado</span>
                        </div>
                    </div>
                </div>
                <button x-show="activeOrder" @click="view = (view === 'status' ? 'menu' : 'status')"
                        class="bg-stone-900 border border-orange-500/50 text-orange-300 px-3 py-2 rounded-2xl text-xs font-extrabold flex items-center space-x-1.5 shrink-0 shadow">
                    <i class="fa-solid fa-fire-flame-curved"></i>
                    <span x-text="view === 'status' ? 'Ver Menú' : 'Mi Orden'"></span>
                </button>
            </div>

            <!-- Tabs Menú vs Mi Orden -->
            <div x-show="activeOrder" class="grid grid-cols-2 gap-1.5 mt-3 bg-stone-900 p-1 rounded-2xl border border-stone-800 text-xs">
                <button @click="view = 'menu'" :class="view === 'menu' ? 'bg-orange-600 text-white shadow' : 'text-stone-400'" class="py-2 rounded-xl font-bold transition-all">
                    <i class="fa-solid fa-utensils mr-1"></i>Carta / Pedir Más
                </button>
                <button @click="view = 'status'" :class="view === 'status' ? 'bg-orange-600 text-white shadow' : 'text-stone-400'" class="py-2 rounded-xl font-bold transition-all">
                    <i class="fa-solid fa-receipt mr-1"></i>Estado de mi Orden
                </button>
            </div>
        </header>

        <!-- Mensaje de Notificación -->
        <div x-show="toastMsg" x-transition
             :class="toastType === 'error' ? 'bg-rose-600 border-rose-400' : 'bg-emerald-600 border-emerald-400'"
             class="fixed top-4 inset-x-4 max-w-md mx-auto text-white font-bold px-4 py-3 rounded-2xl shadow-2xl z-50 text-xs border flex items-center justify-between gap-2">
            <span x-text="toastMsg"></span>
            <button @click="toastMsg = ''" class="text-white/80 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <!-- Aviso si Caja está Cerrada -->
        <div x-show="!cashOpen" class="mx-4 mt-4 bg-amber-500/15 border border-amber-500/40 text-amber-200 rounded-2xl p-3.5 text-xs">
            <i class="fa-solid fa-clock mr-1.5"></i>En este momento el turno de pedidos por QR está cerrado. Puedes explorar nuestro menú o consultar a tu mesero.
        </div>

        <!-- Aviso de Ubicación GPS si aplica -->
        <div x-show="geofenceRequired && cashOpen" class="mx-4 mt-3 bg-stone-900 border border-stone-800 text-stone-300 rounded-2xl px-3.5 py-2.5 text-[11px] flex items-center justify-between gap-2">
            <span><i class="fa-solid fa-location-dot text-orange-400 mr-1.5"></i>Al confirmar tu pedido se verificará que estés en el local.</span>
            <span x-show="coords" class="text-emerald-400 font-bold whitespace-nowrap"><i class="fa-solid fa-check"></i> GPS listo</span>
        </div>

        <!-- ==================== VISTA 1: CARTA / MENÚ ==================== -->
        <section x-show="view === 'menu'" class="p-4 space-y-4">
            <!-- Buscador -->
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-stone-400"><i class="fa-solid fa-magnifying-glass text-orange-400 text-xs"></i></span>
                <input type="text" x-model="search" placeholder="Buscar corte, asado, guarnición o bebida..."
                       class="w-full pl-10 pr-4 py-2.5 bg-stone-900 border border-stone-800 focus:border-orange-500 rounded-2xl text-sm text-white focus:outline-none">
            </div>

            <!-- Categorías -->
            <div class="flex gap-2 overflow-x-auto pb-1">
                <button @click="selectedCategory = 'all'"
                        :class="selectedCategory === 'all' ? 'bg-orange-600 text-white border-orange-500' : 'bg-stone-900 text-stone-300 border-stone-800'"
                        class="px-3.5 py-2 rounded-2xl text-xs font-bold whitespace-nowrap border transition-colors">Todos</button>
                <template x-for="cat in categories" :key="cat">
                    <button @click="selectedCategory = cat"
                            :class="selectedCategory === cat ? 'bg-orange-600 text-white border-orange-500' : 'bg-stone-900 text-stone-300 border-stone-800'"
                            class="px-3.5 py-2 rounded-2xl text-xs font-bold whitespace-nowrap border transition-colors"
                            x-text="cat"></button>
                </template>
            </div>

            <!-- Lista de Platos -->
            <div class="space-y-2.5">
                <template x-for="prod in filteredMenu" :key="prod.id">
                    <div class="bg-stone-900 border rounded-2xl p-3.5 transition-all shadow"
                         :class="getQty(prod.id) > 0 ? 'border-orange-500 bg-orange-950/15' : 'border-stone-800'">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <span class="text-[10px] font-bold text-orange-300 bg-stone-800 px-2 py-0.5 rounded-full border border-stone-700" x-text="prod.category_name || 'Menú'"></span>
                                <h3 class="text-sm font-extrabold text-white mt-1.5 leading-snug" x-text="prod.name"></h3>
                                <p class="text-sm font-extrabold text-emerald-400 font-mono mt-1" x-text="'RD$' + parseFloat(prod.sale_price).toFixed(2)"></p>
                            </div>
                            <div class="flex items-center space-x-2 shrink-0">
                                <template x-if="getQty(prod.id) > 0">
                                    <div class="flex items-center space-x-1.5 bg-stone-950 border border-orange-500/40 rounded-xl p-1">
                                        <button type="button" @click="changeQty(prod, -1)" class="w-8 h-8 rounded-lg bg-stone-800 text-white font-bold text-sm">-</button>
                                        <span class="w-6 text-center font-extrabold text-orange-400 font-mono text-sm" x-text="getQty(prod.id)"></span>
                                        <button type="button" @click="changeQty(prod, 1)" class="w-8 h-8 rounded-lg bg-orange-600 text-white font-bold text-sm">+</button>
                                    </div>
                                </template>
                                <template x-if="getQty(prod.id) === 0">
                                    <button type="button" @click="changeQty(prod, 1)" :disabled="!cashOpen"
                                            class="bg-orange-600 hover:bg-orange-500 disabled:bg-stone-800 disabled:text-stone-600 text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow transition-all">
                                        <i class="fa-solid fa-plus mr-1"></i>Agregar
                                    </button>
                                </template>
                            </div>
                        </div>
                        <!-- Nota por plato + Modificadores Rápidos de 1 Toque cuando está en carrito -->
                        <div x-show="getQty(prod.id) > 0" class="mt-2.5 pt-2.5 border-t border-stone-800 space-y-2">
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="mod in getQuickModifiers(prod)" :key="mod">
                                    <button type="button" @click="toggleItemModifier(prod.id, mod)"
                                            :class="getItemNote(prod.id).includes(mod) ? 'bg-orange-500 text-stone-950 border-orange-400 font-extrabold' : 'bg-stone-950 text-stone-300 border-stone-700'"
                                            class="px-2.5 py-1 rounded-full border text-[11px] transition-all"
                                            x-text="mod"></button>
                                </template>
                            </div>
                            <input type="text" :value="getItemNote(prod.id)" @input="setItemNote(prod.id, $event.target.value)"
                                   placeholder="Otra indicación (ej: sin sal, salsa aparte...)"
                                   class="w-full bg-stone-950 border border-stone-800 rounded-xl px-3 py-1.5 text-xs text-stone-200 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>
                </template>
                <div x-show="filteredMenu.length === 0" class="text-center text-xs text-stone-500 py-10">
                    No encontramos platos con ese filtro.
                </div>
            </div>
        </section>

        <!-- ==================== VISTA 2: ESTADO EN VIVO DE MI ORDEN ==================== -->
        <section x-show="view === 'status' && activeOrder" class="p-4 space-y-4">
            <div class="bg-stone-900 border border-stone-800 rounded-3xl p-5 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-xs text-stone-400 font-mono" x-text="'Orden #' + (activeOrder?.id || '') + ' · Mesa #' + tableNumber"></span>
                        <p x-show="activeOrder?.guest_name" class="text-xs text-orange-300 font-bold mt-0.5">
                            <i class="fa-solid fa-user mr-1"></i>Cliente: <span class="text-white" x-text="activeOrder?.guest_name"></span>
                        </p>
                        <h2 class="text-lg font-extrabold text-white mt-1"
                            x-text="activeOrder?.status === 'pending' ? '⏳ En Espera' : (activeOrder?.status === 'preparing' ? '🔥 Preparando' : '✅ ¡Lista para servir!')"></h2>
                    </div>
                    <span :class="{
                            'bg-amber-500 text-stone-950': activeOrder?.status === 'pending',
                            'bg-sky-500 text-stone-950': activeOrder?.status === 'preparing',
                            'bg-emerald-500 text-stone-950': activeOrder?.status === 'ready'
                          }"
                          class="px-3 py-1 rounded-full text-[11px] font-extrabold uppercase shrink-0"
                          x-text="activeOrder?.status === 'pending' ? 'En Espera' : (activeOrder?.status === 'preparing' ? 'Preparando' : 'Lista')"></span>
                </div>

                <!-- Barra de progreso visual -->
                <div class="space-y-1.5 pt-1">
                    <div class="grid grid-cols-3 gap-1.5">
                        <div class="h-2 rounded-full bg-amber-500"></div>
                        <div class="h-2 rounded-full" :class="(activeOrder?.status === 'preparing' || activeOrder?.status === 'ready') ? 'bg-sky-500' : 'bg-stone-800'"></div>
                        <div class="h-2 rounded-full" :class="activeOrder?.status === 'ready' ? 'bg-emerald-500' : 'bg-stone-800'"></div>
                    </div>
                    <div class="grid grid-cols-3 text-[10px] font-bold text-stone-400">
                        <span class="text-amber-400">1. En Espera</span>
                        <span class="text-center" :class="(activeOrder?.status === 'preparing' || activeOrder?.status === 'ready') ? 'text-sky-400' : ''">2. Preparando</span>
                        <span class="text-right" :class="activeOrder?.status === 'ready' ? 'text-emerald-400' : ''">3. Lista</span>
                    </div>
                </div>

                <!-- Aviso de política de cancelación según estado (sin botón de cancelar para el cliente) -->
                <div x-show="activeOrder?.status === 'pending'" class="bg-amber-500/10 border border-amber-500/30 text-amber-200 rounded-2xl p-3 text-xs leading-relaxed">
                    <i class="fa-solid fa-circle-info text-amber-400 mr-1.5"></i>Tu orden está <strong>En Espera</strong>. Si necesitas cancelar o cambiar algo, solicítalo directamente al personal o encargado antes de que cocina empiece a prepararla.
                </div>
                <div x-show="activeOrder?.status === 'preparing'" class="bg-sky-500/10 border border-sky-500/30 text-sky-200 rounded-2xl p-3 text-xs leading-relaxed">
                    <i class="fa-solid fa-lock text-sky-400 mr-1.5"></i>Tu orden ya se está <strong>Preparando</strong> en cocina y <strong>no puede ser cancelada</strong>.
                </div>
                <div x-show="activeOrder?.status === 'ready'" class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-200 rounded-2xl p-3 text-xs leading-relaxed">
                    <i class="fa-solid fa-bell-concierge text-emerald-400 mr-1.5"></i>¡Tu orden está <strong>Lista</strong>! En breve será servida en tu mesa.
                </div>

                <!-- Platos de la cuenta abierta -->
                <div class="border-t border-stone-800 pt-3 space-y-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Platos en tu cuenta</p>
                    <template x-for="(it, idx) in (activeOrder?.items || [])" :key="idx">
                        <div class="flex justify-between text-xs py-1 border-b border-stone-800/60 last:border-none">
                            <div>
                                <strong class="text-orange-400 font-mono mr-1" x-text="parseFloat(it.quantity) + 'x'"></strong>
                                <span class="text-white font-semibold" x-text="it.product_name"></span>
                                <span x-show="it.item_notes" class="block text-[11px] text-amber-300 italic" x-text="'↳ ' + it.item_notes"></span>
                            </div>
                            <span class="font-mono text-stone-300 font-bold" x-text="'RD$' + (parseFloat(it.quantity) * parseFloat(it.unit_price)).toFixed(2)"></span>
                        </div>
                    </template>
                </div>

                <div class="flex justify-between items-center pt-2 border-t border-stone-800 text-base font-extrabold">
                    <span class="text-stone-300">Subtotal consumido:</span>
                    <span class="text-emerald-400 font-mono" x-text="'RD$' + activeOrderTotal.toFixed(2)"></span>
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-2">
                    <button type="button" @click="view = 'menu'"
                            class="bg-stone-800 hover:bg-stone-700 text-white font-bold py-3 rounded-2xl text-xs border border-stone-700">
                        <i class="fa-solid fa-plus mr-1"></i>Pedir algo más
                    </button>
                    <button type="button" @click="requestBill()" :disabled="requestingBill || activeOrder?.bill_requested == 1"
                            class="bg-emerald-600 hover:bg-emerald-500 disabled:bg-stone-800 disabled:text-emerald-400 text-white font-bold py-3 rounded-2xl text-xs shadow-lg">
                        <i class="fa-solid fa-file-invoice-dollar mr-1"></i>
                        <span x-text="activeOrder?.bill_requested == 1 ? 'Cuenta Solicitada ✓' : 'Pedir la Cuenta'"></span>
                    </button>
                </div>
            </div>
        </section>
    </div>

    <!-- Barra Fija Inferior para Revisar y Enviar Pedido -->
    <div x-show="!loading && !fatalError && cart.length > 0 && view === 'menu'"
         class="fixed bottom-0 inset-x-0 bg-stone-900/95 backdrop-blur-md border-t border-orange-500/40 p-3.5 z-40">
        <div class="max-w-lg mx-auto flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] text-orange-300 font-bold" x-text="cartCount + ' artículo(s) · Mesa #' + tableNumber"></p>
                <p class="text-lg font-extrabold text-emerald-400 font-mono" x-text="'RD$' + cartTotal.toFixed(2)"></p>
            </div>
            <button type="button" @click="confirmModal = true"
                    class="bg-orange-600 hover:bg-orange-500 text-white font-extrabold px-5 py-3.5 rounded-2xl text-xs shadow-lg shadow-orange-600/30 flex items-center space-x-2">
                <span>Revisar y Ordenar</span>
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </div>
    </div>

    <!-- Modal Confirmar Pedido -->
    <div x-show="confirmModal" x-transition class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-3">
        <div class="bg-stone-900 border border-stone-700 rounded-3xl max-w-md w-full p-5 shadow-2xl space-y-4 max-h-[85vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b border-stone-800 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-white" x-text="'Confirmar Pedido · Mesa #' + tableNumber"></h3>
                    <p class="text-[11px] text-stone-400">Se enviará directamente a la cocina</p>
                </div>
                <button @click="confirmModal = false" class="text-stone-400 hover:text-white p-1"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <div class="space-y-2 max-h-56 overflow-y-auto divide-y divide-stone-800">
                <template x-for="item in cart" :key="item.id">
                    <div class="pt-2 first:pt-0 flex justify-between items-start text-xs">
                        <div>
                            <strong class="text-orange-400 font-mono mr-1" x-text="item.quantity + 'x'"></strong>
                            <span class="text-white font-bold" x-text="item.name"></span>
                            <span x-show="item.item_notes" class="block text-[11px] text-amber-300 italic" x-text="'↳ ' + item.item_notes"></span>
                        </div>
                        <span class="font-mono text-emerald-400 font-bold" x-text="'RD$' + (item.sale_price * item.quantity).toFixed(2)"></span>
                    </div>
                </template>
            </div>

            <div class="bg-stone-950/90 border border-orange-500/40 rounded-2xl p-3">
                <label class="block text-xs font-extrabold text-orange-300 mb-1.5">
                    <i class="fa-solid fa-user-pen mr-1"></i>Tu Nombre <span class="text-rose-400">*</span>
                </label>
                <input type="text" x-model="guestName" maxlength="80" required
                       placeholder="Escribe tu nombre (obligatorio)"
                       class="w-full bg-stone-900 border border-stone-700 rounded-xl px-3 py-2.5 text-sm text-white font-semibold placeholder-stone-500 focus:outline-none focus:border-orange-500">
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-stone-400 mb-1">Nota general para el mesero o cocina (opcional)</label>
                <input type="text" x-model="orderNotes" placeholder="Ej: Traer bebidas primero, servilletas extra..."
                       class="w-full bg-stone-950 border border-stone-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-orange-500">
            </div>

            <p class="text-[11px] text-stone-400 bg-stone-950/70 border border-stone-800 rounded-xl px-3 py-2 leading-snug">
                <i class="fa-solid fa-circle-info text-amber-400 mr-1"></i>Tu pedido entrará <strong class="text-amber-300">En Espera</strong>. Una vez cocina lo pase a <strong class="text-sky-300">Preparando</strong>, no podrá ser cancelado.
            </p>

            <div class="flex justify-between items-center pt-2 border-t border-stone-800 text-base font-extrabold">
                <span>Total de este envío:</span>
                <span class="text-emerald-400 font-mono" x-text="'RD$' + cartTotal.toFixed(2)"></span>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" @click="confirmModal = false" class="bg-stone-800 text-stone-200 font-bold py-3 rounded-2xl text-xs">Seguir viendo</button>
                <button type="button" @click="submitOrder()" :disabled="submitting"
                        class="bg-orange-600 hover:bg-orange-500 disabled:bg-stone-700 text-white font-extrabold py-3 rounded-2xl text-xs shadow-lg flex items-center justify-center space-x-1.5">
                    <span x-show="!submitting"><i class="fa-solid fa-fire mr-1"></i>Enviar a Cocina</span>
                    <span x-show="submitting"><i class="fa-solid fa-spinner fa-spin mr-1"></i>Enviando...</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        function qrMenuApp(mesa, token) {
            return {
                loading: true,
                fatalError: '',
                businessName: 'Restaurante',
                tableNumber: mesa,
                token: token,
                cashOpen: true,
                geofenceRequired: false,
                coords: null,
                categories: [],
                products: [],
                activeOrder: null,
                selectedCategory: 'all',
                search: '',
                cart: [],
                guestName: '',
                orderNotes: '',
                view: 'menu',
                confirmModal: false,
                submitting: false,
                requestingBill: false,
                toastMsg: '',
                toastType: 'ok',
                pollTimer: null,

                init() {
                    try {
                        this.guestName = localStorage.getItem('qr_guest_name') || '';
                    } catch (e) {}
                    this.fetchMenu(true);
                    this.pollTimer = setInterval(() => {
                        if (!this.fatalError) this.fetchMenu(false);
                    }, 8000);
                },

                showToast(msg, type = 'ok') {
                    this.toastMsg = msg;
                    this.toastType = type;
                    setTimeout(() => { if (this.toastMsg === msg) this.toastMsg = ''; }, 4500);
                },

                async fetchMenu(firstLoad = false) {
                    try {
                        const res = await fetch(`../api/qr_menu.php?mesa=${encodeURIComponent(this.tableNumber)}&k=${encodeURIComponent(this.token)}`);
                        const data = await res.json();
                        if (!data.success) {
                            if (firstLoad) this.fatalError = data.error || 'Código QR no válido';
                            return;
                        }
                        this.businessName = data.business_name;
                        this.cashOpen = !!data.cash_open;
                        this.geofenceRequired = !!data.geofence_required;
                        this.categories = data.categories || [];
                        this.products = data.products || [];
                        this.activeOrder = data.active_order || null;

                        if (firstLoad && this.geofenceRequired && navigator.geolocation) {
                            navigator.geolocation.getCurrentPosition(
                                (pos) => { this.coords = { lat: pos.coords.latitude, lng: pos.coords.longitude }; },
                                () => {}
                            );
                        }
                    } catch (e) {
                        if (firstLoad) this.fatalError = 'No se pudo conectar con el servidor del restaurante.';
                    } finally {
                        if (firstLoad) this.loading = false;
                    }
                },

                get filteredMenu() {
                    const q = (this.search || '').toLowerCase().trim();
                    return this.products.filter(p => {
                        const matchCat = this.selectedCategory === 'all' || (p.category_name || 'Menú') === this.selectedCategory;
                        const matchQ = !q || (p.name || '').toLowerCase().includes(q);
                        return matchCat && matchQ;
                    });
                },

                getQty(id) {
                    const it = this.cart.find(i => i.id == id);
                    return it ? it.quantity : 0;
                },

                getItemNote(id) {
                    const it = this.cart.find(i => i.id == id);
                    return it ? (it.item_notes || '') : '';
                },

                setItemNote(id, val) {
                    const it = this.cart.find(i => i.id == id);
                    if (it) it.item_notes = val;
                },

                getQuickModifiers(prod) {
                    const text = ((prod.name || '') + ' ' + (prod.category_name || '')).toLowerCase();
                    if (/churrasco|ribeye|pica|costilla|asado|parrilla|carne|res|cerdo|corte|bistec|hamburguesa/.test(text)) {
                        return ['Término Medio', 'Término 3/4', 'Bien Cocido', '+ Yuca', '+ Tostones', '+ Papas'];
                    }
                    if (/pollo|pechuga|alita/.test(text)) {
                        return ['Bien Cocido', '+ Yuca', '+ Tostones', '+ Papas', 'Salsa Aparte'];
                    }
                    if (/cerveza|agua|jugo|limonada|refresco|soda|bebida/.test(text)) {
                        return ['Bien Fría', 'Sin Hielo', 'Poco Azúcar', 'Con Limón'];
                    }
                    return ['Sin Cebolla', 'Salsa Aparte', 'Para Llevar'];
                },

                toggleItemModifier(id, mod) {
                    const cur = this.getItemNote(id).trim();
                    const parts = cur ? cur.split(',').map(s => s.trim()).filter(Boolean) : [];
                    const idx = parts.findIndex(p => p.toLowerCase() === mod.toLowerCase());
                    if (idx !== -1) parts.splice(idx, 1);
                    else parts.push(mod);
                    this.setItemNote(id, parts.join(', '));
                },

                changeQty(prod, delta) {
                    const idx = this.cart.findIndex(i => i.id == prod.id);
                    if (idx === -1 && delta > 0) {
                        this.cart.push({
                            id: prod.id,
                            name: prod.name,
                            sale_price: parseFloat(prod.sale_price),
                            quantity: 1,
                            item_notes: ''
                        });
                    } else if (idx !== -1) {
                        const next = this.cart[idx].quantity + delta;
                        if (prod.product_type === 'standard' && next > parseInt(prod.stock || 999)) {
                            this.showToast(`Solo quedan ${prod.stock} disponibles de ${prod.name}`, 'error');
                            return;
                        }
                        if (next <= 0) this.cart.splice(idx, 1);
                        else this.cart[idx].quantity = next;
                    }
                },

                get cartCount() {
                    return this.cart.reduce((s, i) => s + i.quantity, 0);
                },

                get cartTotal() {
                    return this.cart.reduce((s, i) => s + (i.sale_price * i.quantity), 0);
                },

                get activeOrderTotal() {
                    if (!this.activeOrder || !this.activeOrder.items) return 0;
                    return this.activeOrder.items.reduce((s, it) => s + (parseFloat(it.quantity) * parseFloat(it.unit_price)), 0);
                },

                acquireGpsCoordinates() {
                    return new Promise((resolve, reject) => {
                        if (!navigator.geolocation) {
                            reject(new Error('Tu navegador no soporta geolocalización GPS.'));
                            return;
                        }
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                this.coords = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                                resolve(this.coords);
                            },
                            () => reject(new Error('Debes permitir el acceso a tu ubicación GPS para confirmar que te encuentras en el restaurante.')),
                            { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
                        );
                    });
                },

                async submitOrder() {
                    if (this.cart.length === 0) return;
                    const cleanName = (this.guestName || '').trim();
                    if (!cleanName) {
                        this.showToast('Por favor escribe tu nombre para enviar el pedido.', 'error');
                        return;
                    }
                    this.submitting = true;
                    try {
                        try { localStorage.setItem('qr_guest_name', cleanName); } catch (e) {}
                        let gps = this.coords;
                        if (this.geofenceRequired && !gps) {
                            gps = await this.acquireGpsCoordinates();
                        }

                        const res = await fetch('../api/qr_menu.php?action=place_order', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                mesa: this.tableNumber,
                                k: this.token,
                                guest_name: cleanName,
                                lat: gps ? gps.lat : null,
                                lng: gps ? gps.lng : null,
                                notes: this.orderNotes,
                                items: this.cart
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.cart = [];
                            this.orderNotes = '';
                            this.confirmModal = false;
                            await this.fetchMenu(false);
                            this.view = 'status';
                            this.showToast(data.message, 'ok');
                        } else {
                            this.showToast(data.error || 'No se pudo enviar el pedido', 'error');
                        }
                    } catch (err) {
                        this.showToast(err.message || 'Error de conexión al enviar el pedido', 'error');
                    } finally {
                        this.submitting = false;
                    }
                },

                async requestBill() {
                    this.requestingBill = true;
                    try {
                        const res = await fetch('../api/qr_menu.php?action=request_bill', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ mesa: this.tableNumber, k: this.token })
                        });
                        const data = await res.json();
                        if (data.success) {
                            await this.fetchMenu(false);
                            this.showToast(data.message, 'ok');
                        } else {
                            this.showToast(data.error || 'No se pudo solicitar la cuenta', 'error');
                        }
                    } catch (e) {
                        this.showToast('Error de conexión', 'error');
                    } finally {
                        this.requestingBill = false;
                    }
                }
            };
        }
    </script>
</body>
</html>
