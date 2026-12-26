<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ea580c">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Asados POS">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" href="assets/icon-192.png">
    <link rel="apple-touch-icon" href="assets/icon-192.png">
    <title>Asados POS Pro - Menú QR, Parrilla & Facturación DGII</title>
    <!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS v3 -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Estilos Visuales Premium & Impresión Térmica -->
    <style>
        :root {
            --pos-accent: #f97316;
            --pos-accent-2: #f59e0b;
            --pos-glow-1: rgba(249, 115, 22, 0.15);
            --pos-glow-2: rgba(16, 185, 129, 0.08);
        }
        [data-pos-theme="sapphire"] {
            --pos-accent: #6366f1;
            --pos-accent-2: #0ea5e9;
            --pos-glow-1: rgba(99, 102, 241, 0.17);
            --pos-glow-2: rgba(14, 165, 233, 0.09);
        }
        [data-pos-theme="emerald"] {
            --pos-accent: #10b981;
            --pos-accent-2: #14b8a6;
            --pos-glow-1: rgba(16, 185, 129, 0.16);
            --pos-glow-2: rgba(245, 158, 11, 0.08);
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #080c14;
            background-image:
                radial-gradient(at 0% 0%, var(--pos-glow-1) 0px, transparent 50%),
                radial-gradient(at 100% 100%, var(--pos-glow-2) 0px, transparent 48%);
        }
        .font-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace !important;
        }
        /* Scrollbars oscuros ultradelgados */
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(100, 116, 139, 0.35) transparent;
        }
        *::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        *::-webkit-scrollbar-track {
            background: transparent;
        }
        *::-webkit-scrollbar-thumb {
            background: rgba(100, 116, 139, 0.35);
            border-radius: 9999px;
        }
        *::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.55);
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .pos-active-pill {
            background: linear-gradient(135deg, var(--pos-accent), var(--pos-accent-2));
            color: #ffffff !important;
            box-shadow: 0 6px 18px -4px var(--pos-glow-1), inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }
        .pos-theme-text {
            color: var(--pos-accent) !important;
        }
        .pos-panel {
            background: linear-gradient(165deg, rgba(15, 23, 42, 0.86) 0%, rgba(9, 14, 26, 0.95) 100%);
            border: 1px solid rgba(51, 65, 85, 0.65);
            box-shadow: 0 16px 36px -14px rgba(0, 0, 0, 0.72), inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }
        .pos-modal {
            background: linear-gradient(165deg, rgba(15, 23, 42, 0.97) 0%, rgba(8, 12, 22, 0.99) 100%);
            border: 1px solid rgba(71, 85, 105, 0.55);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.88), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }
        .pos-card-surface {
            background: linear-gradient(165deg, rgba(30, 41, 59, 0.78) 0%, rgba(15, 23, 42, 0.94) 100%);
            box-shadow: 0 10px 24px -12px rgba(0, 0, 0, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }
        .pos-card-surface:hover {
            background: linear-gradient(165deg, rgba(36, 49, 70, 0.88) 0%, rgba(17, 26, 46, 0.98) 100%);
            box-shadow: 0 18px 32px -12px rgba(0, 0, 0, 0.8), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }
        @media print {
            body * {
                visibility: hidden !important;
            }
            #thermal-receipt, #thermal-receipt *, #cash-report-receipt, #cash-report-receipt * {
                visibility: visible !important;
            }
            #thermal-receipt, #cash-report-receipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm;
                display: block !important;
            }
        }
    </style>
</head>
<body class="h-full text-slate-100 antialiased flex flex-col overflow-hidden" x-data="posApp()" :data-pos-theme="posTheme">

    <!-- Notification Toast Barcode Scan Error -->
    <div x-show="scanNotification" x-transition class="fixed top-4 right-4 bg-rose-600 text-white font-bold px-4 py-3 rounded-2xl shadow-2xl z-50 flex items-center space-x-2 text-xs border border-rose-400">
        <i class="fa-solid fa-triangle-exclamation text-base"></i>
        <span x-text="scanNotification"></span>
    </div>

    <!-- ==================== PANTALLA DE INICIO DE SESIÓN (PIN TÁCTIL + CORREO) ==================== -->
    <div x-show="!currentUser" class="fixed inset-0 bg-slate-950/95 backdrop-blur-xl z-50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-slate-900/95 border border-slate-800 rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl relative overflow-hidden">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-orange-500 via-amber-400 to-emerald-400"></div>

            <div class="text-center mb-5">
                <img src="assets/asados-logo.png" alt="Logo Asados" class="w-16 h-16 rounded-2xl mx-auto mb-2.5 shadow-xl ring-2 ring-orange-500/40 object-cover">
                <h2 class="text-xl font-extrabold text-white tracking-tight">Asados POS Pro</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">Salón en Vivo · Menú QR · Parrilla & Facturación DGII</p>
            </div>

            <!-- Selector de Modo de Acceso -->
            <div class="grid grid-cols-2 gap-1.5 bg-slate-950 p-1 rounded-2xl border border-slate-800 mb-4 text-xs">
                <button type="button" @click="loginMode = 'pin'; loginError = ''"
                        :class="loginMode === 'pin' ? 'pos-active-pill font-extrabold' : 'text-slate-400 hover:text-white font-semibold'"
                        class="py-2 rounded-xl transition-all flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-table-cells"></i><span>PIN Rápido</span>
                </button>
                <button type="button" @click="loginMode = 'password'; loginError = ''"
                        :class="loginMode === 'password' ? 'pos-active-pill font-extrabold' : 'text-slate-400 hover:text-white font-semibold'"
                        class="py-2 rounded-xl transition-all flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-envelope"></i><span>Correo y Clave</span>
                </button>
            </div>

            <!-- Error de Login -->
            <div x-show="loginError" x-transition class="bg-rose-500/15 text-rose-300 border border-rose-500/35 px-3.5 py-2 rounded-xl text-xs font-bold mb-4 text-center" x-text="loginError"></div>

            <!-- MODO 1: TECLADO TÁCTIL DE PIN (4 DÍGITOS) -->
            <div x-show="loginMode === 'pin'" class="space-y-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2 text-center">1. Selecciona tu perfil</label>
                    <div class="grid grid-cols-2 gap-2 max-h-32 overflow-y-auto pr-0.5">
                        <template x-for="st in pinStaffList.filter(u => u.has_pin == 1)" :key="'pin-u-' + st.id">
                            <button type="button" @click="selectedPinUserId = st.id; pinInput = ''; loginError = ''"
                                    :class="selectedPinUserId == st.id ? 'bg-orange-500/20 border-orange-500 text-white ring-1 ring-orange-500/40' : 'bg-slate-950/80 border-slate-800 text-slate-300 hover:border-slate-700'"
                                    class="p-2.5 rounded-2xl border text-left transition-all flex items-center space-x-2.5">
                                <div class="w-8 h-8 rounded-xl flex items-center justify-center text-xs font-extrabold uppercase shrink-0"
                                     :class="selectedPinUserId == st.id ? 'bg-orange-500 text-slate-950' : 'bg-slate-800 text-slate-300'"
                                     x-text="(st.name || 'U').slice(0, 1)"></div>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold truncate" x-text="st.name"></p>
                                    <p class="text-[10px] text-orange-300/90 truncate" x-text="st.role_name"></p>
                                </div>
                            </button>
                        </template>
                    </div>
                    <p x-show="pinStaffList.filter(u => u.has_pin == 1).length === 0" class="text-xs text-slate-400 text-center py-3">
                        Aún no hay empleados con PIN asignado. Ingresa con correo y configura los PINs en Usuarios.
                    </p>
                </div>

                <!-- Indicador de 4 puntos -->
                <div x-show="pinStaffList.filter(u => u.has_pin == 1).length > 0" class="space-y-3">
                    <div class="flex justify-center items-center space-x-3.5 py-1">
                        <template x-for="slot in [1, 2, 3, 4]" :key="slot">
                            <div class="w-4 h-4 rounded-full transition-all duration-150 border-2"
                                 :class="pinInput.length >= slot ? 'bg-orange-400 border-orange-300 scale-110 shadow-[0_0_10px_#fb923c]' : 'bg-slate-950 border-slate-700'"></div>
                        </template>
                    </div>

                    <!-- Teclado Numérico Táctil -->
                    <div class="grid grid-cols-3 gap-2">
                        <template x-for="digit in ['1','2','3','4','5','6','7','8','9']" :key="digit">
                            <button type="button" @click="pressPinKey(digit)"
                                    class="bg-slate-800/90 hover:bg-slate-700 active:bg-orange-500 active:text-slate-950 border border-slate-700/80 text-white font-mono font-extrabold text-lg py-3 rounded-2xl transition-all shadow active:scale-95"
                                    x-text="digit"></button>
                        </template>
                        <button type="button" @click="pinInput = ''; loginError = ''"
                                class="bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-400 hover:text-rose-300 font-bold text-xs py-3 rounded-2xl transition-all">
                            Limpiar
                        </button>
                        <button type="button" @click="pressPinKey('0')"
                                class="bg-slate-800/90 hover:bg-slate-700 active:bg-orange-500 active:text-slate-950 border border-slate-700/80 text-white font-mono font-extrabold text-lg py-3 rounded-2xl transition-all shadow active:scale-95">
                            0
                        </button>
                        <button type="button" @click="pinInput = pinInput.slice(0, -1)"
                                class="bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 font-bold text-sm py-3 rounded-2xl transition-all">
                            <i class="fa-solid fa-delete-left"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- MODO 2: CORREO Y CONTRASEÑA -->
            <form x-show="loginMode === 'password'" @submit.prevent="login()" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Correo Electrónico</label>
                    <input type="email" x-model="loginForm.email" required class="w-full bg-slate-800 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-orange-500 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Contraseña</label>
                    <input type="password" x-model="loginForm.password" required class="w-full bg-slate-800 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-orange-500 text-sm">
                </div>
                <button type="submit" class="w-full pos-active-pill font-extrabold py-3.5 rounded-xl shadow-lg transition-all text-sm">
                    Iniciar Sesión
                </button>
            </form>

            <p class="text-[10px] text-center text-slate-500 mt-5 font-medium tracking-wide">
                Desarrollado por <strong class="text-slate-400">J&L Soft</strong> · Enterprise POS Suite
            </p>
        </div>
    </div>

    <!-- Header / Barra Superior (Glassmorphic sin solapamientos) -->
    <header x-show="currentUser" class="bg-slate-950/85 backdrop-blur-xl border-b border-slate-800/90 px-4 lg:px-5 py-2.5 flex items-center justify-between gap-3 shadow-xl shrink-0 z-20">
        <!-- Marca (shrink-0 para nunca solaparse con los módulos) -->
        <div class="flex items-center space-x-2.5 shrink-0">
            <div class="relative">
                <img src="assets/asados-logo.png" alt="Logo" class="w-10 h-10 rounded-xl shadow-lg ring-2 ring-orange-500/40 object-cover">
                <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-slate-950"></span>
            </div>
            <div class="leading-tight">
                <div class="flex items-center space-x-1.5">
                    <h1 class="text-sm xl:text-base font-extrabold tracking-tight text-white">POS Pro</h1>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border"
                          :class="business.dgii_enabled == 1 ? 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40' : 'bg-orange-500/15 text-orange-300 border-orange-500/35'"
                          x-text="business.dgii_enabled == 1 ? 'e-CF' : 'Comercial'"></span>
                </div>
                <p class="text-[11px] text-slate-400 font-medium max-w-[130px] xl:max-w-[190px] truncate" x-text="business.business_name || 'Restaurante & Asados'"></p>
            </div>
        </div>

        <!-- Navegación por Módulos Filtrados según Rol (Scrollable limpio sin barra blanca) -->
        <nav class="hidden md:flex items-center space-x-1 bg-slate-900/90 p-1 rounded-2xl border border-slate-800/90 overflow-x-auto no-scrollbar min-w-0 shadow-inner">
            <button x-show="isTabAllowed('pos')" @click="activeTab = 'pos'; $nextTick(() => focusBarcodeSearch())" :class="activeTab === 'pos' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-cash-register"></i><span>POS</span>
            </button>
            <button x-show="isTabAllowed('orders')" @click="activeTab = 'orders'; loadOrders()" :class="activeTab === 'orders' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-bell-concierge"></i><span>Órdenes</span>
            </button>
            <button x-show="isTabAllowed('kitchen')" @click="activeTab = 'kitchen'; loadOrders()" :class="activeTab === 'kitchen' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-fire-burner"></i><span>Cocina</span>
                <span x-show="ordersList.filter(o => o.status === 'pending').length > 0" class="bg-rose-500 text-white text-[10px] px-1.5 py-0.5 rounded-full font-extrabold shadow animate-pulse" x-text="ordersList.filter(o => o.status === 'pending').length"></span>
            </button>
            <button x-show="isTabAllowed('qr_tables')" @click="activeTab = 'qr_tables'; loadQrTables()" :class="activeTab === 'qr_tables' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-qrcode"></i><span>Mesas & QR</span>
            </button>
            <button x-show="isTabAllowed('inventory')" @click="activeTab = 'inventory'; loadInventory()" :class="activeTab === 'inventory' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-boxes-stacked"></i><span>Inventario</span>
            </button>
            <button x-show="isTabAllowed('customers')" @click="activeTab = 'customers'; loadCustomers()" :class="activeTab === 'customers' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-users"></i><span>Clientes</span>
            </button>
            <button x-show="isTabAllowed('reports')" @click="activeTab = 'reports'; loadReports()" :class="activeTab === 'reports' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-chart-line"></i><span>Ventas</span>
            </button>
            <button x-show="isTabAllowed('cash')" @click="activeTab = 'cash'; loadCashStatus()" :class="activeTab === 'cash' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-vault"></i><span>Caja</span>
            </button>
            <button x-show="isTabAllowed('users')" @click="activeTab = 'users'; loadUsers()" :class="activeTab === 'users' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-user-gear"></i><span>Usuarios</span>
            </button>
            <button x-show="isTabAllowed('dgii_config')" @click="activeTab = 'dgii_config'; loadBusinessConfig()" :class="activeTab === 'dgii_config' ? 'pos-active-pill' : 'text-slate-400 hover:text-white hover:bg-slate-800/80'" class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center space-x-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-shield-halved"></i><span>DGII</span>
            </button>
        </nav>

        <!-- Acciones Derecha (shrink-0) -->
        <div class="flex items-center space-x-2 shrink-0">
            <!-- Selector Rápido de Ambiente / Tema Visual -->
            <button type="button" @click="cyclePosTheme()"
                    class="bg-slate-900 hover:bg-slate-800 border border-slate-700/80 text-slate-200 text-xs px-2.5 py-2 rounded-xl font-bold transition-all flex items-center space-x-1.5 shadow-sm"
                    title="Cambiar estilo visual del POS">
                <span x-text="posTheme === 'ember' ? '🔥' : (posTheme === 'sapphire' ? '💎' : '🌿')"></span>
                <span class="hidden 2xl:inline text-[11px]" x-text="posTheme === 'ember' ? 'Brasas' : (posTheme === 'sapphire' ? 'Zafiro' : 'Esmeralda')"></span>
            </button>

            <button x-show="canInstallPwa" @click="installPwaApp()" type="button"
                    class="bg-orange-600 hover:bg-orange-500 text-white text-xs px-2.5 py-2 rounded-xl font-bold shadow transition-all flex items-center space-x-1.5"
                    title="Instalar como aplicación en este equipo">
                <i class="fa-solid fa-download"></i>
                <span class="hidden xl:inline">App</span>
            </button>

            <!-- Toggle Modo DGII / Sin DGII (Solo Admin) -->
            <template x-if="currentUser?.role_name === 'Administrador'">
                <button @click="toggleDgiiMode()"
                        :class="business.dgii_enabled == 1 ? 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40' : 'bg-slate-900 text-slate-300 border-slate-700/80 hover:border-slate-600'"
                        class="text-xs px-2.5 py-2 rounded-xl border font-bold transition-all flex items-center space-x-1.5"
                        title="Cambiar entre Modo Comercial y Facturación Electrónica DGII">
                    <i class="fa-solid fa-shield-halved text-[11px]" :class="business.dgii_enabled == 1 ? 'text-indigo-400' : 'text-slate-400'"></i>
                    <span class="hidden xl:inline text-[11px]" x-text="business.dgii_enabled == 1 ? 'DGII Activo' : 'Sin DGII'"></span>
                </button>
            </template>

            <!-- Usuario Conectado -->
            <div class="flex items-center space-x-2 bg-slate-900/90 pl-2.5 pr-2 py-1.5 rounded-2xl border border-slate-800">
                <div class="w-7 h-7 rounded-xl pos-active-pill flex items-center justify-center text-xs font-extrabold uppercase shrink-0"
                     x-text="(currentUser?.name || 'U').slice(0, 1)"></div>
                <div class="hidden xl:block text-left leading-tight">
                    <p class="text-xs font-bold text-white max-w-[115px] truncate" x-text="currentUser?.name || 'Usuario'"></p>
                    <p class="text-[10px] font-semibold text-orange-300" x-text="currentUser?.role_name || 'Rol'"></p>
                </div>
                <button @click="logout()" class="text-slate-400 hover:text-rose-400 text-xs p-1.5 rounded-lg hover:bg-rose-500/10 transition-colors" title="Cerrar Sesión">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Menú Móvil (Unificado con el tema activo y sin barra blanca) -->
    <div x-show="currentUser" class="md:hidden bg-slate-950/90 backdrop-blur-xl border-b border-slate-800/90 flex items-center px-2 py-2 text-[11px] overflow-x-auto no-scrollbar gap-1.5 shrink-0">
        <button x-show="isTabAllowed('pos')" @click="activeTab = 'pos'; $nextTick(() => focusBarcodeSearch())" :class="activeTab === 'pos' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-cash-register mb-0.5 text-sm"></i><span>POS</span></button>
        <button x-show="isTabAllowed('orders')" @click="activeTab = 'orders'; loadOrders()" :class="activeTab === 'orders' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-bell-concierge mb-0.5 text-sm"></i><span>Órdenes</span></button>
        <button x-show="isTabAllowed('kitchen')" @click="activeTab = 'kitchen'; loadOrders()" :class="activeTab === 'kitchen' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-fire-burner mb-0.5 text-sm"></i><span>Cocina</span></button>
        <button x-show="isTabAllowed('qr_tables')" @click="activeTab = 'qr_tables'; loadQrTables()" :class="activeTab === 'qr_tables' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-qrcode mb-0.5 text-sm"></i><span>QR Mesas</span></button>
        <button x-show="isTabAllowed('inventory')" @click="activeTab = 'inventory'; loadInventory()" :class="activeTab === 'inventory' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-boxes-stacked mb-0.5 text-sm"></i><span>Inventario</span></button>
        <button x-show="isTabAllowed('customers')" @click="activeTab = 'customers'; loadCustomers()" :class="activeTab === 'customers' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-users mb-0.5 text-sm"></i><span>Clientes</span></button>
        <button x-show="isTabAllowed('reports')" @click="activeTab = 'reports'; loadReports()" :class="activeTab === 'reports' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-chart-line mb-0.5 text-sm"></i><span>Ventas</span></button>
        <button x-show="isTabAllowed('cash')" @click="activeTab = 'cash'; loadCashStatus()" :class="activeTab === 'cash' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-vault mb-0.5 text-sm"></i><span>Caja</span></button>
        <button x-show="isTabAllowed('users')" @click="activeTab = 'users'; loadUsers()" :class="activeTab === 'users' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-user-gear mb-0.5 text-sm"></i><span>Usuarios</span></button>
        <button x-show="isTabAllowed('dgii_config')" @click="activeTab = 'dgii_config'; loadBusinessConfig()" :class="activeTab === 'dgii_config' ? 'pos-active-pill font-extrabold' : 'text-slate-400 bg-slate-900/60'" class="flex flex-col items-center px-3 py-1.5 rounded-xl whitespace-nowrap transition-all"><i class="fa-solid fa-shield-halved mb-0.5 text-sm"></i><span>DGII</span></button>
    </div>

    <!-- ==================== MÓDULO 1: POS (PUNTO DE VENTA) ==================== -->
    <main x-show="currentUser && activeTab === 'pos'" class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 overflow-hidden">
        <!-- Izquierda: Catálogo Gastronómico / Comercial -->
        <section class="lg:col-span-7 xl:col-span-8 flex flex-col min-h-0 p-4 lg:p-5 overflow-y-auto">
            <!-- Fila 1: Buscador amplio + Indicadores rápidos (nunca se aplasta con las categorías) -->
            <div class="mb-3.5 flex items-center gap-2.5">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-orange-400 text-sm"></i>
                    </span>
                    <input type="text" x-ref="barcodeInput" x-model="searchQuery" @keydown.enter.prevent="handleBarcodeScan()"
                           placeholder="Escanea código de barras o busca plato, corte, bebida..."
                           class="w-full pl-11 pr-20 py-3 bg-slate-900/90 border border-slate-700/90 focus:border-orange-500 rounded-2xl text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 transition-all shadow-inner text-white font-medium placeholder-slate-400">
                    <button x-show="searchQuery" type="button" @click="searchQuery = ''; focusBarcodeSearch()"
                            class="absolute inset-y-0 right-12 flex items-center px-2 text-slate-400 hover:text-white">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </button>
                    <span class="hidden sm:flex absolute inset-y-0 right-3 items-center pointer-events-none">
                        <kbd class="text-[10px] font-mono text-slate-400 bg-slate-800 border border-slate-700 px-1.5 py-0.5 rounded-md">F2</kbd>
                    </span>
                </div>
                <div class="hidden sm:flex items-center space-x-2 bg-slate-900/90 border border-slate-800 px-3.5 py-3 rounded-2xl text-xs font-bold text-slate-300 shrink-0">
                    <span class="w-2 h-2 rounded-full" :class="cashStatus.status === 'open' ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-rose-400'"></span>
                    <span class="font-mono text-white" x-text="filteredProducts.length"></span>
                    <span class="text-slate-400 text-[11px]">ítems</span>
                </div>
            </div>

            <!-- Fila 2: Carrusel de Categorías con Íconos Inteligentes (sin barra blanca) -->
            <div class="mb-4 flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5 shrink-0">
                <button type="button" @click="selectedCategory = 'all'"
                        :class="selectedCategory === 'all' ? 'pos-active-pill border-transparent' : 'bg-slate-900/85 text-slate-300 hover:bg-slate-800 hover:text-white border-slate-800'"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap border flex items-center space-x-1.5 shrink-0">
                    <i class="fa-solid fa-border-all text-[11px]"></i>
                    <span>Todos</span>
                </button>
                <template x-for="cat in categories" :key="cat">
                    <button type="button" @click="selectedCategory = cat"
                            :class="selectedCategory === cat ? 'pos-active-pill border-transparent' : 'bg-slate-900/85 text-slate-300 hover:bg-slate-800 hover:text-white border-slate-800'"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap border flex items-center space-x-1.5 shrink-0">
                        <i class="fa-solid text-[11px]"
                           :class="[getCategoryMeta(cat).icon, selectedCategory === cat ? 'text-white' : getCategoryMeta(cat).iconColor]"></i>
                        <span x-text="cat"></span>
                    </button>
                </template>
            </div>

            <!-- Barra Rápida de Órdenes por Cobrar (Sin salir del POS) -->
            <div x-show="ordersList.length > 0" class="mb-4 bg-slate-900/90 border border-amber-500/30 rounded-2xl p-3 space-y-2 shadow-lg shrink-0">
                <div class="flex justify-between items-center text-xs">
                    <span class="font-extrabold text-amber-200 flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-lg bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-amber-400">
                            <i class="fa-solid fa-bell-concierge text-[11px]"></i>
                        </span>
                        <span>Órdenes Abiertas / Listas para Cobrar (<span class="font-mono" x-text="ordersList.length"></span>)</span>
                    </span>
                    <button type="button" @click="loadOrders()" class="text-[11px] text-slate-400 hover:text-white font-semibold"><i class="fa-solid fa-rotate mr-1"></i>Actualizar</button>
                </div>
                <div class="flex gap-2 overflow-x-auto no-scrollbar pb-0.5">
                    <template x-for="ord in [...ordersList].sort((a,b) => (a.status === 'ready' ? -1 : 1) - (b.status === 'ready' ? -1 : 1))" :key="'pos-ord-' + ord.id">
                        <button type="button" @click="sendOrderToPos(ord)"
                                :class="{
                                    'bg-emerald-500/15 border-emerald-500/60 hover:bg-emerald-500/25 text-emerald-100': ord.status === 'ready',
                                    'bg-sky-500/15 border-sky-500/45 hover:bg-sky-500/25 text-sky-100': ord.status === 'preparing',
                                    'bg-amber-500/15 border-amber-500/45 hover:bg-amber-500/25 text-amber-100': ord.status === 'pending'
                                }"
                                class="px-3 py-2 rounded-xl border text-left transition-all whitespace-nowrap flex items-center space-x-3 shrink-0 shadow-sm">
                            <div>
                                <div class="text-xs font-extrabold flex items-center space-x-1.5">
                                    <span x-text="'#' + ord.id + ' ' + ord.table_or_customer + (ord.guest_name ? ' · ' + ord.guest_name : '')"></span>
                                    <span x-show="ord.source === 'qr'" class="text-[9px] bg-orange-500 text-slate-950 px-1.5 py-0.5 rounded font-extrabold">📱 QR</span>
                                    <span x-show="ord.bill_requested == 1" class="text-[9px] bg-rose-500 text-white px-1.5 py-0.5 rounded font-extrabold animate-pulse">🧾 CUENTA</span>
                                    <span class="text-[9px] uppercase px-1.5 py-0.5 rounded bg-black/35 font-extrabold"
                                          x-text="ord.status === 'ready' ? 'LISTA' : (ord.status === 'preparing' ? 'PREPARANDO' : 'EN ESPERA')"></span>
                                </div>
                                <div class="text-[10px] opacity-85 font-mono mt-0.5"
                                     x-text="(ord.items || []).length + ' ítem(s) · Sub RD$' + (ord.items || []).reduce((s, it) => s + (parseFloat(it.quantity) * parseFloat(it.unit_price)), 0).toFixed(0)"></div>
                            </div>
                            <span class="bg-white/15 hover:bg-white/25 px-2.5 py-1 rounded-lg text-[10px] font-extrabold">Cobrar →</span>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Grid Productos con Identidad Visual por Categoría -->
            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3.5 pb-20">
                <template x-for="product in filteredProducts" :key="product.id">
                    <div @click="addToCart(product); playBeep('success')"
                         :class="[
                             getCartProductQty(product.id) > 0
                                 ? 'border-orange-500/80 ring-1 ring-orange-500/30'
                                 : ('border-slate-800/90 ' + getCategoryMeta(product.category_name).hoverBorder),
                             (product.product_type !== 'prepared' && parseInt(product.stock) <= 0) ? 'opacity-60' : ''
                         ]"
                         class="pos-card-surface relative overflow-hidden border rounded-2xl p-3.5 flex flex-col justify-between cursor-pointer transition-all duration-200 transform hover:-translate-y-1 group">

                        <!-- Franja superior de color según categoría -->
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r opacity-90"
                             :class="getCategoryMeta(product.category_name).bar"></div>

                        <div>
                            <div class="flex justify-between items-center gap-1.5 mb-2.5 pt-0.5">
                                <span :class="getCategoryMeta(product.category_name).badge"
                                      class="inline-flex items-center space-x-1.5 text-[10px] font-bold px-2.5 py-0.5 rounded-full border truncate max-w-[70%]">
                                    <i class="fa-solid text-[9px]" :class="getCategoryMeta(product.category_name).icon"></i>
                                    <span class="truncate" x-text="product.category_name || 'Menú'"></span>
                                </span>

                                <!-- Insignia dinámica: Cantidad en carrito / Cocina / Stock -->
                                <template x-if="getCartProductQty(product.id) > 0">
                                    <span class="bg-orange-500 text-slate-950 text-[10px] font-extrabold font-mono px-2 py-0.5 rounded-full shadow"
                                          x-text="getCartProductQty(product.id) + 'x'"></span>
                                </template>
                                <template x-if="getCartProductQty(product.id) === 0 && product.product_type === 'prepared'">
                                    <span class="text-[10px] font-bold text-amber-300/90 bg-amber-500/10 border border-amber-500/20 px-2 py-0.5 rounded-full whitespace-nowrap">
                                        <i class="fa-solid fa-fire-burner text-[9px] mr-0.5"></i>Cocina
                                    </span>
                                </template>
                                <template x-if="getCartProductQty(product.id) === 0 && product.product_type !== 'prepared'">
                                    <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full whitespace-nowrap border"
                                          :class="parseInt(product.stock) <= 0
                                              ? 'bg-rose-500/15 text-rose-300 border-rose-500/30'
                                              : (parseInt(product.stock) <= 5 ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-slate-900/80 text-slate-400 border-slate-800')"
                                          x-text="parseInt(product.stock) <= 0 ? 'Agotado' : ('Stock ' + product.stock)"></span>
                                </template>
                            </div>

                            <h3 class="text-sm font-bold text-slate-100 group-hover:text-white transition-colors line-clamp-2 leading-snug" x-text="product.name"></h3>
                        </div>

                        <div class="mt-3.5 pt-2.5 border-t border-slate-800/80 flex items-center justify-between">
                            <div class="flex items-baseline space-x-0.5">
                                <span class="text-[11px] font-bold text-emerald-400/80">RD$</span>
                                <span class="text-base sm:text-lg font-extrabold text-emerald-400 font-mono tracking-tight" x-text="parseFloat(product.sale_price).toFixed(2)"></span>
                            </div>
                            <div :class="getCategoryMeta(product.category_name).btnHover"
                                 class="w-8 h-8 rounded-xl bg-slate-800/90 border border-slate-700/80 text-slate-300 flex items-center justify-center transition-all duration-200 shadow-sm group-active:scale-90">
                                <i class="fa-solid fa-plus text-xs"></i>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        <!-- Derecha: Terminal de Ticket & Cobro Multi-Ticket -->
        <section class="lg:col-span-5 xl:col-span-4 bg-slate-950/90 backdrop-blur-xl border-l border-slate-800/90 flex flex-col h-full min-h-0 overflow-hidden shadow-2xl z-10">

            <!-- Barra de Pestañas Multi-Ticket / Ventas Simultáneas -->
            <div class="p-2 border-b border-slate-800/90 bg-slate-950/95 flex items-center space-x-1.5 overflow-x-auto no-scrollbar shrink-0">
                <template x-for="(t, idx) in tickets" :key="t.id">
                    <div @click="selectTicket(idx)"
                         :class="idx === activeTicketIndex ? 'pos-active-pill border-transparent font-extrabold' : 'bg-slate-900 text-slate-400 border-slate-800 hover:bg-slate-800 hover:text-slate-200 font-semibold'"
                         class="px-3 py-1.5 rounded-xl border text-xs cursor-pointer transition-all flex items-center space-x-2 whitespace-nowrap group shrink-0">
                        <i class="fa-solid fa-receipt text-[11px]"></i>
                        <span x-text="t.name"></span>
                        <span class="text-[10px] opacity-90 font-mono font-bold bg-black/20 px-1.5 py-0.5 rounded-md" x-text="'RD$' + getTicketTotal(t).toFixed(0)"></span>
                        <button type="button" @click.stop="closeTicket(idx)" class="opacity-75 hover:opacity-100 hover:text-rose-200 ml-0.5 p-0.5" title="Cerrar ticket">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                </template>
                <button type="button" @click="addNewTicket()" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-orange-300 hover:text-orange-200 border border-dashed border-slate-700 hover:border-orange-500/50 text-xs font-bold transition-all flex items-center space-x-1 whitespace-nowrap shrink-0" title="Abrir nuevo ticket en espera (F4)">
                    <i class="fa-solid fa-plus text-[11px]"></i>
                    <span>Nuevo</span>
                    <kbd class="hidden xl:inline text-[9px] font-mono opacity-75 bg-slate-800 px-1 rounded">F4</kbd>
                </button>
            </div>

            <!-- Encabezado Ticket Activo -->
            <div class="px-3.5 py-2.5 border-b border-slate-800/90 flex justify-between items-center bg-slate-900/70 shrink-0 gap-2">
                <div class="flex items-center space-x-2 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-orange-500/15 border border-orange-500/30 text-orange-400 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-cart-shopping text-xs"></i>
                    </span>
                    <span class="font-extrabold text-sm text-white truncate" x-text="currentTicket ? currentTicket.name : 'Ticket de Venta'"></span>
                    <span x-show="cart.length > 0" class="bg-slate-800 text-slate-300 border border-slate-700 px-2 py-0.5 rounded-full text-[10px] font-mono font-bold whitespace-nowrap"
                          x-text="cart.reduce((s, i) => s + parseFloat(i.quantity || 0), 0) + ' u.'"></span>
                    <span x-show="business.dgii_enabled == 0" class="bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap">Comercial</span>
                </div>
                <button @click="clearCart()" class="text-xs text-rose-400 hover:text-rose-300 font-bold px-2.5 py-1 rounded-lg hover:bg-rose-500/10 transition-colors shrink-0">
                    <i class="fa-solid fa-trash-can mr-1"></i>Vaciar
                </button>
            </div>

            <!-- Selector Cliente y Tipo e-CF (Compacto) -->
            <div class="px-3.5 py-2.5 border-b border-slate-800/90 bg-slate-900/40 space-y-2 shrink-0">
                <div class="grid gap-2" :class="selectedCustomer == 1 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1'">
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="text-[11px] font-semibold text-slate-400">Cliente (RNC/Cédula)</label>
                            <button @click="openQuickCustomerModal()" class="text-[11px] text-orange-400 hover:text-orange-300 font-bold">+ Nuevo</button>
                        </div>
                        <select x-model="selectedCustomer" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none focus:border-orange-500 text-slate-200 font-medium">
                            <template x-for="cust in customers" :key="cust.id">
                                <option :value="cust.id" x-text="cust.business_name + ' (' + cust.rnc_cedula + ')'"></option>
                            </template>
                        </select>
                    </div>
                    <div x-show="selectedCustomer == 1">
                        <label class="block text-[11px] font-semibold text-slate-400 mb-1">Nombre / Mesa en Ticket</label>
                        <input type="text" x-model="customerName" placeholder="Ej: Mesa 2 - Luis..."
                               class="w-full bg-slate-900 border border-slate-800 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none focus:border-orange-500 text-white font-semibold placeholder-slate-500">
                    </div>
                </div>

                <!-- Si DGII está activo, muestra selector e-CF -->
                <div x-show="business.dgii_enabled == 1" class="flex items-center gap-2">
                    <label class="text-[11px] font-semibold text-slate-400 whitespace-nowrap">e-CF:</label>
                    <select x-model="ecfType" class="flex-1 bg-slate-900 border border-slate-800 rounded-xl px-2.5 py-1.5 text-xs focus:outline-none focus:border-orange-500 text-slate-200">
                        <option value="32">32 - Factura de Consumo e-CF</option>
                        <option value="31">31 - Factura de Crédito Fiscal e-CF</option>
                        <option value="34">34 - Nota de Crédito e-CF</option>
                        <option value="33">33 - Nota de Débito e-CF</option>
                        <option value="45">45 - Comprobante Gubernamental e-CF</option>
                        <option value="44">44 - Regímenes Especiales e-CF</option>
                    </select>
                </div>
            </div>

            <!-- Items Carrito (Tarjetas limpias de fácil lectura) -->
            <div class="flex-1 min-h-[180px] overflow-y-auto px-3 py-2.5 space-y-2">
                <template x-for="(item, index) in cart" :key="index">
                    <div class="bg-slate-900/90 hover:bg-slate-900 border border-slate-800/90 rounded-2xl px-3 py-2 flex items-center justify-between gap-2 transition-colors shadow-sm">
                        <div class="flex-1 min-w-0">
                            <h4 class="text-xs sm:text-sm font-bold text-white truncate" x-text="item.name"></h4>
                            <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                                <p class="text-[11px] text-slate-400 font-mono" x-text="'RD$' + parseFloat(item.sale_price).toFixed(2) + ' c/u'"></p>
                                <button x-show="item.wholesale_price && parseFloat(item.wholesale_price) > 0"
                                        type="button" @click="toggleItemWholesale(index)"
                                        :class="item.use_wholesale ? 'bg-amber-500/20 text-amber-300 border-amber-500/50' : 'bg-slate-800 text-slate-400 border-slate-700 hover:text-amber-300'"
                                        class="px-1.5 py-0.5 rounded-md border text-[10px] font-bold transition-colors"
                                        title="Cambiar entre Precio Normal y Mayoreo">
                                    <span x-text="item.use_wholesale ? 'Mayoreo' : 'Normal'"></span>
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center bg-slate-950 border border-slate-800 rounded-xl p-0.5">
                            <button @click="updateQuantity(index, -1)" class="w-6 h-6 rounded-lg hover:bg-slate-800 flex items-center justify-center text-[10px] text-slate-300 hover:text-white transition-colors">
                                <i class="fa-solid fa-minus"></i>
                            </button>
                            <input type="number" min="1" x-model.number="item.quantity" @input="validateCartQuantity(index)" @change="validateCartQuantity(index)"
                                   class="w-10 bg-transparent text-center font-extrabold text-xs text-orange-400 focus:outline-none font-mono">
                            <button @click="updateQuantity(index, 1)" class="w-6 h-6 rounded-lg hover:bg-slate-800 flex items-center justify-center text-[10px] text-slate-300 hover:text-white transition-colors">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </div>
                        <div class="text-right font-extrabold text-xs sm:text-sm text-emerald-400 min-w-[74px] font-mono" x-text="'RD$' + (item.sale_price * item.quantity).toFixed(2)"></div>
                    </div>
                </template>
                <div x-show="cart.length === 0" class="h-full flex flex-col items-center justify-center text-slate-500 py-10 px-4 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center mb-3 shadow-inner">
                        <i class="fa-solid fa-receipt text-2xl text-slate-600"></i>
                    </div>
                    <p class="text-xs font-bold text-slate-400">Ticket listo para facturar</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Toca cualquier plato o escanea un código</p>
                </div>
            </div>

            <!-- Totales y Pago -->
            <div class="p-3 border-t border-slate-800/90 bg-slate-900/80 space-y-2.5 shrink-0">
                <div class="bg-slate-950/80 border border-slate-800/90 rounded-2xl px-3 py-2 space-y-1.5">
                    <div class="flex justify-between text-slate-400 text-[11px]">
                        <span>Subtotal: <strong class="text-slate-200 font-mono" x-text="'RD$' + subtotal.toFixed(2)"></strong></span>
                        <span>ITBIS incl.: <strong class="text-slate-200 font-mono" x-text="'RD$' + taxTotal.toFixed(2)"></strong></span>
                    </div>
                    <label class="flex items-center justify-between text-[11px] cursor-pointer rounded-xl px-2.5 py-1.5 border transition-colors"
                           :class="includeTip ? 'bg-amber-500/15 border-amber-500/40 text-amber-200' : 'bg-slate-900/80 hover:bg-slate-900 border-slate-800 text-slate-300'">
                        <span class="flex items-center space-x-2 font-semibold">
                            <input type="checkbox" x-model="includeTip" class="rounded border-slate-600 bg-slate-800 text-amber-500 focus:ring-amber-500">
                            <span>Propina Legal (10% opcional)</span>
                        </span>
                        <span class="font-mono font-bold" :class="includeTip ? 'text-amber-300' : 'text-slate-500'" x-text="'RD$' + tipAmount.toFixed(2)"></span>
                    </label>
                    <div class="flex justify-between items-baseline pt-1.5 border-t border-slate-800">
                        <span class="text-sm font-extrabold text-white uppercase tracking-wide">Total a Pagar</span>
                        <span class="text-xl font-extrabold text-emerald-400 font-mono tracking-tight" x-text="'RD$' + total.toFixed(2)"></span>
                    </div>
                </div>

                <!-- Métodos de Pago con Color Propio -->
                <div class="grid grid-cols-5 gap-1.5">
                    <button @click="paymentMethod = 'cash'"
                            :class="paymentMethod === 'cash' ? 'bg-emerald-600 border-emerald-400 text-white shadow-lg shadow-emerald-600/25' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800 hover:text-slate-200'"
                            class="py-2 rounded-xl text-[10px] font-bold border transition-all flex flex-col items-center justify-center">
                        <i class="fa-solid fa-money-bill-wave mb-0.5 text-xs"></i> Efectivo
                    </button>
                    <button @click="paymentMethod = 'card'"
                            :class="paymentMethod === 'card' ? 'bg-indigo-600 border-indigo-400 text-white shadow-lg shadow-indigo-600/25' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800 hover:text-slate-200'"
                            class="py-2 rounded-xl text-[10px] font-bold border transition-all flex flex-col items-center justify-center">
                        <i class="fa-solid fa-credit-card mb-0.5 text-xs"></i> Tarjeta
                    </button>
                    <button @click="paymentMethod = 'transfer'"
                            :class="paymentMethod === 'transfer' ? 'bg-sky-600 border-sky-400 text-white shadow-lg shadow-sky-600/25' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800 hover:text-slate-200'"
                            class="py-2 rounded-xl text-[10px] font-bold border transition-all flex flex-col items-center justify-center">
                        <i class="fa-solid fa-mobile-screen mb-0.5 text-xs"></i> Transfer
                    </button>
                    <button @click="paymentMethod = 'credit'"
                            :class="paymentMethod === 'credit' ? 'bg-amber-600 border-amber-400 text-white shadow-lg shadow-amber-600/25' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800 hover:text-slate-200'"
                            class="py-2 rounded-xl text-[10px] font-bold border transition-all flex flex-col items-center justify-center">
                        <i class="fa-solid fa-file-invoice mb-0.5 text-xs"></i> Crédito
                    </button>
                    <button @click="paymentMethod = 'mixed'"
                            :class="paymentMethod === 'mixed' ? 'bg-purple-600 border-purple-400 text-white shadow-lg shadow-purple-600/25' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800 hover:text-slate-200'"
                            class="py-2 rounded-xl text-[10px] font-bold border transition-all flex flex-col items-center justify-center">
                        <i class="fa-solid fa-layer-group mb-0.5 text-xs"></i> Mixto
                    </button>
                </div>

                <button @click="checkout()" :disabled="cart.length === 0 || loading"
                        title="Atajo rápido: F9"
                        class="w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-400 hover:to-teal-500 disabled:from-slate-800 disabled:to-slate-800 disabled:text-slate-500 text-white font-extrabold py-3 rounded-xl shadow-lg shadow-emerald-600/25 transition-all flex items-center justify-center space-x-2 text-sm active:scale-[0.99]">
                    <span x-show="!loading">
                        <i class="fa-solid fa-check-to-slot mr-1.5"></i>
                        <span x-text="business.dgii_enabled == 1 ? 'Procesar Venta & e-CF' : 'Procesar Venta & Imprimir Ticket'"></span>
                        <span x-show="cart.length > 0" class="font-mono ml-1 bg-black/20 px-2 py-0.5 rounded-lg text-xs" x-text="'RD$' + total.toFixed(2)"></span>
                        <kbd class="hidden xl:inline text-[10px] font-mono bg-black/25 px-1.5 py-0.5 rounded ml-1">F9</kbd>
                    </span>
                    <span x-show="loading"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Procesando Venta...</span>
                </button>
            </div>
        </section>
    </main>

    <!-- ==================== MÓDULO EXTRA 1: ÓRDENES (CAMARERA - MÓVIL / TABLET / DESKTOP) ==================== -->
    <main x-show="currentUser && activeTab === 'orders'" class="flex-1 min-h-0 flex flex-col overflow-hidden bg-slate-950/60 relative">
        <!-- Barra Superior Móvil / Tablet -->
        <div class="lg:hidden grid grid-cols-3 gap-1.5 p-2 bg-slate-900 border-b border-slate-800 shrink-0">
            <button type="button" @click="mobileOrdersView = 'menu'"
                    :class="mobileOrdersView === 'menu' ? 'pos-active-pill font-extrabold' : 'bg-slate-800 text-slate-400'"
                    class="py-2.5 rounded-xl text-xs font-bold flex items-center justify-center space-x-1.5 transition-all">
                <i class="fa-solid fa-map-location-dot"></i><span>Salón & Menú</span>
            </button>
            <button type="button" @click="mobileOrdersView = 'compose'; desktopOrdersTab = 'compose'"
                    :class="mobileOrdersView === 'compose' ? 'bg-orange-600 text-white shadow-md shadow-orange-600/30' : 'bg-slate-800 text-slate-400'"
                    class="py-2.5 rounded-xl text-xs font-bold flex items-center justify-center space-x-1.5 transition-all">
                <i class="fa-solid fa-receipt"></i>
                <span x-text="'Comanda (' + orderForm.items.reduce((s, i) => s + i.quantity, 0) + ')'"></span>
            </button>
            <button type="button" @click="mobileOrdersView = 'active'; desktopOrdersTab = 'active'; loadOrders()"
                    :class="mobileOrdersView === 'active' ? 'bg-orange-600 text-white shadow-md shadow-orange-600/30' : 'bg-slate-800 text-slate-400'"
                    class="py-2.5 rounded-xl text-xs font-bold flex items-center justify-center space-x-1.5 transition-all">
                <i class="fa-solid fa-bell-concierge"></i><span>Abiertas (<span x-text="ordersList.length"></span>)</span>
            </button>
        </div>

        <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 overflow-hidden">
            <!-- Izquierda: Mapa Visual del Salón en Vivo + Carta Táctil -->
            <section :class="mobileOrdersView === 'menu' ? 'flex' : 'hidden lg:flex'" class="lg:col-span-7 xl:col-span-8 flex-col p-3 sm:p-5 overflow-y-auto min-h-0 space-y-3.5 pb-24 lg:pb-5">
                <!-- Barra Superior de Salón: Conmutador Mapa en Vivo vs Carta + KPIs del Salón -->
                <div class="bg-slate-900/95 border border-slate-800 rounded-2xl p-3 shadow-lg flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex items-center gap-1.5 bg-slate-950 p-1 rounded-xl border border-slate-800">
                        <button type="button" @click="ordersLeftMode = 'floor'"
                                :class="ordersLeftMode === 'floor' ? 'pos-active-pill font-extrabold' : 'text-slate-400 hover:text-white font-semibold'"
                                class="px-3.5 py-2 rounded-lg text-xs transition-all flex items-center space-x-1.5">
                            <i class="fa-solid fa-map-location-dot"></i>
                            <span>Plano del Salón</span>
                        </button>
                        <button type="button" @click="ordersLeftMode = 'menu'"
                                :class="ordersLeftMode === 'menu' ? 'pos-active-pill font-extrabold' : 'text-slate-400 hover:text-white font-semibold'"
                                class="px-3.5 py-2 rounded-lg text-xs transition-all flex items-center space-x-1.5">
                            <i class="fa-solid fa-utensils"></i>
                            <span>Carta / Menú</span>
                        </button>
                    </div>

                    <!-- Indicadores en Vivo del Salón -->
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                        <span class="bg-emerald-500/10 text-emerald-300 border border-emerald-500/25 px-2.5 py-1 rounded-full">
                            ● <span class="font-mono" x-text="floorTables.filter(t => !t.ord).length"></span> Libres
                        </span>
                        <span class="bg-amber-500/10 text-amber-300 border border-amber-500/25 px-2.5 py-1 rounded-full">
                            🔥 <span class="font-mono" x-text="floorTables.filter(t => !!t.ord).length"></span> Ocupadas
                        </span>
                        <span class="bg-slate-950 text-emerald-400 border border-slate-800 px-2.5 py-1 rounded-full font-mono">
                            RD$<span x-text="floorTables.reduce((s, t) => s + t.total, 0).toFixed(0)"></span> en salón
                        </span>
                        <span x-show="ordersList.filter(o => o.bill_requested == 1).length > 0"
                              class="bg-rose-500/20 text-rose-300 border border-rose-500/40 px-2.5 py-1 rounded-full animate-pulse">
                            🧾 <span class="font-mono" x-text="ordersList.filter(o => o.bill_requested == 1).length"></span> Pide Cuenta
                        </span>
                        <button type="button" @click="orderForm.order_type = 'llevar'; editingOrderId = null; orderForm.table_or_customer = 'Para Llevar'; ordersLeftMode = 'menu'"
                                class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-2.5 py-1 rounded-full transition-colors">
                            🛍️ Llevar
                        </button>
                        <button type="button" @click="orderForm.order_type = 'delivery'; editingOrderId = null; orderForm.table_or_customer = 'Delivery'; ordersLeftMode = 'menu'"
                                class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-2.5 py-1 rounded-full transition-colors">
                            🛵 Delivery
                        </button>
                    </div>
                </div>

                <!-- ==================== VISTA A: PLANO VISUAL DEL SALÓN EN VIVO ==================== -->
                <div x-show="ordersLeftMode === 'floor'" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-4 pt-1">
                    <template x-for="tbl in floorTables" :key="'floor-mesa-' + tbl.num">
                        <div class="relative py-1.5">
                            <!-- Respaldo visual de sillas superiores -->
                            <div class="flex justify-center space-x-4 mb-1">
                                <span class="w-7 h-1.5 rounded-full transition-colors"
                                      :class="tbl.ord ? (tbl.ord.bill_requested == 1 ? 'bg-rose-500' : (tbl.ord.status === 'ready' ? 'bg-emerald-400' : 'bg-amber-400')) : 'bg-slate-700/80'"></span>
                                <span class="w-7 h-1.5 rounded-full transition-colors"
                                      :class="tbl.ord ? (tbl.ord.bill_requested == 1 ? 'bg-rose-500' : (tbl.ord.status === 'ready' ? 'bg-emerald-400' : 'bg-amber-400')) : 'bg-slate-700/80'"></span>
                            </div>

                            <!-- Superficie de la Mesa -->
                            <div @click="selectTableForOrder(tbl.name); ordersLeftMode = 'menu'"
                                 :class="{
                                     'border-rose-500 bg-rose-950/30 ring-2 ring-rose-500/30 shadow-rose-900/30': tbl.ord && tbl.ord.bill_requested == 1,
                                     'border-emerald-500/70 bg-emerald-950/20 shadow-emerald-900/20': tbl.ord && tbl.ord.bill_requested != 1 && tbl.ord.status === 'ready',
                                     'border-sky-500/70 bg-sky-950/20 shadow-sky-900/20': tbl.ord && tbl.ord.bill_requested != 1 && tbl.ord.status === 'preparing',
                                     'border-amber-500/70 bg-amber-950/20 shadow-amber-900/20': tbl.ord && tbl.ord.bill_requested != 1 && tbl.ord.status === 'pending',
                                     'border-slate-800 pos-card-surface hover:border-emerald-500/50': !tbl.ord
                                 }"
                                 class="rounded-2xl border-2 p-3.5 cursor-pointer transition-all shadow-xl flex flex-col justify-between min-h-[142px] group">

                                <!-- Cabecera de Mesa -->
                                <div class="flex items-start justify-between gap-1.5">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-8 h-8 rounded-xl font-extrabold font-mono text-xs flex items-center justify-center shadow"
                                              :class="tbl.ord ? (tbl.ord.bill_requested == 1 ? 'bg-rose-500 text-white' : 'bg-orange-500 text-slate-950') : 'bg-slate-800 text-slate-300 group-hover:bg-emerald-500 group-hover:text-slate-950'"
                                              x-text="'M' + tbl.num"></span>
                                        <div>
                                            <h4 class="text-xs font-extrabold text-white leading-tight" x-text="tbl.name"></h4>
                                            <span x-show="!tbl.ord" class="text-[10px] font-bold text-emerald-400">● Libre</span>
                                            <span x-show="tbl.ord" class="text-[10px] font-mono text-slate-400" x-text="tbl.ord ? ('#' + tbl.ord.id + ' · ' + getOrderElapsedMinutes(tbl.ord.created_at) + 'm') : ''"></span>
                                        </div>
                                    </div>
                                    <div class="flex flex-col items-end gap-1">
                                        <span x-show="tbl.ord && tbl.ord.source === 'qr'" class="bg-orange-500 text-slate-950 text-[9px] font-extrabold px-1.5 py-0.5 rounded-md">📱 QR</span>
                                        <span x-show="tbl.ord && tbl.ord.bill_requested == 1" class="bg-rose-600 text-white text-[9px] font-extrabold px-1.5 py-0.5 rounded-md animate-pulse">🧾 CUENTA</span>
                                        <span x-show="tbl.ord && tbl.ord.bill_requested != 1"
                                              :class="{
                                                  'bg-amber-500 text-slate-950': tbl.ord?.status === 'pending',
                                                  'bg-sky-500 text-slate-950': tbl.ord?.status === 'preparing',
                                                  'bg-emerald-500 text-slate-950': tbl.ord?.status === 'ready'
                                              }"
                                              class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded-md"
                                              x-text="tbl.ord?.status === 'pending' ? 'Espera' : (tbl.ord?.status === 'preparing' ? 'Preparando' : 'Lista')"></span>
                                    </div>
                                </div>

                                <!-- Cuerpo: Cliente y Consumo -->
                                <template x-if="tbl.ord">
                                    <div class="mt-2 space-y-2">
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="text-orange-200 font-bold truncate max-w-[115px]" x-text="'👤 ' + (tbl.ord.guest_name || 'Cliente')"></span>
                                            <span class="text-emerald-400 font-extrabold font-mono text-sm"
                                                  x-text="'RD$' + tbl.total.toFixed(0)"></span>
                                        </div>
                                        <!-- Acciones Rápidas de Mesa sin salir del Mapa -->
                                        <div class="grid grid-cols-4 gap-1 pt-1.5 border-t border-white/10" @click.stop>
                                            <button type="button" @click="startAddingToOrder(tbl.ord); ordersLeftMode = 'menu'"
                                                    class="bg-slate-800/90 hover:bg-orange-600 text-orange-300 hover:text-white py-1.5 rounded-lg text-[10px] font-bold transition-colors" title="Agregar más platos">
                                                +Platos
                                            </button>
                                            <button type="button" @click="promptMoveTable(tbl.ord)"
                                                    class="bg-slate-800/90 hover:bg-sky-600 text-sky-300 hover:text-white py-1.5 rounded-lg text-[10px] font-bold transition-colors" title="Mudar cuenta a otra mesa">
                                                ⇄Mudar
                                            </button>
                                            <button type="button" @click="printOrderSlip(tbl.ord)"
                                                    class="bg-slate-800/90 hover:bg-slate-700 text-slate-200 py-1.5 rounded-lg text-[10px] font-bold transition-colors" title="Imprimir pre-cuenta">
                                                <i class="fa-solid fa-print"></i>
                                            </button>
                                            <button type="button" x-show="isTabAllowed('pos')" @click="sendOrderToPos(tbl.ord)"
                                                    class="bg-emerald-600 hover:bg-emerald-500 text-white py-1.5 rounded-lg text-[10px] font-extrabold transition-colors" title="Facturar en Caja POS">
                                                $
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="!tbl.ord">
                                    <div class="mt-3 pt-2 border-t border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500 group-hover:text-emerald-300">
                                        <span>Disponible</span>
                                        <span class="font-bold">Abrir →</span>
                                    </div>
                                </template>
                            </div>

                            <!-- Respaldo visual de sillas inferiores -->
                            <div class="flex justify-center space-x-4 mt-1">
                                <span class="w-7 h-1.5 rounded-full transition-colors"
                                      :class="tbl.ord ? (tbl.ord.bill_requested == 1 ? 'bg-rose-500' : (tbl.ord.status === 'ready' ? 'bg-emerald-400' : 'bg-amber-400')) : 'bg-slate-700/80'"></span>
                                <span class="w-7 h-1.5 rounded-full transition-colors"
                                      :class="tbl.ord ? (tbl.ord.bill_requested == 1 ? 'bg-rose-500' : (tbl.ord.status === 'ready' ? 'bg-emerald-400' : 'bg-amber-400')) : 'bg-slate-700/80'"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- ==================== VISTA B: CARTA & MENÚ TÁCTIL ==================== -->
                <div x-show="ordersLeftMode === 'menu'" class="space-y-3.5">
                    <!-- Banner de Mesa Seleccionada -->
                    <div class="bg-slate-900/90 border border-orange-500/35 rounded-2xl px-3.5 py-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center space-x-2 text-xs">
                            <span class="w-7 h-7 rounded-lg bg-orange-500/20 text-orange-400 flex items-center justify-center"><i class="fa-solid fa-chair"></i></span>
                            <div>
                                <span class="text-slate-400 text-[11px]">Tomando pedido para:</span>
                                <strong class="text-white font-extrabold ml-1" x-text="orderForm.table_or_customer || 'Selecciona una mesa'"></strong>
                            </div>
                        </div>
                        <button type="button" @click="ordersLeftMode = 'floor'" class="bg-slate-800 hover:bg-slate-700 text-orange-300 border border-slate-700 px-3 py-1.5 rounded-xl text-xs font-bold">
                            <i class="fa-solid fa-map-location-dot mr-1"></i>Ver Mapa de Mesas
                        </button>
                    </div>

                    <!-- Buscador y Categorías -->
                    <div class="space-y-2.5">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400"><i class="fa-solid fa-magnifying-glass text-orange-400"></i></span>
                            <input type="text" x-model="orderSearchQuery" placeholder="Buscar corte, asado, guarnición o bebida..."
                                   class="w-full pl-11 pr-4 py-2.5 bg-slate-900 border border-slate-800 focus:border-orange-500 rounded-2xl text-sm focus:outline-none text-white">
                        </div>
                        <div class="flex gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                            <button @click="orderCategoryFilter = 'all'" :class="orderCategoryFilter === 'all' ? 'pos-active-pill border-transparent' : 'bg-slate-900 text-slate-300 border-slate-800'" class="px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap border transition-colors">Todos</button>
                            <template x-for="cat in categories" :key="cat">
                                <button @click="orderCategoryFilter = cat" :class="orderCategoryFilter === cat ? 'pos-active-pill border-transparent' : 'bg-slate-900 text-slate-300 border-slate-800'" class="px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap border transition-colors flex items-center space-x-1.5">
                                    <i class="fa-solid text-[10px]" :class="getCategoryMeta(cat).icon"></i>
                                    <span x-text="cat"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Grid Productos para Orden (Táctil) -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-2.5 sm:gap-3">
                        <template x-for="product in filteredOrderProducts" :key="'ord-' + product.id">
                            <div @click="addProductToOrder(product)"
                                 :class="getOrderItemQty(product.id) > 0 ? 'border-orange-500 bg-orange-950/20' : 'border-slate-800 pos-card-surface hover:border-orange-500/60'"
                                 class="relative overflow-hidden border rounded-2xl p-3.5 flex flex-col justify-between cursor-pointer transition-all shadow active:scale-95 group min-h-[112px]">
                                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r opacity-90" :class="getCategoryMeta(product.category_name).bar"></div>
                                <span x-show="getOrderItemQty(product.id) > 0"
                                      class="absolute top-2 right-2 bg-orange-500 text-slate-950 text-[11px] font-extrabold px-2 py-0.5 rounded-full shadow font-mono"
                                      x-text="getOrderItemQty(product.id) + 'x'"></span>
                                <div>
                                    <span :class="getCategoryMeta(product.category_name).badge" class="inline-flex items-center space-x-1 text-[10px] font-bold px-2 py-0.5 rounded-full border">
                                        <i class="fa-solid text-[9px]" :class="getCategoryMeta(product.category_name).icon"></i>
                                        <span x-text="product.category_name || 'Menú'"></span>
                                    </span>
                                    <h3 class="text-sm font-bold text-white mt-2 line-clamp-2 leading-snug group-hover:text-orange-200" x-text="product.name"></h3>
                                </div>
                                <div class="mt-3 flex items-center justify-between">
                                    <span class="text-sm font-extrabold text-emerald-400 font-mono" x-text="'RD$' + parseFloat(product.sale_price).toFixed(0)"></span>
                                    <span class="w-8 h-8 rounded-xl bg-orange-600/20 group-hover:bg-orange-600 text-orange-400 group-hover:text-white flex items-center justify-center text-xs transition-colors"><i class="fa-solid fa-plus"></i></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </section>

            <!-- Barra Inferior Rápida en Móvil cuando hay ítems en la comanda -->
            <div x-show="mobileOrdersView === 'menu' && orderForm.items.length > 0"
                 class="lg:hidden fixed bottom-0 inset-x-0 bg-slate-900/95 backdrop-blur-md border-t border-orange-500/40 p-3 z-30 flex items-center justify-between gap-3 shadow-2xl">
                <div>
                    <p class="text-[11px] text-orange-300 font-bold" x-text="(orderForm.table_or_customer || 'Sin mesa') + ' · ' + orderForm.items.reduce((s, i) => s + i.quantity, 0) + ' plato(s)'"></p>
                    <p class="text-base font-extrabold text-emerald-400 font-mono" x-text="'RD$' + orderFormSubtotal.toFixed(2)"></p>
                </div>
                <button type="button" @click="mobileOrdersView = 'compose'; desktopOrdersTab = 'compose'"
                        class="bg-orange-600 hover:bg-orange-500 text-white font-bold px-5 py-3 rounded-xl text-xs shadow-lg flex items-center space-x-2">
                    <span>Ver Comanda</span><i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>

            <!-- Derecha: Comanda Actual + Cuentas Abiertas -->
            <section :class="mobileOrdersView !== 'menu' ? 'flex' : 'hidden lg:flex'" class="lg:col-span-5 xl:col-span-4 bg-slate-900 border-l border-slate-800 flex-col h-full min-h-0 overflow-hidden">
                <!-- Tabs Derecha en Desktop -->
                <div class="hidden lg:grid grid-cols-2 gap-1.5 p-2.5 bg-slate-950/70 border-b border-slate-800 shrink-0">
                    <button type="button" @click="desktopOrdersTab = 'compose'"
                            :class="desktopOrdersTab === 'compose' ? 'bg-orange-600 text-white shadow' : 'text-slate-400 hover:text-white'"
                            class="py-2 rounded-xl text-xs font-bold transition-all">
                        <i class="fa-solid fa-receipt mr-1"></i>
                        <span x-text="editingOrderId ? 'Agregando a #' + editingOrderId : 'Comanda (' + orderForm.items.reduce((s, i) => s + i.quantity, 0) + ')'"></span>
                    </button>
                    <button type="button" @click="desktopOrdersTab = 'active'; loadOrders()"
                            :class="desktopOrdersTab === 'active' ? 'bg-orange-600 text-white shadow' : 'text-slate-400 hover:text-white'"
                            class="py-2 rounded-xl text-xs font-bold transition-all">
                        <i class="fa-solid fa-bell-concierge mr-1"></i>
                        <span>Abiertas (<span x-text="ordersList.length"></span>)</span>
                    </button>
                </div>

                <!-- Panel Componer / Agregar a Orden -->
                <div x-show="desktopOrdersTab === 'compose'"
                     class="flex-1 min-h-0 flex flex-col overflow-hidden">
                    <div class="p-3.5 border-b border-slate-800 space-y-2.5 shrink-0">
                        <div class="flex justify-between items-center">
                            <h2 class="font-bold text-sm text-white flex items-center space-x-2">
                                <i class="fa-solid fa-fire-flame-curved text-orange-400"></i>
                                <span x-text="editingOrderId ? 'Agregar platos a #' + editingOrderId : 'Nueva Comanda'"></span>
                            </h2>
                            <div class="flex items-center space-x-2">
                                <button x-show="editingOrderId" type="button" @click="editingOrderId = null; orderForm = { order_type: 'mesa', table_or_customer: '', notes: '', items: [] }" class="text-xs text-amber-400 hover:text-amber-300 font-semibold">Cancelar edición</button>
                                <button type="button" @click="orderForm.items = []; orderForm.notes = ''" class="text-xs text-rose-400 hover:text-rose-300 font-semibold">Vaciar</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2" x-show="!editingOrderId">
                            <input type="text" x-model="orderForm.table_or_customer" placeholder="Mesa o Cliente *"
                                   class="bg-slate-800 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-orange-500 font-semibold">
                            <select x-model="orderForm.order_type" class="bg-slate-800 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-orange-500">
                                <option value="mesa">🍽️ Mesa</option>
                                <option value="llevar">🛍️ Para Llevar</option>
                                <option value="delivery">🛵 Delivery</option>
                            </select>
                        </div>
                        <div x-show="editingOrderId" class="bg-amber-500/15 border border-amber-500/30 rounded-xl px-3 py-2 text-xs text-amber-300 font-semibold flex justify-between">
                            <span>Agregando a: <strong x-text="orderForm.table_or_customer"></strong></span>
                            <span x-text="'Orden #' + editingOrderId"></span>
                        </div>
                        <input type="text" x-model="orderForm.notes" placeholder="Notas para cocina (sin cebolla, bien cocida...)"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-orange-500">
                    </div>

                    <!-- Lista de ítems en composición -->
                    <div class="flex-1 min-h-0 overflow-y-auto p-3.5 space-y-2.5 divide-y divide-slate-800">
                        <template x-for="(item, idx) in orderForm.items" :key="idx">
                            <div class="pt-2.5 first:pt-0 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-white truncate flex-1" x-text="item.name"></span>
                                    <div class="flex items-center space-x-1">
                                        <button type="button" @click="updateOrderItemQty(idx, -1)" class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-sm font-bold text-white">-</button>
                                        <span class="w-7 text-center text-xs font-extrabold text-orange-400 font-mono" x-text="item.quantity"></span>
                                        <button type="button" @click="updateOrderItemQty(idx, 1)" class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-sm font-bold text-white">+</button>
                                    </div>
                                    <span class="text-xs font-extrabold text-emerald-400 w-16 text-right font-mono" x-text="'RD$' + (item.sale_price * item.quantity).toFixed(0)"></span>
                                </div>
                                <input type="text" x-model="item.item_notes" placeholder="Nota del plato (término, guarnición, sin cebolla...)"
                                       class="w-full bg-slate-800/70 border border-slate-700/80 rounded-lg px-2.5 py-1.5 text-[11px] text-slate-300 focus:outline-none focus:border-orange-500">
                                <!-- Chips de Modificadores Rápidos (1 Toque) -->
                                <div class="flex flex-wrap gap-1 pt-0.5">
                                    <template x-for="mod in getQuickModifiers(item.name)" :key="mod">
                                        <button type="button" @click="toggleItemModifier(item, mod)"
                                                :class="(item.item_notes || '').includes(mod) ? 'bg-orange-500 text-slate-950 border-orange-400 font-extrabold' : 'bg-slate-900 text-slate-400 border-slate-700/80 hover:text-slate-200'"
                                                class="px-2 py-0.5 rounded-full border text-[10px] transition-all"
                                                x-text="mod"></button>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <div x-show="orderForm.items.length === 0" class="h-full flex flex-col items-center justify-center text-slate-500 py-8 text-xs">
                            <i class="fa-solid fa-utensils text-3xl mb-2 text-slate-700"></i>
                            <p>Selecciona una mesa y toca los platos del menú</p>
                        </div>
                    </div>

                    <!-- Footer Enviar -->
                    <div class="p-3.5 border-t border-slate-800 bg-slate-950/60 space-y-2.5 shrink-0">
                        <div class="flex justify-between items-center text-sm font-bold">
                            <span class="text-slate-400">Total Estimado:</span>
                            <span class="text-emerald-400 font-mono text-lg" x-text="'RD$' + orderFormSubtotal.toFixed(2)"></span>
                        </div>
                        <button type="button" @click="submitKitchenOrder()" :disabled="orderForm.items.length === 0"
                                class="w-full bg-orange-600 hover:bg-orange-500 disabled:bg-slate-800 disabled:text-slate-600 text-white font-bold py-3.5 rounded-xl shadow-lg shadow-orange-600/20 transition-all text-sm">
                            <i class="fa-solid fa-paper-plane mr-2"></i>
                            <span x-text="editingOrderId ? 'Agregar Platos a la Orden #' + editingOrderId : 'Enviar Orden a Cocina'"></span>
                        </button>
                    </div>
                </div>

                <!-- Panel Cuentas Abiertas -->
                <div x-show="desktopOrdersTab === 'active'"
                     class="flex-1 min-h-0 overflow-y-auto p-3.5 space-y-3">
                    <div class="flex justify-between items-center">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Órdenes en Curso</h3>
                        <button type="button" @click="loadOrders()" class="text-xs text-orange-400 hover:text-orange-300 font-semibold"><i class="fa-solid fa-rotate mr-1"></i>Actualizar</button>
                    </div>
                    <template x-for="ord in ordersList" :key="ord.id">
                        <div class="bg-slate-800/90 border rounded-2xl overflow-hidden shadow-lg"
                             :class="ord.status === 'ready' ? 'border-emerald-500/60' : (ord.status === 'preparing' ? 'border-sky-500/50' : 'border-amber-500/40')">
                            <div class="px-3.5 py-2.5 flex justify-between items-center"
                                 :class="ord.status === 'ready' ? 'bg-emerald-500/15' : (ord.status === 'preparing' ? 'bg-sky-500/15' : 'bg-amber-500/15')">
                                <div>
                                    <div class="flex items-center space-x-2 flex-wrap">
                                        <span class="font-mono text-xs font-extrabold text-white bg-slate-900/70 px-2 py-0.5 rounded-lg" x-text="'#' + ord.id"></span>
                                        <span class="text-sm font-extrabold text-white" x-text="ord.table_or_customer"></span>
                                        <span x-show="ord.guest_name" class="text-xs font-bold text-orange-300 bg-orange-500/15 border border-orange-500/30 px-2 py-0.5 rounded-lg" x-text="'👤 ' + ord.guest_name"></span>
                                        <span x-show="ord.source === 'qr'" class="bg-orange-500 text-slate-950 text-[10px] font-extrabold px-2 py-0.5 rounded-full">📱 QR</span>
                                        <span x-show="ord.bill_requested == 1" class="bg-rose-600 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full animate-pulse">🧾 Pide Cuenta</span>
                                    </div>
                                    <p class="text-[10px] text-slate-300 uppercase mt-0.5" x-text="ord.order_type + ' · ' + (ord.created_at || '').slice(11, 16) + ' (' + getOrderElapsedMinutes(ord.created_at) + ' min)'"></p>
                                </div>
                                <span :class="{
                                        'bg-amber-500 text-slate-950': ord.status === 'pending',
                                        'bg-sky-500 text-slate-950': ord.status === 'preparing',
                                        'bg-emerald-500 text-slate-950': ord.status === 'ready'
                                      }"
                                      class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase"
                                      x-text="ord.status === 'pending' ? 'En Espera' : (ord.status === 'preparing' ? 'Preparando' : 'Lista')">
                                </span>
                            </div>
                            <div class="p-3.5 space-y-2.5">
                                <ul class="text-xs text-slate-200 space-y-1.5">
                                    <template x-for="it in ord.items" :key="it.id">
                                        <li class="flex justify-between">
                                            <span>
                                                <span class="font-extrabold text-orange-400 font-mono mr-1" x-text="parseFloat(it.quantity) + 'x'"></span>
                                                <span x-text="it.product_name"></span>
                                                <span x-show="it.item_notes" class="text-[11px] text-amber-300 italic" x-text="' (' + it.item_notes + ')'"></span>
                                            </span>
                                            <span class="font-mono text-slate-400" x-text="'RD$' + (it.quantity * it.unit_price).toFixed(0)"></span>
                                        </li>
                                    </template>
                                </ul>
                                <p x-show="ord.notes" class="text-[11px] text-amber-200 bg-amber-500/10 border border-amber-500/30 px-2.5 py-1.5 rounded-lg" x-text="'Nota: ' + ord.notes"></p>
                                <div class="flex flex-wrap justify-between items-center gap-2 pt-2 border-t border-slate-700/70">
                                    <span class="text-sm font-extrabold text-emerald-400 font-mono"
                                          x-text="'RD$' + (ord.items || []).reduce((s, it) => s + (it.quantity * it.unit_price), 0).toFixed(2)"></span>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" @click="startAddingToOrder(ord)" class="text-xs bg-orange-600/20 hover:bg-orange-600 text-orange-300 hover:text-white px-3 py-1.5 rounded-xl font-bold transition-colors">
                                            <i class="fa-solid fa-plus mr-1"></i>Agregar
                                        </button>
                                        <button type="button" @click="printOrderSlip(ord)" class="text-xs bg-slate-700 hover:bg-slate-600 text-slate-200 px-3 py-1.5 rounded-xl transition-colors" title="Imprimir Pre-cuenta / Comanda">
                                            <i class="fa-solid fa-print"></i>
                                        </button>
                                        <button x-show="ord.status === 'pending'" type="button" @click="cancelOrder(ord.id)" class="text-xs bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 px-3 py-1.5 rounded-xl font-bold transition-colors" title="Cancelar orden En Espera">
                                            <i class="fa-solid fa-xmark mr-1"></i>Cancelar
                                        </button>
                                        <span x-show="ord.status === 'preparing'" class="text-[11px] text-sky-300/80 bg-sky-500/10 border border-sky-500/20 px-2.5 py-1.5 rounded-xl font-semibold flex items-center" title="Una orden en preparación ya no puede ser cancelada">
                                            <i class="fa-solid fa-lock mr-1 text-[10px]"></i>No cancelable
                                        </span>
                                        <button x-show="isTabAllowed('pos')" type="button" @click="sendOrderToPos(ord)" class="text-xs bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-3.5 py-1.5 rounded-xl transition-colors shadow">
                                            <i class="fa-solid fa-cash-register mr-1"></i>Cobrar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                    <div x-show="ordersList.length === 0" class="text-center text-xs text-slate-500 py-8">No hay cuentas abiertas en este momento.</div>
                </div>
            </section>
        </div>
    </main>

    <!-- ==================== MÓDULO EXTRA 2: COCINA (KDS - PANTALLA TÁCTIL) ==================== -->
    <main x-show="currentUser && activeTab === 'kitchen'" class="flex-1 min-h-0 flex flex-col p-3 sm:p-5 overflow-y-auto bg-slate-950/70 space-y-4">
        <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-3 bg-slate-900 border border-slate-800 p-3.5 sm:p-4 rounded-2xl shadow-lg">
            <div class="flex items-center space-x-3">
                <span class="w-10 h-10 rounded-xl bg-orange-600/20 border border-orange-500/40 text-orange-400 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-fire-burner"></i>
                </span>
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-white">Cocina KDS</h2>
                    <p class="text-[11px] text-slate-400">Refresco automático cada 8s · Toca para avanzar cada comanda</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <!-- Filtro por Tipo -->
                <div class="flex bg-slate-800 border border-slate-700 rounded-xl p-1 text-xs">
                    <button @click="kitchenTypeFilter = 'all'" :class="kitchenTypeFilter === 'all' ? 'bg-orange-600 text-white shadow' : 'text-slate-400'" class="px-3 py-1.5 rounded-lg font-bold">Todas</button>
                    <button @click="kitchenTypeFilter = 'mesa'" :class="kitchenTypeFilter === 'mesa' ? 'bg-orange-600 text-white shadow' : 'text-slate-400'" class="px-3 py-1.5 rounded-lg font-bold">Mesas</button>
                    <button @click="kitchenTypeFilter = 'llevar'" :class="kitchenTypeFilter === 'llevar' ? 'bg-orange-600 text-white shadow' : 'text-slate-400'" class="px-3 py-1.5 rounded-lg font-bold">Llevar</button>
                    <button @click="kitchenTypeFilter = 'delivery'" :class="kitchenTypeFilter === 'delivery' ? 'bg-orange-600 text-white shadow' : 'text-slate-400'" class="px-3 py-1.5 rounded-lg font-bold">Delivery</button>
                </div>
                <button type="button" @click="kitchenSoundEnabled = !kitchenSoundEnabled"
                        :class="kitchenSoundEnabled ? 'bg-emerald-600/20 text-emerald-300 border-emerald-500/40' : 'bg-slate-800 text-slate-400 border-slate-700'"
                        class="border text-xs font-bold px-3.5 py-2 rounded-xl flex items-center space-x-1.5">
                    <i :class="kitchenSoundEnabled ? 'fa-solid fa-volume-high' : 'fa-solid fa-volume-xmark'"></i>
                    <span x-text="kitchenSoundEnabled ? 'Sonido ON' : 'Silencio'"></span>
                </button>
                <button type="button" @click="loadOrders()" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl flex items-center space-x-1.5">
                    <i class="fa-solid fa-rotate"></i><span>Actualizar</span>
                </button>
            </div>
        </div>

        <!-- Tabs en Móvil/Tablet para Cocina -->
        <div class="lg:hidden grid grid-cols-3 gap-2 bg-slate-900 p-1.5 rounded-2xl border border-slate-800 text-xs">
            <button @click="mobileKitchenTab = 'pending'" :class="mobileKitchenTab === 'pending' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-400'" class="py-2.5 rounded-xl font-extrabold">
                En Espera (<span x-text="filteredKitchenOrders('pending').length"></span>)
            </button>
            <button @click="mobileKitchenTab = 'preparing'" :class="mobileKitchenTab === 'preparing' ? 'bg-sky-500 text-slate-950 shadow' : 'text-slate-400'" class="py-2.5 rounded-xl font-extrabold">
                Preparando (<span x-text="filteredKitchenOrders('preparing').length"></span>)
            </button>
            <button @click="mobileKitchenTab = 'ready'" :class="mobileKitchenTab === 'ready' ? 'bg-emerald-500 text-slate-950 shadow' : 'text-slate-400'" class="py-2.5 rounded-xl font-extrabold">
                Listas (<span x-text="filteredKitchenOrders('ready').length"></span>)
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 flex-1 min-h-0">
            <!-- Columna 1: En Espera -->
            <div :class="mobileKitchenTab === 'pending' ? 'flex' : 'hidden lg:flex'" class="bg-slate-900/80 border border-amber-500/30 rounded-2xl p-3.5 flex-col space-y-3">
                <div class="flex justify-between items-center border-b border-slate-800 pb-2.5">
                    <h3 class="font-extrabold text-xs text-amber-400 uppercase tracking-wider flex items-center space-x-1.5"><i class="fa-solid fa-clock"></i><span>En Espera</span></h3>
                    <span class="bg-amber-500 text-slate-950 text-xs font-extrabold px-2.5 py-0.5 rounded-full" x-text="filteredKitchenOrders('pending').length"></span>
                </div>
                <template x-for="ord in filteredKitchenOrders('pending')" :key="'k-pend-' + ord.id">
                    <div class="bg-slate-900 border-2 rounded-2xl overflow-hidden shadow-xl"
                         :class="getOrderElapsedMinutes(ord.created_at) >= 15 ? 'border-rose-500' : 'border-amber-500/60'">
                        <div class="px-4 py-2.5 flex justify-between items-center"
                             :class="getOrderElapsedMinutes(ord.created_at) >= 15 ? 'bg-rose-600/25' : 'bg-amber-500/15'">
                            <div>
                                <div class="flex items-center space-x-1.5">
                                    <span class="text-[11px] font-extrabold text-amber-300 font-mono uppercase" x-text="'#' + ord.id + ' · ' + ord.order_type"></span>
                                    <span x-show="ord.source === 'qr'" class="bg-orange-500 text-slate-950 text-[10px] font-extrabold px-2 py-0.5 rounded-full">📱 QR CLIENTE</span>
                                </div>
                                <h4 class="text-lg font-extrabold text-white leading-tight" x-text="ord.table_or_customer"></h4>
                                <p x-show="ord.guest_name" class="text-xs font-bold text-orange-300 mt-0.5" x-text="'👤 Cliente: ' + ord.guest_name"></p>
                            </div>
                            <span :class="getOrderElapsedMinutes(ord.created_at) >= 15 ? 'bg-rose-600 text-white animate-pulse' : 'bg-slate-950/70 text-amber-300'"
                                  class="px-2.5 py-1 rounded-xl text-xs font-extrabold font-mono whitespace-nowrap"
                                  x-text="getOrderElapsedMinutes(ord.created_at) + ' min'"></span>
                        </div>
                        <div class="p-4 space-y-3">
                            <ul class="space-y-2">
                                <template x-for="it in ord.items" :key="it.id">
                                    <li class="text-slate-100 flex items-start gap-2.5">
                                        <span class="bg-amber-500 text-slate-950 font-extrabold font-mono px-2 py-0.5 rounded-lg text-sm shrink-0" x-text="parseFloat(it.quantity) + 'x'"></span>
                                        <div class="flex-1">
                                            <span class="font-bold text-base leading-snug block" x-text="it.product_name"></span>
                                            <span x-show="it.item_notes" class="text-xs text-amber-300 font-semibold block mt-0.5" x-text="'↳ ' + it.item_notes"></span>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="ord.notes" class="text-xs text-amber-100 bg-amber-500/20 border border-amber-500/40 p-2.5 rounded-xl font-bold" x-text="'📝 ' + ord.notes"></p>
                            <div class="flex gap-2">
                                <button type="button" @click="updateOrderStatus(ord.id, 'preparing')"
                                        class="flex-1 bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold py-3.5 rounded-xl text-sm transition-all shadow-lg active:scale-95">
                                    <i class="fa-solid fa-fire mr-1.5"></i>Pasar a Preparando
                                </button>
                                <button type="button" @click="cancelOrder(ord.id)"
                                        title="Cancelar orden en espera (solo personal/encargado)"
                                        class="bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 font-bold px-3.5 py-3.5 rounded-xl text-xs transition-all">
                                    <i class="fa-solid fa-ban"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
                <div x-show="filteredKitchenOrders('pending').length === 0" class="text-center text-xs text-slate-500 py-10">Sin órdenes en espera</div>
            </div>

            <!-- Columna 2: Preparando -->
            <div :class="mobileKitchenTab === 'preparing' ? 'flex' : 'hidden lg:flex'" class="bg-slate-900/80 border border-sky-500/30 rounded-2xl p-3.5 flex-col space-y-3">
                <div class="flex justify-between items-center border-b border-slate-800 pb-2.5">
                    <h3 class="font-extrabold text-xs text-sky-400 uppercase tracking-wider flex items-center space-x-1.5"><i class="fa-solid fa-fire-flame-curved"></i><span>Preparando</span></h3>
                    <span class="bg-sky-500 text-slate-950 text-xs font-extrabold px-2.5 py-0.5 rounded-full" x-text="filteredKitchenOrders('preparing').length"></span>
                </div>
                <template x-for="ord in filteredKitchenOrders('preparing')" :key="'k-prep-' + ord.id">
                    <div class="bg-slate-900 border-2 rounded-2xl overflow-hidden shadow-xl"
                         :class="getOrderElapsedMinutes(ord.created_at) >= 20 ? 'border-rose-500' : 'border-sky-500/60'">
                        <div class="px-4 py-2.5 flex justify-between items-center bg-sky-500/15">
                            <div>
                                <div class="flex items-center space-x-1.5">
                                    <span class="text-[11px] font-extrabold text-sky-300 font-mono uppercase" x-text="'#' + ord.id + ' · ' + ord.order_type"></span>
                                    <span x-show="ord.source === 'qr'" class="bg-orange-500 text-slate-950 text-[10px] font-extrabold px-2 py-0.5 rounded-full">📱 QR CLIENTE</span>
                                </div>
                                <h4 class="text-lg font-extrabold text-white leading-tight" x-text="ord.table_or_customer"></h4>
                                <p x-show="ord.guest_name" class="text-xs font-bold text-orange-300 mt-0.5" x-text="'👤 Cliente: ' + ord.guest_name"></p>
                            </div>
                            <span :class="getOrderElapsedMinutes(ord.created_at) >= 20 ? 'bg-rose-600 text-white animate-pulse' : 'bg-slate-950/70 text-sky-300'"
                                  class="px-2.5 py-1 rounded-xl text-xs font-extrabold font-mono whitespace-nowrap"
                                  x-text="getOrderElapsedMinutes(ord.created_at) + ' min'"></span>
                        </div>
                        <div class="p-4 space-y-3">
                            <ul class="space-y-2">
                                <template x-for="it in ord.items" :key="it.id">
                                    <li class="text-slate-100 flex items-start gap-2.5">
                                        <span class="bg-sky-500 text-slate-950 font-extrabold font-mono px-2 py-0.5 rounded-lg text-sm shrink-0" x-text="parseFloat(it.quantity) + 'x'"></span>
                                        <div class="flex-1">
                                            <span class="font-bold text-base leading-snug block" x-text="it.product_name"></span>
                                            <span x-show="it.item_notes" class="text-xs text-amber-300 font-semibold block mt-0.5" x-text="'↳ ' + it.item_notes"></span>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="ord.notes" class="text-xs text-amber-100 bg-amber-500/20 border border-amber-500/40 p-2.5 rounded-xl font-bold" x-text="'📝 ' + ord.notes"></p>
                            <p class="text-[11px] text-sky-300/80 flex items-center gap-1.5"><i class="fa-solid fa-lock text-[10px]"></i><span>En preparación (no puede ser cancelada)</span></p>
                            <button type="button" @click="updateOrderStatus(ord.id, 'ready')"
                                    class="w-full bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold py-3.5 rounded-xl text-sm transition-all shadow-lg active:scale-95">
                                <i class="fa-solid fa-check-double mr-1.5"></i>Marcar como Lista
                            </button>
                        </div>
                    </div>
                </template>
                <div x-show="filteredKitchenOrders('preparing').length === 0" class="text-center text-xs text-slate-500 py-10">Nada en preparación</div>
            </div>

            <!-- Columna 3: Listas -->
            <div :class="mobileKitchenTab === 'ready' ? 'flex' : 'hidden lg:flex'" class="bg-slate-900/80 border border-emerald-500/30 rounded-2xl p-3.5 flex-col space-y-3">
                <div class="flex justify-between items-center border-b border-slate-800 pb-2.5">
                    <h3 class="font-extrabold text-xs text-emerald-400 uppercase tracking-wider flex items-center space-x-1.5"><i class="fa-solid fa-bell"></i><span>Listas para Entregar</span></h3>
                    <span class="bg-emerald-500 text-slate-950 text-xs font-extrabold px-2.5 py-0.5 rounded-full" x-text="filteredKitchenOrders('ready').length"></span>
                </div>
                <template x-for="ord in filteredKitchenOrders('ready')" :key="'k-ready-' + ord.id">
                    <div class="bg-slate-900 border-2 border-emerald-500/60 rounded-2xl overflow-hidden shadow-xl">
                        <div class="px-4 py-2.5 flex justify-between items-center bg-emerald-500/15">
                            <div>
                                <div class="flex items-center space-x-1.5">
                                    <span class="text-[11px] font-extrabold text-emerald-300 font-mono uppercase" x-text="'#' + ord.id + ' · ' + ord.order_type"></span>
                                    <span x-show="ord.source === 'qr'" class="bg-orange-500 text-slate-950 text-[10px] font-extrabold px-2 py-0.5 rounded-full">📱 QR CLIENTE</span>
                                </div>
                                <h4 class="text-lg font-extrabold text-white leading-tight" x-text="ord.table_or_customer"></h4>
                                <p x-show="ord.guest_name" class="text-xs font-bold text-orange-300 mt-0.5" x-text="'👤 Cliente: ' + ord.guest_name"></p>
                            </div>
                            <span class="bg-emerald-500 text-slate-950 px-2.5 py-1 rounded-xl text-xs font-extrabold">LISTA</span>
                        </div>
                        <div class="p-4 space-y-3">
                            <ul class="space-y-1.5 text-sm text-slate-200">
                                <template x-for="it in ord.items" :key="it.id">
                                    <li><span class="font-extrabold text-emerald-400 font-mono mr-1.5" x-text="parseFloat(it.quantity) + 'x'"></span><span class="font-semibold" x-text="it.product_name"></span></li>
                                </template>
                            </ul>
                            <button x-show="isTabAllowed('pos')" type="button" @click="sendOrderToPos(ord)"
                                    class="w-full bg-orange-600 hover:bg-orange-500 text-white font-bold py-3 rounded-xl text-xs transition-all shadow active:scale-95">
                                <i class="fa-solid fa-cash-register mr-1.5"></i>Pasar a Cobrar en POS
                            </button>
                        </div>
                    </div>
                </template>
                <div x-show="filteredKitchenOrders('ready').length === 0" class="text-center text-xs text-slate-500 py-10">Sin órdenes listas pendientes</div>
            </div>
        </div>
    </main>

    <!-- ==================== MÓDULO 2: INVENTARIO ==================== -->
    <main x-show="currentUser && activeTab === 'inventory'" class="flex-1 flex flex-col p-4 sm:p-6 overflow-y-auto">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-4">
            <div>
                <h2 class="text-xl font-extrabold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-boxes-stacked pos-theme-text"></i>
                    <span>Catálogo de Platos, Inventario y Kardex</span>
                </h2>
                <p class="text-xs text-slate-400">Control de carta gastronómica, bebidas, insumos, costos y alertas de stock.</p>
            </div>
            <button @click="openProductModal()" class="pos-active-pill text-sm font-extrabold px-4 py-2.5 rounded-xl shadow-lg transition-all flex items-center space-x-2 self-start sm:self-auto">
                <i class="fa-solid fa-plus"></i><span>Nuevo Producto / Plato</span>
            </button>
        </div>

        <!-- Resumen Rápido de Inventario -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <div class="pos-card-surface border border-slate-800 rounded-2xl px-4 py-3">
                <span class="text-[10px] font-bold uppercase text-slate-400">Total Catálogo</span>
                <p class="text-lg font-extrabold text-white font-mono mt-0.5" x-text="(inventoryProducts || []).length + ' ítems'"></p>
            </div>
            <div class="pos-card-surface border border-slate-800 rounded-2xl px-4 py-3">
                <span class="text-[10px] font-bold uppercase text-amber-300/90">Platos de Cocina</span>
                <p class="text-lg font-extrabold text-amber-300 font-mono mt-0.5" x-text="(inventoryProducts || []).filter(p => p.product_type === 'prepared').length"></p>
            </div>
            <div class="pos-card-surface border border-slate-800 rounded-2xl px-4 py-3">
                <span class="text-[10px] font-bold uppercase text-rose-300/90">Stock Bajo / Agotados</span>
                <p class="text-lg font-extrabold text-rose-400 font-mono mt-0.5" x-text="(inventoryProducts || []).filter(p => p.product_type === 'standard' && parseInt(p.stock || 0) <= parseInt(p.min_stock || 5)).length"></p>
            </div>
            <div class="pos-card-surface border border-slate-800 rounded-2xl px-4 py-3">
                <span class="text-[10px] font-bold uppercase text-emerald-300/90">Valor Stock (Costo)</span>
                <p class="text-lg font-extrabold text-emerald-400 font-mono mt-0.5"
                   x-text="'RD$' + (inventoryProducts || []).filter(p => p.product_type === 'standard').reduce((s, p) => s + (parseFloat(p.cost_price || 0) * Math.max(0, parseInt(p.stock || 0))), 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></p>
            </div>
        </div>

        <!-- Filtros de Inventario -->
        <div class="mb-4 flex flex-col sm:flex-row gap-3 pos-panel p-3 rounded-2xl">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs pos-theme-text"></i>
                </span>
                <input type="text" x-model="inventorySearchQuery" placeholder="Filtrar por nombre, código de barras o tipo..."
                       class="w-full pl-10 pr-4 py-2 bg-slate-950/80 border border-slate-800 rounded-xl text-xs focus:outline-none focus:border-orange-500 text-white placeholder-slate-400">
            </div>
            <select x-model="inventoryCategoryFilter" class="bg-slate-950/80 border border-slate-800 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-orange-500 text-slate-200 font-semibold">
                <option value="all">Todas las Categorías</option>
                <template x-for="cat in categories" :key="cat">
                    <option :value="cat" x-text="cat"></option>
                </template>
            </select>
        </div>

        <div class="pos-panel rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-950/70 border-b border-slate-800 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                            <th class="p-4">Código</th>
                            <th class="p-4">Producto / Plato</th>
                            <th class="p-4">Tipo</th>
                            <th class="p-4">Categoría</th>
                            <th class="p-4">Costo</th>
                            <th class="p-4">Precio Venta</th>
                            <th class="p-4">ITBIS</th>
                            <th class="p-4">Disponibilidad</th>
                            <th class="p-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 text-sm">
                        <template x-for="p in filteredInventoryProducts" :key="p.id">
                            <tr class="hover:bg-slate-800/40 transition-colors">
                                <td class="p-4 font-mono text-xs text-slate-400" x-text="p.barcode"></td>
                                <td class="p-4 font-bold text-white">
                                    <div x-text="p.name"></div>
                                    <div x-show="p.recipes && p.recipes.length > 0" class="flex flex-wrap gap-1 mt-1">
                                        <template x-for="r in (p.recipes || [])" :key="r.ingredient_id">
                                            <span class="bg-sky-500/15 text-sky-300 border border-sky-500/30 px-1.5 py-0.5 rounded text-[10px]"
                                                  x-text="'Descuenta: ' + parseFloat(r.quantity) + 'x ' + r.ingredient_name"></span>
                                        </template>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <span :class="parseInt(p.is_ingredient || 0) === 1 ? 'bg-purple-500/15 text-purple-300 border-purple-500/30' : (p.product_type === 'prepared' ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-sky-500/15 text-sky-300 border-sky-500/30')"
                                          class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
                                          x-text="parseInt(p.is_ingredient || 0) === 1 ? 'Insumo' : (p.product_type === 'prepared' ? '🔥 Cocina' : '📦 Inventario')"></span>
                                </td>
                                <td class="p-4">
                                    <span :class="getCategoryMeta(p.category_name).badge"
                                          class="inline-flex items-center space-x-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border">
                                        <i class="fa-solid text-[10px]" :class="getCategoryMeta(p.category_name).icon"></i>
                                        <span x-text="p.category_name || 'General'"></span>
                                    </span>
                                </td>
                                <td class="p-4 text-slate-400 font-mono text-xs" x-text="'RD$' + parseFloat(p.cost_price).toFixed(2)"></td>
                                <td class="p-4 font-extrabold text-emerald-400 font-mono" x-text="'RD$' + parseFloat(p.sale_price).toFixed(2)"></td>
                                <td class="p-4">
                                    <span :class="parseFloat(p.tax_rate ?? 18) === 0 ? 'bg-slate-800 text-slate-300 border-slate-700' : 'bg-sky-500/15 text-sky-300 border-sky-500/30'"
                                          class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold border"
                                          x-text="parseFloat(p.tax_rate ?? 18) === 0 ? 'Exento' : parseFloat(p.tax_rate ?? 18) + '%'"></span>
                                </td>
                                <td class="p-4">
                                    <span x-show="p.product_type === 'prepared'" class="bg-amber-500/10 text-amber-300 border-amber-500/25 px-2.5 py-1 rounded-full text-xs font-bold border">Carta Libre</span>
                                    <span x-show="p.product_type !== 'prepared'" :class="parseInt(p.stock) > parseInt(p.min_stock) ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-rose-500/15 text-rose-400 border-rose-500/30'" class="px-2.5 py-1 rounded-full text-xs font-mono font-bold border" x-text="p.stock + ' ' + (p.sale_unit || '')"></span>
                                </td>
                                <td class="p-4 text-center space-x-1.5 whitespace-nowrap">
                                    <button x-show="p.product_type !== 'prepared'" @click="openStockMovementModal(p)"
                                            class="bg-emerald-600/20 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/30 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all"
                                            title="Dar entrada o ajustar stock (Kardex)">
                                        <i class="fa-solid fa-boxes-packing mr-1"></i>+ Stock
                                    </button>
                                    <button @click="editProduct(p)" class="bg-slate-800 hover:bg-orange-600 text-slate-300 hover:text-white border border-slate-700 p-2 rounded-xl transition-all" title="Editar">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- ==================== MÓDULO 3: CLIENTES (RNC) ==================== -->
    <main x-show="currentUser && activeTab === 'customers'" class="flex-1 flex flex-col p-4 sm:p-6 overflow-y-auto">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-5">
            <div>
                <h2 class="text-xl font-extrabold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-users pos-theme-text"></i>
                    <span>Directorio de Clientes & Cuentas por Cobrar (RNC / Cédula)</span>
                </h2>
                <p class="text-xs text-slate-400">Receptores fiscales para Crédito Fiscal (e-CF 31), Consumo y control de límites de crédito.</p>
            </div>
            <button @click="openQuickCustomerModal()" class="pos-active-pill text-sm font-extrabold px-4 py-2.5 rounded-xl shadow-lg transition-all flex items-center space-x-2 self-start sm:self-auto">
                <i class="fa-solid fa-user-plus"></i><span>Nuevo Cliente</span>
            </button>
        </div>

        <!-- Filtros de Clientes -->
        <div class="mb-4 flex flex-col sm:flex-row gap-3 pos-panel p-3 rounded-2xl">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs pos-theme-text"></i>
                </span>
                <input type="text" x-model="customerSearchQuery" placeholder="Filtrar por Razón Social, RNC o Cédula, teléfono..."
                       class="w-full pl-10 pr-4 py-2 bg-slate-950/80 border border-slate-800 rounded-xl text-xs focus:outline-none focus:border-orange-500 text-white placeholder-slate-400">
            </div>
            <select x-model="customerTypeFilter" class="bg-slate-950/80 border border-slate-800 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-orange-500 text-slate-200 font-semibold">
                <option value="all">Todos los Tipos</option>
                <option value="rnc">RNC (Crédito Fiscal)</option>
                <option value="cedula">Cédula (Consumo)</option>
                <option value="extranjero">Extranjero</option>
            </select>
        </div>

        <div class="pos-panel rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-950/70 border-b border-slate-800 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                            <th class="p-4">Razón Social / Cliente</th>
                            <th class="p-4">RNC / Cédula</th>
                            <th class="p-4">Tipo</th>
                            <th class="p-4">Límite Crédito</th>
                            <th class="p-4">Balance Pendiente</th>
                            <th class="p-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 text-sm">
                        <template x-for="c in filteredCustomers" :key="c.id">
                            <tr class="hover:bg-slate-800/40 transition-colors">
                                <td class="p-4 font-bold text-white" x-text="c.business_name"></td>
                                <td class="p-4 font-mono text-xs text-slate-300" x-text="c.rnc_cedula"></td>
                                <td class="p-4">
                                    <span :class="c.type === 'rnc' ? 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30' : 'bg-sky-500/15 text-sky-300 border-sky-500/30'"
                                          class="uppercase text-[10px] font-extrabold px-2.5 py-0.5 rounded-full border" x-text="c.type"></span>
                                </td>
                                <td class="p-4 text-slate-300 font-mono text-xs" x-text="'RD$' + parseFloat(c.credit_limit || 0).toFixed(2)"></td>
                                <td class="p-4 font-extrabold font-mono"
                                    :class="parseFloat(c.current_balance || 0) > 0 ? 'text-rose-400' : 'text-emerald-400'"
                                    x-text="'RD$' + parseFloat(c.current_balance || 0).toFixed(2)"></td>
                                <td class="p-4 text-center space-x-2">
                                    <button @click="editCustomer(c)" class="bg-slate-800 hover:bg-orange-600 text-slate-300 hover:text-white border border-slate-700 p-2 rounded-xl transition-all" title="Editar">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                    <button @click="confirmDeleteCustomer(c)" class="bg-slate-800 hover:bg-rose-600 text-slate-300 hover:text-white border border-slate-700 p-2 rounded-xl transition-all" title="Eliminar">
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Confirmación Eliminar Cliente -->
    <div x-show="customerDeleteModalOpen" x-transition class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <div class="text-center mb-4">
                <div class="w-14 h-14 bg-rose-500/20 text-rose-400 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-rose-500/30">
                    <i class="fa-solid fa-user-xmark text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-white">¿Eliminar Cliente?</h3>
                <p class="text-xs text-slate-400 mt-1">
                    Vas a eliminar a <b class="text-white" x-text="customerToDelete?.business_name"></b> (<span x-text="customerToDelete?.rnc_cedula"></span>).
                </p>
            </div>

            <!-- Error amigable si el cliente tiene ventas asociadas -->
            <div x-show="customerDeleteError" class="bg-rose-500/20 text-rose-300 border border-rose-500/30 p-3 rounded-xl text-xs space-y-1 mb-4">
                <div class="font-bold flex items-center"><i class="fa-solid fa-circle-exclamation mr-1.5"></i> No se puede eliminar</div>
                <p x-text="customerDeleteError"></p>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" @click="customerDeleteModalOpen = false" class="flex-1 bg-slate-700 hover:bg-slate-600 text-white font-semibold py-3 rounded-xl transition-colors text-sm">
                    Cancelar
                </button>
                <button type="button" @click="executeDeleteCustomer()" x-show="!customerDeleteError" class="flex-1 bg-rose-600 hover:bg-rose-500 text-white font-semibold py-3 rounded-xl transition-colors text-sm shadow-lg shadow-rose-600/30">
                    Sí, Eliminar
                </button>
                <button type="button" @click="customerDeleteModalOpen = false" x-show="customerDeleteError" class="flex-1 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold py-3 rounded-xl transition-colors text-sm shadow-lg">
                    Entendido
                </button>
            </div>
        </div>
    </div>

    <!-- ==================== MÓDULO 4: REPORTES & e-CF ==================== -->
    <main x-show="currentUser && activeTab === 'reports'" class="flex-1 flex flex-col p-4 sm:p-6 overflow-y-auto">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-4">
            <div>
                <h2 class="text-xl font-extrabold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-chart-pie text-orange-400"></i>
                    <span>Dashboard Ejecutivo, Ventas & Reportes DGII</span>
                </h2>
                <p class="text-xs text-slate-400">Inteligencia comercial en vivo, margen de ganancia, platos estrella y exportación contable.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="exportSalesCsv()"
                        class="bg-emerald-600/20 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/40 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all flex items-center space-x-1.5">
                    <i class="fa-solid fa-file-excel"></i><span>Exportar Excel (CSV)</span>
                </button>
                <button type="button" @click="export607Csv()"
                        class="bg-amber-600/20 hover:bg-amber-600 text-amber-300 hover:text-slate-950 border border-amber-500/40 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all flex items-center space-x-1.5"
                        title="Exportar formato pre-607 de ventas para contabilidad DGII">
                    <i class="fa-solid fa-file-csv"></i><span>Reporte 607 DGII</span>
                </button>
                <button x-show="business.dgii_enabled == 1" @click="syncDgiiQueue()" :disabled="syncingDgii"
                        class="bg-indigo-600 hover:bg-indigo-500 disabled:bg-slate-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow transition-all flex items-center space-x-2">
                    <i :class="syncingDgii ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-cloud-arrow-up'"></i>
                    <span x-text="syncingDgii ? 'Sincronizando...' : 'Sincronizar DGII'"></span>
                    <span x-show="pendingQueueCount > 0" class="bg-amber-400 text-slate-950 px-1.5 py-0.5 rounded-full text-[10px] font-bold" x-text="pendingQueueCount"></span>
                </button>
            </div>
        </div>

        <!-- ==================== TARJETAS KPI EJECUTIVAS ==================== -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5 mb-4">
            <!-- KPI 1: Ventas de Hoy vs Ayer -->
            <div class="pos-card-surface border border-slate-800 rounded-2xl p-4 relative overflow-hidden">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-orange-500 to-amber-400"></div>
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Ventas de Hoy</p>
                        <p class="text-xl sm:text-2xl font-extrabold text-white font-mono mt-1" x-text="'RD$' + Number(reportAnalytics.today_revenue || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></p>
                    </div>
                    <span class="w-9 h-9 rounded-xl bg-orange-500/15 text-orange-400 border border-orange-500/30 flex items-center justify-center">
                        <i class="fa-solid fa-bolt"></i>
                    </span>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[11px]">
                    <span class="text-slate-400"><strong class="text-slate-200 font-mono" x-text="reportAnalytics.today_tickets || 0"></strong> tickets hoy</span>
                    <span class="font-bold px-2 py-0.5 rounded-full font-mono"
                          :class="(reportAnalytics.growth_pct || 0) >= 0 ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300'"
                          x-text="((reportAnalytics.growth_pct || 0) >= 0 ? '+' : '') + (reportAnalytics.growth_pct || 0) + '% vs ayer'"></span>
                </div>
            </div>

            <!-- KPI 2: Facturación del Periodo & Ticket Promedio -->
            <div class="pos-card-surface border border-slate-800 rounded-2xl p-4 relative overflow-hidden">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-400"></div>
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total del Periodo</p>
                        <p class="text-xl sm:text-2xl font-extrabold text-emerald-400 font-mono mt-1" x-text="'RD$' + Number(reportAnalytics.period_revenue || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></p>
                    </div>
                    <span class="w-9 h-9 rounded-xl bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center justify-center">
                        <i class="fa-solid fa-sack-dollar"></i>
                    </span>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Ticket Promedio:</span>
                    <strong class="text-white font-mono" x-text="'RD$' + Number(reportAnalytics.avg_ticket || 0).toFixed(2)"></strong>
                </div>
            </div>

            <!-- KPI 3: Ganancia Bruta Estimada -->
            <div class="pos-card-surface border border-slate-800 rounded-2xl p-4 relative overflow-hidden">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-sky-400"></div>
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Ganancia Estimada</p>
                        <p class="text-xl sm:text-2xl font-extrabold text-sky-300 font-mono mt-1" x-text="'RD$' + Number(reportAnalytics.estimated_profit || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></p>
                    </div>
                    <span class="w-9 h-9 rounded-xl bg-sky-500/15 text-sky-400 border border-sky-500/30 flex items-center justify-center">
                        <i class="fa-solid fa-arrow-trend-up"></i>
                    </span>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">Venta menos Costo</span>
                    <span class="bg-sky-500/15 text-sky-300 border border-sky-500/30 px-2 py-0.5 rounded-full font-mono font-bold" x-text="'Margen ' + (reportAnalytics.margin_pct || 0) + '%'"></span>
                </div>
            </div>

            <!-- KPI 4: Propinas Legales & ITBIS -->
            <div class="pos-card-surface border border-slate-800 rounded-2xl p-4 relative overflow-hidden">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 to-pink-500"></div>
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Propina Legal (10%)</p>
                        <p class="text-xl sm:text-2xl font-extrabold text-amber-300 font-mono mt-1" x-text="'RD$' + Number(reportAnalytics.period_tips || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></p>
                    </div>
                    <span class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-400 border border-amber-500/30 flex items-center justify-center">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </span>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[11px] text-slate-400">
                    <span>ITBIS Facturado:</span>
                    <strong class="text-slate-200 font-mono" x-text="'RD$' + Number(reportAnalytics.period_tax || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></strong>
                </div>
            </div>
        </div>

        <!-- ==================== GRÁFICA 7 DÍAS + TOP PLATOS ESTRELLA ==================== -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-5">
            <!-- Gráfica de Barras: Últimos 7 Días + Mix de Pagos -->
            <div class="lg:col-span-7 pos-card-surface border border-slate-800 rounded-2xl p-4 flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-center mb-3">
                        <div>
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-white flex items-center space-x-1.5">
                                <i class="fa-solid fa-chart-column text-orange-400"></i>
                                <span>Comportamiento de Ventas · Últimos 7 Días</span>
                            </h3>
                        </div>
                        <span class="text-[11px] text-slate-400">Pasa el cursor sobre cada barra</span>
                    </div>

                    <div class="grid grid-cols-7 gap-2 items-end h-40 pt-6 px-1 border-b border-slate-800/90 pb-2">
                        <template x-for="(day, dIdx) in (reportAnalytics.last_7_days || [])" :key="day.date">
                            <div class="flex flex-col items-center h-full justify-end group relative">
                                <span class="text-[10px] font-mono font-bold mb-1 transition-opacity"
                                      :class="day.total > 0 ? 'text-slate-300' : 'text-slate-600'"
                                      x-text="day.total >= 1000 ? ((day.total / 1000).toFixed(1) + 'k') : (day.total > 0 ? day.total.toFixed(0) : '0')"></span>
                                <div class="w-full max-w-[38px] rounded-t-xl transition-all duration-300 relative"
                                     :title="day.label + ': RD$' + Number(day.total).toFixed(2) + ' (' + day.count + ' tickets)'"
                                     :class="dIdx === 6 ? 'bg-gradient-to-t from-orange-600 to-amber-400 shadow-lg shadow-orange-500/25' : 'bg-gradient-to-t from-indigo-600/70 to-sky-400/80 group-hover:from-orange-500 group-hover:to-amber-400'"
                                     :style="'height: ' + Math.max(8, Math.round((day.total / getMax7DayRevenue()) * 100)) + '%'"></div>
                            </div>
                        </template>
                    </div>
                    <div class="grid grid-cols-7 gap-2 pt-2 text-center">
                        <template x-for="(day, dIdx) in (reportAnalytics.last_7_days || [])" :key="'lbl-' + day.date">
                            <span class="text-[10px] font-bold truncate"
                                  :class="dIdx === 6 ? 'text-orange-300' : 'text-slate-400'"
                                  x-text="day.label"></span>
                        </template>
                    </div>
                </div>

                <!-- Desglose por Forma de Pago -->
                <div class="mt-4 pt-3 border-t border-slate-800/80 grid grid-cols-2 sm:grid-cols-5 gap-2 text-[11px]">
                    <div class="bg-slate-950/70 border border-slate-800 rounded-xl px-2.5 py-1.5">
                        <span class="text-emerald-400 font-bold block">💵 Efectivo</span>
                        <span class="font-mono text-white font-bold" x-text="'RD$' + Number(reportAnalytics.by_payment?.cash || 0).toFixed(0)"></span>
                    </div>
                    <div class="bg-slate-950/70 border border-slate-800 rounded-xl px-2.5 py-1.5">
                        <span class="text-indigo-400 font-bold block">💳 Tarjeta</span>
                        <span class="font-mono text-white font-bold" x-text="'RD$' + Number(reportAnalytics.by_payment?.card || 0).toFixed(0)"></span>
                    </div>
                    <div class="bg-slate-950/70 border border-slate-800 rounded-xl px-2.5 py-1.5">
                        <span class="text-sky-400 font-bold block">📱 Transfer</span>
                        <span class="font-mono text-white font-bold" x-text="'RD$' + Number(reportAnalytics.by_payment?.transfer || 0).toFixed(0)"></span>
                    </div>
                    <div class="bg-slate-950/70 border border-slate-800 rounded-xl px-2.5 py-1.5">
                        <span class="text-amber-400 font-bold block">📄 Crédito</span>
                        <span class="font-mono text-white font-bold" x-text="'RD$' + Number(reportAnalytics.by_payment?.credit || 0).toFixed(0)"></span>
                    </div>
                    <div class="bg-slate-950/70 border border-slate-800 rounded-xl px-2.5 py-1.5">
                        <span class="text-purple-400 font-bold block">⚡ Mixto</span>
                        <span class="font-mono text-white font-bold" x-text="'RD$' + Number(reportAnalytics.by_payment?.mixed || 0).toFixed(0)"></span>
                    </div>
                </div>
            </div>

            <!-- Ranking: Top 6 Platos & Bebidas Estrella + Horas Pico -->
            <div class="lg:col-span-5 pos-card-surface border border-slate-800 rounded-2xl p-4 flex flex-col justify-between space-y-3">
                <div>
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-white flex items-center space-x-1.5 mb-3">
                        <i class="fa-solid fa-trophy text-amber-400"></i>
                        <span>Top Platos & Bebidas Estrella</span>
                    </h3>
                    <div class="space-y-2.5">
                        <template x-for="(tp, tIdx) in (reportAnalytics.top_products || [])" :key="tIdx">
                            <div class="space-y-1">
                                <div class="flex justify-between items-center text-xs">
                                    <div class="flex items-center space-x-2 min-w-0">
                                        <span class="w-5 h-5 rounded-md text-[10px] font-extrabold font-mono flex items-center justify-center shrink-0"
                                              :class="tIdx === 0 ? 'bg-amber-400 text-slate-950' : 'bg-slate-800 text-slate-300'"
                                              x-text="'#' + (tIdx + 1)"></span>
                                        <span class="font-bold text-slate-100 truncate" x-text="tp.name"></span>
                                    </div>
                                    <div class="flex items-center space-x-2 shrink-0 font-mono text-[11px]">
                                        <span class="text-slate-400" x-text="parseFloat(tp.qty_sold) + ' u.'"></span>
                                        <strong class="text-emerald-400" x-text="'RD$' + Number(tp.revenue).toFixed(0)"></strong>
                                    </div>
                                </div>
                                <div class="h-1.5 w-full bg-slate-950 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-orange-500 to-amber-400"
                                         :style="'width: ' + Math.max(8, Math.round((parseFloat(tp.revenue) / getMaxTopProductRevenue()) * 100)) + '%'"></div>
                                </div>
                            </div>
                        </template>
                        <p x-show="!reportAnalytics.top_products || reportAnalytics.top_products.length === 0" class="text-xs text-slate-500 py-6 text-center">
                            Las ventas procesadas aparecerán aquí automáticamente.
                        </p>
                    </div>
                </div>

                <!-- Horas Pico -->
                <div x-show="reportAnalytics.peak_hours && reportAnalytics.peak_hours.length > 0" class="pt-2.5 border-t border-slate-800/80">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5"><i class="fa-solid fa-clock text-orange-400 mr-1"></i>Horas Pico de Mayor Venta</p>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="ph in (reportAnalytics.peak_hours || [])" :key="ph.hour_label">
                            <span class="bg-slate-950 border border-slate-800 px-2.5 py-1 rounded-lg text-[10px] font-mono text-slate-200">
                                <strong class="text-orange-300" x-text="ph.hour_label"></strong>
                                <span x-text="' · RD$' + Number(ph.total).toFixed(0)"></span>
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros de Ventas (Texto, Método de Pago, Fechas y Cantidad) -->
        <div class="mb-3 flex flex-col lg:flex-row flex-wrap items-stretch lg:items-end gap-2.5 pos-panel p-3.5 rounded-2xl">
            <div class="relative flex-1 min-w-[200px]">
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Buscar</label>
                <span class="absolute bottom-2.5 left-0 flex items-center pl-3 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs pos-theme-text"></i>
                </span>
                <input type="text" x-model="salesSearchQuery" placeholder="ID (#13), e-NCF, cliente o mesa..."
                       class="w-full pl-9 pr-3 py-1.5 bg-slate-950/80 border border-slate-800 rounded-xl text-xs focus:outline-none focus:border-orange-500 text-white placeholder-slate-400">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Pago</label>
                <select x-model="salesPaymentFilter" class="bg-slate-950/80 border border-slate-800 rounded-xl px-3 py-1.5 text-xs focus:outline-none focus:border-orange-500 text-slate-200 font-semibold">
                    <option value="all">Todas</option>
                    <option value="cash">Efectivo</option>
                    <option value="card">Tarjeta</option>
                    <option value="transfer">Transferencia</option>
                    <option value="credit">Crédito</option>
                    <option value="mixed">Mixto</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Desde</label>
                <input type="date" x-model="reportFilters.date_from" class="bg-slate-950/80 border border-slate-800 rounded-xl px-3 py-1.5 text-xs text-white focus:outline-none focus:border-orange-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Hasta</label>
                <input type="date" x-model="reportFilters.date_to" class="bg-slate-950/80 border border-slate-800 rounded-xl px-3 py-1.5 text-xs text-white focus:outline-none focus:border-orange-500">
            </div>
            <div x-show="!reportFilters.date_from && !reportFilters.date_to">
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Mostrar</label>
                <select x-model.number="reportFilters.limit" @change="loadReports()" class="bg-slate-950/80 border border-slate-800 rounded-xl px-3 py-1.5 text-xs text-white focus:outline-none focus:border-orange-500">
                    <option value="15">Últimas 15</option>
                    <option value="25">Últimas 25</option>
                    <option value="50">Últimas 50</option>
                    <option value="100">Últimas 100</option>
                </select>
            </div>
            <button @click="loadReports()" class="pos-active-pill text-xs font-extrabold px-4 py-2 rounded-xl transition-all">
                <i class="fa-solid fa-filter mr-1"></i>Filtrar
            </button>
            <button x-show="reportFilters.date_from || reportFilters.date_to || salesSearchQuery || salesPaymentFilter !== 'all'"
                    @click="salesSearchQuery = ''; salesPaymentFilter = 'all'; reportFilters = { date_from: '', date_to: '', limit: 15 }; loadReports()"
                    class="bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl transition-all">
                Limpiar
            </button>
        </div>

        <div class="flex flex-wrap justify-between items-center text-xs text-slate-400 mb-3">
            <span>Mostrando <strong class="text-white" x-text="filteredSalesHistory.length"></strong> factura(s)</span>
            <span>Total mostrado: <strong class="text-emerald-400 font-mono" x-text="'RD$' + filteredSalesHistory.filter(s => s.status !== 'cancelled' && s.ecf_type !== '34').reduce((sum, s) => sum + parseFloat(s.total || 0), 0).toFixed(2)"></strong></span>
        </div>

        <div class="pos-panel rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-950/70 border-b border-slate-800 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                            <th class="p-4">ID Venta</th>
                            <th class="p-4">Fecha</th>
                            <th class="p-4">Cliente / Comprobante</th>
                            <th class="p-4">Total</th>
                            <th class="p-4">Método Pago</th>
                            <th class="p-4">Estado DGII</th>
                            <th class="p-4">e-NCF / TrackId</th>
                            <th class="p-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 text-sm">
                        <template x-for="sale in filteredSalesHistory" :key="sale.id">
                            <tr class="hover:bg-slate-800/40 transition-colors" :class="sale.status === 'cancelled' ? 'opacity-60' : ''">
                                <td class="p-4 font-mono font-bold pos-theme-text">
                                    <span x-text="'#' + sale.id"></span>
                                    <span x-show="sale.status === 'cancelled'" class="block text-[10px] text-rose-400 uppercase">Anulada</span>
                                </td>
                                <td class="p-4 text-xs text-slate-300 whitespace-nowrap font-mono" x-text="sale.created_at"></td>
                                <td class="p-4">
                                    <div class="font-bold text-white text-xs" x-text="sale.customer_name || 'Consumidor Final'"></div>
                                    <div class="text-[11px] text-slate-400" x-text="({ '31': '31 - Crédito Fiscal', '32': '32 - Consumo', '33': '33 - Nota de Débito', '34': '34 - Nota de Crédito', '44': '44 - Regímenes Especiales', '45': '45 - Gubernamental' }[sale.ecf_type] || 'Ticket Comercial') + (sale.ecf_ncf ? ' · ' + sale.ecf_ncf : '')"></div>
                                    <div x-show="sale.reference_ncf" class="text-[10px] text-amber-400 font-normal" x-text="'Ref: ' + sale.reference_ncf"></div>
                                </td>
                                <td class="p-4 font-extrabold text-emerald-400 font-mono">
                                    <div x-text="'RD$' + parseFloat(sale.total).toFixed(2)"></div>
                                    <div x-show="parseFloat(sale.tip_amount || 0) > 0" class="text-[10px] text-amber-400 font-normal" x-text="'+ Propina RD$' + parseFloat(sale.tip_amount || 0).toFixed(2)"></div>
                                </td>
                                <td class="p-4">
                                    <span :class="{
                                            'bg-emerald-500/15 text-emerald-300 border-emerald-500/30': sale.payment_method === 'cash',
                                            'bg-indigo-500/15 text-indigo-300 border-indigo-500/30': sale.payment_method === 'card',
                                            'bg-sky-500/15 text-sky-300 border-sky-500/30': sale.payment_method === 'transfer',
                                            'bg-amber-500/15 text-amber-300 border-amber-500/30': sale.payment_method === 'credit',
                                            'bg-purple-500/15 text-purple-300 border-purple-500/30': sale.payment_method === 'mixed'
                                          }"
                                          class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase border"
                                          x-text="({ cash: 'Efectivo', card: 'Tarjeta', transfer: 'Transfer', credit: 'Crédito', mixed: 'Mixto' })[sale.payment_method] || sale.payment_method"></span>
                                </td>
                                <td class="p-4">
                                    <span :class="{
                                            'bg-emerald-500/20 text-emerald-300 border-emerald-500/30': sale.ecf_status === 'approved',
                                            'bg-rose-500/20 text-rose-300 border-rose-500/30': sale.ecf_status === 'rejected' || sale.queue_status === 'failed',
                                            'bg-amber-500/20 text-amber-400 border-amber-500/30': sale.ecf_status !== 'approved' && sale.ecf_status !== 'rejected' && sale.queue_status !== 'failed'
                                          }"
                                          class="px-2.5 py-1 rounded-full text-xs font-bold border"
                                          :title="sale.queue_error || ''"
                                          x-text="sale.queue_status === 'failed' ? 'error_envio' : sale.ecf_status"></span>
                                </td>
                                <td class="p-4 font-mono text-[10px] text-slate-400 truncate max-w-xs">
                                    <div x-text="sale.ecf_cufe || 'No Aplica'"></div>
                                    <div x-show="sale.track_id" class="text-indigo-400" x-text="sale.track_id"></div>
                                </td>
                                <td class="p-4 text-center space-x-1.5 whitespace-nowrap">
                                    <button @click="window.open('ticket.php?id=' + sale.id, '_blank')" class="bg-slate-700 hover:bg-indigo-600 text-slate-300 hover:text-white px-3 py-1.5 rounded-xl text-xs transition-all">
                                        <i class="fa-solid fa-print mr-1"></i> Ticket
                                    </button>
                                    <button x-show="sale.track_id" @click="checkSaleTrackId(sale)"
                                            class="bg-slate-700 hover:bg-sky-600 text-slate-300 hover:text-white px-2.5 py-1.5 rounded-xl text-xs transition-all"
                                            title="Consultar estado TrackId en DGII">
                                        <i class="fa-solid fa-magnifying-glass mr-1"></i> TrackId
                                    </button>
                                    <button x-show="sale.status === 'completed' && sale.ecf_type !== '34'" @click="issueCreditNote(sale)"
                                            class="bg-slate-700 hover:bg-rose-600 text-slate-300 hover:text-white px-2.5 py-1.5 rounded-xl text-xs transition-all"
                                            title="Anular / Emitir Nota de Crédito (34)">
                                        <i class="fa-solid fa-rotate-left mr-1"></i> NC 34
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredSalesHistory.length === 0">
                            <td colspan="8" class="p-8 text-center text-slate-400 text-sm">No se encontraron ventas con los filtros seleccionados.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- ==================== MÓDULO 5: CAJA & TURNOS ==================== -->
    <main x-show="currentUser && activeTab === 'cash'" class="flex-1 flex flex-col p-4 sm:p-6 overflow-y-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-vault pos-theme-text"></i>
                    <span>Control de Caja, Movimientos y Arqueo</span>
                </h2>
                <p class="text-xs text-slate-400">Apertura, entradas/retiros de caja chica, arqueo por denominación y cierre de turno.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button x-show="cashStatus.status === 'open'" @click="openCashMovementModal('in')" class="bg-emerald-600/20 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/40 text-xs font-bold px-3.5 py-2 rounded-xl transition-all">
                    <i class="fa-solid fa-circle-plus mr-1"></i>Ingreso Efectivo
                </button>
                <button x-show="cashStatus.status === 'open'" @click="openCashMovementModal('out')" class="bg-amber-600/20 hover:bg-amber-600 text-amber-300 hover:text-white border border-amber-500/40 text-xs font-bold px-3.5 py-2 rounded-xl transition-all">
                    <i class="fa-solid fa-circle-minus mr-1"></i>Retiro / Gasto
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Resumen Estado Gaveta -->
            <div class="lg:col-span-4 pos-panel rounded-2xl p-5 flex flex-col justify-between space-y-4 relative overflow-hidden">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r" :class="cashStatus.status === 'open' ? 'from-emerald-500 to-teal-400' : 'from-rose-500 to-orange-500'"></div>
                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-white">Estado del Turno</h3>
                        <span :class="cashStatus.status === 'open' ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30' : 'bg-rose-500/20 text-rose-400 border-rose-500/30'"
                              class="px-3 py-1 rounded-full text-xs font-bold border"
                              x-text="cashStatus.status === 'open' ? 'CAJA ABIERTA' : 'CAJA CERRADA'"></span>
                    </div>
                    <template x-if="cashStatus.status === 'open'">
                        <div class="space-y-2 text-xs sm:text-sm text-slate-300">
                            <div class="flex justify-between"><span>Fondo Apertura:</span><span class="font-bold font-mono text-white" x-text="'RD$' + parseFloat(cashStatus.opening_amount || 0).toFixed(2)"></span></div>
                            <div class="flex justify-between"><span>Ventas Efectivo:</span><span class="font-bold font-mono text-emerald-400" x-text="'+ RD$' + parseFloat(cashStatus.sales_summary?.cash_total || 0).toFixed(2)"></span></div>
                            <div class="flex justify-between"><span>Ingresos Caja Chica:</span><span class="font-bold font-mono text-sky-400" x-text="'+ RD$' + parseFloat(cashStatus.cash_in_total || 0).toFixed(2)"></span></div>
                            <div class="flex justify-between"><span>Retiros / Gastos:</span><span class="font-bold font-mono text-rose-400" x-text="'- RD$' + parseFloat(cashStatus.cash_out_total || 0).toFixed(2)"></span></div>
                            <div class="flex justify-between border-t border-slate-700 pt-2.5 font-bold text-base text-white">
                                <span>Efectivo Esperado:</span>
                                <span class="text-emerald-400 font-mono" x-text="'RD$' + parseFloat(cashStatus.expected_cash || 0).toFixed(2)"></span>
                            </div>
                        </div>
                    </template>
                    <template x-if="cashStatus.status !== 'open'">
                        <p class="text-xs text-slate-400">No hay un turno abierto. Abre la caja indicando el fondo inicial en gaveta.</p>
                    </template>
                </div>
                <div>
                    <template x-if="cashStatus.status !== 'open'">
                        <button @click="openCashModal()" class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-3 rounded-xl shadow-lg transition-all text-sm">
                            <i class="fa-solid fa-lock-open mr-2"></i> Abrir Caja
                        </button>
                    </template>
                    <template x-if="cashStatus.status === 'open'">
                        <button @click="closeCashModal()" class="w-full bg-rose-600 hover:bg-rose-500 text-white font-bold py-3 rounded-xl shadow-lg transition-all text-sm">
                            <i class="fa-solid fa-lock mr-2"></i> Cerrar Caja & Arqueo
                        </button>
                    </template>
                </div>
            </div>

            <!-- Desglose Completo 4 Métodos + Total Turno -->
            <div class="lg:col-span-8 pos-panel rounded-2xl p-5 flex flex-col justify-between space-y-4">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <h3 class="font-bold text-white">Desglose de Ventas (Turno Actual)</h3>
                    <span class="text-xs bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 px-3 py-1 rounded-full font-bold"
                          x-text="(cashStatus.sales_summary?.total_transactions || 0) + ' transacción(es)'"></span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-slate-900/70 p-4 rounded-xl border border-slate-700">
                        <p class="text-xs text-slate-400 font-semibold"><i class="fa-solid fa-money-bill-wave text-emerald-400 mr-1"></i> Efectivo</p>
                        <h4 class="text-lg font-bold text-emerald-400 font-mono mt-1" x-text="'RD$' + parseFloat(cashStatus.sales_summary?.cash_total || 0).toFixed(2)"></h4>
                    </div>
                    <div class="bg-slate-900/70 p-4 rounded-xl border border-slate-700">
                        <p class="text-xs text-slate-400 font-semibold"><i class="fa-solid fa-credit-card text-indigo-400 mr-1"></i> Tarjeta</p>
                        <h4 class="text-lg font-bold text-indigo-400 font-mono mt-1" x-text="'RD$' + parseFloat(cashStatus.sales_summary?.card_total || 0).toFixed(2)"></h4>
                    </div>
                    <div class="bg-slate-900/70 p-4 rounded-xl border border-slate-700">
                        <p class="text-xs text-slate-400 font-semibold"><i class="fa-solid fa-mobile-screen text-sky-400 mr-1"></i> Transferencia</p>
                        <h4 class="text-lg font-bold text-sky-400 font-mono mt-1" x-text="'RD$' + parseFloat(cashStatus.sales_summary?.transfer_total || 0).toFixed(2)"></h4>
                    </div>
                    <div class="bg-slate-900/70 p-4 rounded-xl border border-slate-700">
                        <p class="text-xs text-slate-400 font-semibold"><i class="fa-solid fa-file-invoice text-amber-400 mr-1"></i> Crédito</p>
                        <h4 class="text-lg font-bold text-amber-400 font-mono mt-1" x-text="'RD$' + parseFloat(cashStatus.sales_summary?.credit_total || 0).toFixed(2)"></h4>
                    </div>
                </div>
                <div class="bg-slate-900/90 border border-slate-700 rounded-xl p-3.5 flex justify-between items-center">
                    <span class="text-xs uppercase font-bold text-slate-400">Total Vendido en el Turno</span>
                    <span class="text-xl font-extrabold text-white font-mono"
                          x-text="'RD$' + (parseFloat(cashStatus.sales_summary?.cash_total || 0) + parseFloat(cashStatus.sales_summary?.card_total || 0) + parseFloat(cashStatus.sales_summary?.transfer_total || 0) + parseFloat(cashStatus.sales_summary?.credit_total || 0)).toFixed(2)"></span>
                </div>
            </div>
        </div>

        <!-- Movimientos de Caja Chica del Turno -->
        <div x-show="cashStatus.status === 'open' && (cashStatus.movements || []).length > 0" class="pos-panel rounded-2xl p-5">
            <h3 class="font-bold text-white mb-3 text-sm flex items-center space-x-2">
                <i class="fa-solid fa-arrows-rotate text-amber-400"></i>
                <span>Movimientos de Efectivo (Turno Actual)</span>
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-900 text-slate-400 uppercase">
                            <th class="p-3">Hora</th>
                            <th class="p-3">Tipo</th>
                            <th class="p-3">Motivo</th>
                            <th class="p-3">Usuario</th>
                            <th class="p-3 text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/60">
                        <template x-for="mv in (cashStatus.movements || [])" :key="mv.id">
                            <tr>
                                <td class="p-3 text-slate-400 font-mono" x-text="mv.created_at"></td>
                                <td class="p-3">
                                    <span :class="mv.type === 'in' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300'"
                                          class="px-2 py-0.5 rounded-full font-bold uppercase text-[10px]"
                                          x-text="mv.type === 'in' ? 'Ingreso' : 'Retiro'"></span>
                                </td>
                                <td class="p-3 text-white" x-text="mv.reason"></td>
                                <td class="p-3 text-slate-400" x-text="mv.user_name || '-'"></td>
                                <td class="p-3 text-right font-mono font-bold" :class="mv.type === 'in' ? 'text-emerald-400' : 'text-rose-400'"
                                    x-text="(mv.type === 'in' ? '+ ' : '- ') + 'RD$' + parseFloat(mv.amount).toFixed(2)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabla Historial de Cierres de Caja (Últimos 10) -->
        <div class="pos-panel rounded-2xl p-5">
            <h3 class="font-bold text-white mb-4 flex items-center space-x-2">
                <i class="fa-solid fa-clock-rotate-left pos-theme-text"></i>
                <span>Historial de Cierres y Arqueos de Caja (Últimos 10 Turnos)</span>
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-900 text-slate-400 font-semibold uppercase">
                            <th class="p-3">Turno ID</th>
                            <th class="p-3">Apertura</th>
                            <th class="p-3">Cierre</th>
                            <th class="p-3">Fondo Inicial</th>
                            <th class="p-3">Ventas Efectivo</th>
                            <th class="p-3">Efectivo Esperado</th>
                            <th class="p-3">Efectivo Contado</th>
                            <th class="p-3">Diferencia</th>
                            <th class="p-3 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/60">
                        <template x-for="item in cashHistory" :key="item.id">
                            <tr class="hover:bg-slate-700/20 transition-colors">
                                <td class="p-3 font-mono font-bold text-indigo-400" x-text="'Turno #' + item.id"></td>
                                <td class="p-3 text-slate-300" x-text="item.opened_at"></td>
                                <td class="p-3 text-slate-300" x-text="item.closed_at"></td>
                                <td class="p-3 text-slate-300 font-mono" x-text="'RD$' + parseFloat(item.opening_amount || 0).toFixed(2)"></td>
                                <td class="p-3 font-semibold text-emerald-400 font-mono" x-text="'RD$' + parseFloat(item.total_sales_cash || 0).toFixed(2)"></td>
                                <td class="p-3 text-slate-300 font-mono" x-text="'RD$' + parseFloat(item.expected_amount || 0).toFixed(2)"></td>
                                <td class="p-3 text-white font-bold font-mono" x-text="'RD$' + parseFloat(item.closing_amount || 0).toFixed(2)"></td>
                                <td class="p-3 font-bold font-mono" :class="(item.closing_amount - item.expected_amount) >= 0 ? 'text-emerald-400' : 'text-rose-400'" x-text="((item.closing_amount - item.expected_amount) >= 0 ? '+' : '') + 'RD$' + (item.closing_amount - item.expected_amount).toFixed(2)"></td>
                                <td class="p-3 text-center">
                                    <button @click="reprintCashReport(item)" class="bg-slate-700 hover:bg-indigo-600 text-slate-200 hover:text-white px-3 py-1.5 rounded-xl font-semibold transition-all shadow">
                                        <i class="fa-solid fa-print mr-1"></i> Reimprimir
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="cashHistory.length === 0">
                            <td colspan="9" class="p-6 text-center text-slate-500">No hay cierres de caja registrados anteriormente.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- ==================== MÓDULO 6: USUARIOS (SOLO ADMIN) ==================== -->
    <main x-show="currentUser && activeTab === 'users'" class="flex-1 flex flex-col p-4 sm:p-6 overflow-y-auto">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-4">
            <div>
                <h2 class="text-xl font-extrabold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-user-gear pos-theme-text"></i>
                    <span>Gestión de Personal, Roles y PIN Táctil</span>
                </h2>
                <p class="text-xs text-slate-400">Administra cuentas de cajeros/as, camareras, cocina, supervisores y sus PINs de acceso rápido.</p>
            </div>
            <button @click="openUserModal()" class="pos-active-pill text-sm font-extrabold px-4 py-2.5 rounded-xl shadow-lg transition-all flex items-center space-x-2 self-start sm:self-auto">
                <i class="fa-solid fa-user-plus"></i><span>Nuevo Usuario</span>
            </button>
        </div>

        <!-- Barra de Filtros de Usuarios -->
        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3 mb-4 pos-panel p-3 rounded-2xl">
            <div class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs pos-theme-text"></i>
                </span>
                <input type="text" x-model="userSearchQuery" placeholder="Buscar por nombre o correo..."
                       class="w-full pl-9 pr-3 py-2 bg-slate-950/80 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-orange-500">
            </div>
            <select x-model="userRoleFilter" class="bg-slate-950/80 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-orange-500">
                <option value="all">Todos los Roles</option>
                <template x-for="r in rolesList" :key="r.id">
                    <option :value="r.id" x-text="r.name"></option>
                </template>
            </select>
            <select x-model="userStatusFilter" class="bg-slate-950/80 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-orange-500">
                <option value="all">Todos los Estados</option>
                <option value="active">Activos</option>
                <option value="inactive">Inactivos</option>
            </select>
            <button x-show="userSearchQuery || userRoleFilter !== 'all' || userStatusFilter !== 'all'"
                    @click="userSearchQuery = ''; userRoleFilter = 'all'; userStatusFilter = 'all'"
                    class="bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl transition-all">
                <i class="fa-solid fa-xmark mr-1"></i>Limpiar
            </button>
            <span class="text-xs text-slate-400 ml-auto" x-text="'Mostrando ' + filteredUsers.length + ' de ' + usersList.length"></span>
        </div>

        <div class="pos-panel rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-950/70 border-b border-slate-800 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                            <th class="p-4">ID</th>
                            <th class="p-4">Nombre Completo</th>
                            <th class="p-4">Correo Electrónico</th>
                            <th class="p-4">Rol de Acceso</th>
                            <th class="p-4">PIN Táctil</th>
                            <th class="p-4">Estado</th>
                            <th class="p-4">Fecha Registro</th>
                            <th class="p-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/60 text-sm">
                        <template x-for="u in filteredUsers" :key="u.id">
                            <tr class="hover:bg-slate-700/30 transition-colors">
                                <td class="p-4 font-mono text-xs text-slate-400" x-text="'#' + u.id"></td>
                                <td class="p-4 font-bold text-white" x-text="u.name"></td>
                                <td class="p-4 font-mono text-slate-300" x-text="u.email"></td>
                                <td class="p-4">
                                    <span :class="u.role_name === 'Administrador' ? 'bg-indigo-500/20 text-indigo-400 border-indigo-500/30' : 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30'" class="px-2.5 py-1 rounded-full text-xs font-bold border" x-text="u.role_name"></span>
                                </td>
                                <td class="p-4">
                                    <span x-show="u.quick_pin" class="bg-orange-500/15 text-orange-300 border border-orange-500/30 px-2.5 py-1 rounded-full text-[11px] font-mono font-bold">
                                        <i class="fa-solid fa-key mr-1 text-[10px]"></i>Activo
                                    </span>
                                    <span x-show="!u.quick_pin" class="text-xs text-slate-500">Sin PIN</span>
                                </td>
                                <td class="p-4">
                                    <span :class="u.status === 'active' ? 'text-emerald-400' : 'text-rose-400'" class="font-bold text-xs uppercase" x-text="u.status === 'active' ? 'Activo' : 'Inactivo'"></span>
                                </td>
                                <td class="p-4 text-xs text-slate-400" x-text="u.created_at"></td>
                                <td class="p-4 text-center space-x-2">
                                    <button @click="editUser(u)" class="bg-slate-700 hover:bg-indigo-600 text-slate-300 hover:text-white p-2 rounded-xl transition-all" title="Editar Usuario">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                    <button x-show="u.id != 1" @click="deleteUser(u.id)" class="bg-slate-700 hover:bg-rose-600 text-slate-300 hover:text-white p-2 rounded-xl transition-all" title="Eliminar Usuario">
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredUsers.length === 0">
                            <td colspan="8" class="p-8 text-center text-slate-400 text-sm">No se encontraron usuarios con los filtros aplicados.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- ==================== MÓDULO 7: CONFIGURACIÓN FISCAL DGII ==================== -->
    <main x-show="currentUser && activeTab === 'dgii_config'" class="flex-1 flex flex-col p-4 sm:p-6 overflow-y-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-shield-halved pos-theme-text"></i>
                    <span>Configuración Fiscal y Certificación DGII (e-CF)</span>
                </h2>
                <p class="text-xs text-slate-400">Prepara datos del emisor, certificado digital (.pfx/.p12), ambiente y secuencias e-NCF autorizadas.</p>
            </div>
            <span :class="dgiiConfig.certificate_ready ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-amber-500/20 text-amber-300 border-amber-500/40'"
                  class="px-3 py-1.5 rounded-xl border text-xs font-bold self-start sm:self-auto"
                  x-text="dgiiConfig.certificate_ready ? '✅ Certificado .pfx Listo' : '⏳ Modo Pruebas / Simulación'"></span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Datos del Emisor y Ambiente -->
            <form @submit.prevent="saveBusinessConfig()" class="pos-panel rounded-2xl p-5 space-y-4 text-sm">
                <h3 class="font-bold text-white border-b border-slate-800 pb-2 flex items-center space-x-2">
                    <i class="fa-solid fa-building pos-theme-text"></i><span>Datos del Emisor y Ambiente</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Razón Social *</label>
                        <input type="text" x-model="dgiiConfig.business_name" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Nombre Comercial</label>
                        <input type="text" x-model="dgiiConfig.trade_name" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">RNC Emisor *</label>
                        <input type="text" x-model="dgiiConfig.rnc" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white font-mono focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Teléfono</label>
                        <input type="text" x-model="dgiiConfig.phone" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Correo</label>
                        <input type="email" x-model="dgiiConfig.email" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Dirección Fiscal</label>
                    <input type="text" x-model="dgiiConfig.address" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Ambiente DGII</label>
                        <select x-model="dgiiConfig.dgii_environment" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                            <option value="test">Pruebas / Certificación (CerteCF)</option>
                            <option value="production">Producción (ECF Oficial)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Facturación Electrónica</label>
                        <select x-model="dgiiConfig.dgii_enabled" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                            <option value="0">Desactivada (Solo Ticket Comercial)</option>
                            <option value="1">Activada (Comprobantes e-CF)</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="pos-active-pill font-extrabold px-5 py-2.5 rounded-xl shadow transition-all text-xs">
                        <i class="fa-solid fa-floppy-disk mr-1.5"></i>Guardar Datos Fiscales
                    </button>
                </div>
            </form>

            <!-- Certificado Digital .pfx / .p12 -->
            <form @submit.prevent="uploadDgiiCertificate()" class="pos-panel rounded-2xl p-5 space-y-4 text-sm flex flex-col justify-between">
                <div class="space-y-4">
                    <h3 class="font-bold text-white border-b border-slate-700 pb-2 flex items-center space-x-2">
                        <i class="fa-solid fa-key text-amber-400"></i><span>Certificado de Firma Digital (.pfx / .p12)</span>
                    </h3>
                    <div :class="dgiiConfig.certificate_ready ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300' : 'bg-slate-900/80 border-slate-700 text-slate-300'"
                         class="p-3.5 rounded-xl border text-xs space-y-1">
                        <p class="font-bold" x-text="dgiiConfig.certificate_ready ? 'Estado: Certificado verificado con OpenSSL' : 'Estado: Pendiente de certificado'"></p>
                        <p class="text-[11px] opacity-80" x-text="dgiiConfig.certificate_message || 'Sube el archivo .pfx emitido por una certificadora autorizada cuando vayas a certificar.'"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Archivo de Certificado (.pfx o .p12)</label>
                        <input type="file" x-ref="pfxFileInput" accept=".pfx,.p12"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-300 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:text-white file:text-xs file:font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Contraseña del Certificado</label>
                        <input type="password" x-model="dgiiCertPassword" placeholder="Ingresa la clave del archivo .pfx"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                    </div>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="bg-amber-600 hover:bg-amber-500 text-white font-semibold px-5 py-2.5 rounded-xl shadow transition-all text-xs">
                        <i class="fa-solid fa-upload mr-1.5"></i>Subir y Validar Certificado
                    </button>
                </div>
            </form>
        </div>

        <!-- Secuencias e-NCF Autorizadas -->
        <div class="pos-panel rounded-2xl p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 border-b border-slate-700 pb-3">
                <div>
                    <h3 class="font-bold text-white text-sm flex items-center space-x-2">
                        <i class="fa-solid fa-list-ol text-indigo-400"></i><span>Secuencias e-NCF Autorizadas por DGII</span>
                    </h3>
                    <p class="text-xs text-slate-400">Configura el último número utilizado, el máximo autorizado y la fecha de vencimiento de cada serie.</p>
                </div>
                <button type="button" @click="saveDgiiSequences()" class="bg-emerald-600 hover:bg-emerald-500 text-white font-semibold px-4 py-2 rounded-xl text-xs shadow transition-all self-start sm:self-auto">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i>Guardar Secuencias
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-900/70 text-slate-400 uppercase border-b border-slate-700">
                            <th class="p-3">Tipo e-CF</th>
                            <th class="p-3">Prefijo</th>
                            <th class="p-3">Último Emitido</th>
                            <th class="p-3">Rango Máximo</th>
                            <th class="p-3">Vencimiento</th>
                            <th class="p-3 text-center">Activo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/60">
                        <template x-for="seq in dgiiSequences" :key="seq.id">
                            <tr>
                                <td class="p-3 font-bold text-white" x-text="seq.ecf_type"></td>
                                <td class="p-3 font-mono text-indigo-400 font-bold" x-text="seq.prefix"></td>
                                <td class="p-3">
                                    <input type="number" min="0" x-model.number="seq.current_number" class="w-28 bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white font-mono">
                                </td>
                                <td class="p-3">
                                    <input type="number" min="1" x-model.number="seq.max_number" class="w-28 bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white font-mono">
                                </td>
                                <td class="p-3">
                                    <input type="date" x-model="seq.expiration_date" class="bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white">
                                </td>
                                <td class="p-3 text-center">
                                    <input type="checkbox" :checked="seq.is_active == 1" @change="seq.is_active = $event.target.checked ? 1 : 0" class="w-4 h-4 accent-indigo-600">
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- URLs de Recepción para Registrar en DGII + Buzón ARECF / ACECF -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Endpoints de Recepción -->
            <div class="lg:col-span-5 pos-panel rounded-2xl p-5 space-y-3 text-xs">
                <h3 class="font-bold text-white text-sm border-b border-slate-700 pb-2 flex items-center space-x-2">
                    <i class="fa-solid fa-plug text-sky-400"></i><span>URLs de Recepción para Portal DGII</span>
                </h3>
                <p class="text-slate-400">Cuando vayas a certificar en la DGII, publica estos 3 endpoints bajo tu dominio con <b>HTTPS</b> válido:</p>
                <div class="space-y-2 font-mono text-[11px]">
                    <div class="bg-slate-900 border border-slate-700 p-2.5 rounded-xl">
                        <span class="text-indigo-400 font-bold block">1. Autenticación (Semilla / Validar):</span>
                        <span class="text-slate-300 break-all" x-text="window.location.origin + '/pos-system/api/dgii/autenticacion.php'"></span>
                    </div>
                    <div class="bg-slate-900 border border-slate-700 p-2.5 rounded-xl">
                        <span class="text-emerald-400 font-bold block">2. Recepción e-CF (Devuelve ARECF):</span>
                        <span class="text-slate-300 break-all" x-text="window.location.origin + '/pos-system/api/dgii/recepcion.php'"></span>
                    </div>
                    <div class="bg-slate-900 border border-slate-700 p-2.5 rounded-xl">
                        <span class="text-amber-400 font-bold block">3. Recepción Aprobación Comercial (ACECF):</span>
                        <span class="text-slate-300 break-all" x-text="window.location.origin + '/pos-system/api/dgii/aprobacion.php'"></span>
                    </div>
                </div>
            </div>

            <!-- Buzón de Comprobantes Recibidos (ARECF & ACECF) -->
            <div class="lg:col-span-7 pos-panel rounded-2xl p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 border-b border-slate-700 pb-3">
                    <div>
                        <h3 class="font-bold text-white text-sm flex items-center space-x-2">
                            <i class="fa-solid fa-inbox text-emerald-400"></i><span>Comprobantes Recibidos (ARECF y ACECF)</span>
                        </h3>
                        <p class="text-xs text-slate-400">Acuses de recibo generados y aprobación/rechazo comercial de facturas de proveedores.</p>
                    </div>
                    <button type="button" @click="simulateIncomingEcf()" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold px-3.5 py-2 rounded-xl text-xs shadow transition-all self-start sm:self-auto">
                        <i class="fa-solid fa-vial mr-1"></i>Simular Recepción e-CF
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-900/70 text-slate-400 uppercase border-b border-slate-700">
                                <th class="p-2.5">e-NCF</th>
                                <th class="p-2.5">Emisor</th>
                                <th class="p-2.5">Total</th>
                                <th class="p-2.5">Estado ACECF</th>
                                <th class="p-2.5 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-700/60">
                            <template x-for="rec in receivedEcfs" :key="rec.id">
                                <tr>
                                    <td class="p-2.5 font-mono font-bold text-indigo-400" x-text="rec.encf"></td>
                                    <td class="p-2.5">
                                        <div class="font-semibold text-white" x-text="rec.sender_name"></div>
                                        <div class="text-[10px] text-slate-400 font-mono" x-text="'RNC: ' + rec.sender_rnc"></div>
                                    </td>
                                    <td class="p-2.5 font-mono text-emerald-400 font-bold" x-text="'RD$' + parseFloat(rec.total_amount).toFixed(2)"></td>
                                    <td class="p-2.5">
                                        <span :class="{
                                                'bg-amber-500/20 text-amber-300': rec.acecf_status === 'pending',
                                                'bg-emerald-500/20 text-emerald-300': rec.acecf_status === 'accepted',
                                                'bg-rose-500/20 text-rose-300': rec.acecf_status === 'rejected'
                                              }"
                                              class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                              x-text="rec.acecf_status === 'pending' ? 'Pendiente' : (rec.acecf_status === 'accepted' ? 'Aprobado' : 'Rechazado')"></span>
                                    </td>
                                    <td class="p-2.5 text-center space-x-1 whitespace-nowrap">
                                        <a :href="'../api/dgii_inbox.php?action=download_arecf&id=' + rec.id" target="_blank"
                                           class="inline-block bg-slate-700 hover:bg-slate-600 text-slate-200 px-2 py-1 rounded-lg text-[10px] font-semibold" title="Descargar Acuse ARECF">
                                            ARECF
                                        </a>
                                        <button x-show="rec.acecf_status === 'pending'" type="button" @click="sendCommercialDecision(rec, 'accepted')"
                                                class="bg-emerald-600 hover:bg-emerald-500 text-white px-2 py-1 rounded-lg text-[10px] font-semibold">
                                            Aprobar
                                        </button>
                                        <button x-show="rec.acecf_status === 'pending'" type="button" @click="sendCommercialDecision(rec, 'rejected')"
                                                class="bg-rose-600 hover:bg-rose-500 text-white px-2 py-1 rounded-lg text-[10px] font-semibold">
                                            Rechazar
                                        </button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="receivedEcfs.length === 0">
                                <td colspan="5" class="p-5 text-center text-slate-500">No hay comprobantes recibidos aún. Usa "Simular Recepción e-CF" para probar el flujo ARECF/ACECF.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- ==================== MÓDULO 8: MESAS & MENÚ QR (GEOCERCA GPS) ==================== -->
    <main x-show="currentUser && activeTab === 'qr_tables'" class="flex-1 flex flex-col p-4 sm:p-6 overflow-y-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-qrcode pos-theme-text"></i>
                    <span>Menú QR por Mesa y Validación de Ubicación (GPS)</span>
                </h2>
                <p class="text-xs text-slate-400">Cada mesa tiene su número y llave única. Los pedidos entran directo a Cocina identificados como 📱 QR.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="window.open('qr_print.php', '_blank')"
                        class="pos-active-pill text-xs font-extrabold px-4 py-2.5 rounded-xl shadow-lg flex items-center space-x-2">
                    <i class="fa-solid fa-print"></i><span>Imprimir Todas las Tarjetas QR</span>
                </button>
                <button type="button" @click="regenerateTableQr('all')"
                        class="bg-slate-900 hover:bg-rose-600 border border-slate-700 text-slate-200 hover:text-white text-xs font-bold px-3.5 py-2.5 rounded-xl transition-colors">
                    <i class="fa-solid fa-key mr-1"></i>Regenerar Todas las Llaves
                </button>
            </div>
        </div>

        <!-- Configuración General de Mesas, Túnel Cloudflare y Geocerca GPS -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-6 pos-panel rounded-2xl p-5 space-y-4 text-xs">
                <h3 class="font-bold text-white text-sm border-b border-slate-700 pb-2 flex items-center space-x-2">
                    <i class="fa-solid fa-chair text-orange-400"></i><span>1. Cantidad de Mesas y Dominio / Túnel</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-slate-400 font-semibold mb-1">Cantidad Total de Mesas (1 - 60)</label>
                        <input type="number" min="1" max="60" x-model.number="qrSettings.tables_count"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white font-bold font-mono focus:border-orange-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-slate-400 font-semibold mb-1">Estado del Menú QR</label>
                        <select x-model.number="qrSettings.qr_ordering_enabled"
                                class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white font-semibold focus:border-orange-500 focus:outline-none">
                            <option :value="1">✅ Activado (Recibiendo Pedidos)</option>
                            <option :value="0">⛔ Pausado Temporalmente</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-slate-400 font-semibold mb-1">URL Base de los QR (Dominio Cloudflare Tunnel o IP Local)</label>
                    <input type="text" x-model="qrSettings.qr_public_base_url"
                           placeholder="Ej: https://asados.tudominio.com/pos-system/public (vacío = usa IP actual)"
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white font-mono text-xs focus:border-orange-500 focus:outline-none">
                    <p class="text-[11px] text-slate-400 mt-1">Si conectas Cloudflare Tunnel, pega aquí tu dirección HTTPS para que los QR impresos funcionen con datos móviles 4G/5G.</p>
                </div>
            </div>

            <div class="lg:col-span-6 pos-panel rounded-2xl p-5 space-y-4 text-xs">
                <div class="flex justify-between items-center border-b border-slate-700 pb-2">
                    <h3 class="font-bold text-white text-sm flex items-center space-x-2">
                        <i class="fa-solid fa-location-crosshairs text-emerald-400"></i><span>2. Protección Anti-Pedidos Fuera del Local (GPS + Wi-Fi)</span>
                    </h3>
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" x-model="qrSettings.qr_geofence_enabled" class="rounded bg-slate-900 border-slate-600 text-emerald-500">
                        <span class="font-bold text-emerald-300">Activar Geocerca</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-slate-400 font-semibold mb-1">Latitud del Local</label>
                        <input type="text" x-model="qrSettings.qr_lat" placeholder="18.486058"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white font-mono focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-slate-400 font-semibold mb-1">Longitud del Local</label>
                        <input type="text" x-model="qrSettings.qr_lng" placeholder="-69.931212"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white font-mono focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-slate-400 font-semibold mb-1">Radio Permitido (metros)</label>
                        <input type="number" min="30" max="2000" x-model.number="qrSettings.qr_radius_meters"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-emerald-400 font-bold font-mono focus:border-emerald-500 focus:outline-none">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-900/70 border border-slate-700 p-2.5 rounded-xl">
                    <button type="button" @click="captureRestaurantGps()"
                            class="bg-emerald-600/20 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/40 px-3 py-1.5 rounded-xl font-bold transition-colors">
                        <i class="fa-solid fa-location-dot mr-1"></i>Capturar Ubicación GPS Actual
                    </button>
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="qrSettings.qr_local_public_ip" placeholder="IP pública Wi-Fi local (opcional)"
                               class="bg-slate-800 border border-slate-700 rounded-lg px-2.5 py-1.5 text-[11px] text-white font-mono w-44">
                        <button type="button" @click="detectPublicWifiIp()" class="bg-slate-700 hover:bg-slate-600 text-slate-200 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold" title="Detectar IP pública de este Wi-Fi">
                            Detectar IP Wi-Fi
                        </button>
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="button" @click="saveQrSettings()"
                            class="pos-active-pill font-extrabold px-5 py-2.5 rounded-xl shadow-lg transition-all">
                        <i class="fa-solid fa-floppy-disk mr-1.5"></i>Guardar Configuración QR
                    </button>
                </div>
            </div>
        </div>

        <!-- Tarjetas Individuales de QR por Mesa -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4">
            <template x-for="tbl in qrTablesList" :key="tbl.table_number">
                <div class="pos-card-surface relative overflow-hidden border border-slate-800 rounded-2xl p-4 flex flex-col items-center text-center space-y-3">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-orange-500 to-amber-400"></div>
                    <div class="flex items-center justify-between w-full pt-0.5">
                        <span class="pos-active-pill font-extrabold text-xs px-3 py-1 rounded-full" x-text="'MESA ' + tbl.table_number"></span>
                        <span class="text-[10px] font-bold"
                              :class="getActiveOrderForTable('Mesa ' + tbl.table_number) ? 'text-amber-300' : 'text-emerald-400'"
                              x-text="getActiveOrderForTable('Mesa ' + tbl.table_number) ? '🔥 Ocupada' : '● Libre'"></span>
                    </div>
                    <div class="bg-white p-2.5 rounded-2xl shadow-inner flex items-center justify-center min-h-[136px] min-w-[136px]"
                         x-html="renderQrSvg(getTableQrUrl(tbl))"></div>
                    <div class="grid grid-cols-3 gap-1.5 w-full text-[11px]">
                        <a :href="getTableQrUrl(tbl)" target="_blank"
                           class="bg-slate-700 hover:bg-emerald-600 text-slate-200 hover:text-white py-1.5 rounded-xl font-bold transition-colors flex items-center justify-center" title="Abrir menú de esta mesa">
                            <i class="fa-solid fa-up-right-from-square mr-1"></i>Abrir
                        </a>
                        <button type="button" @click="window.open('qr_print.php?mesa=' + tbl.table_number, '_blank')"
                                class="bg-slate-700 hover:bg-orange-600 text-slate-200 hover:text-white py-1.5 rounded-xl font-bold transition-colors" title="Imprimir solo esta mesa">
                            <i class="fa-solid fa-print mr-1"></i>QR
                        </button>
                        <button type="button" @click="regenerateTableQr(tbl.table_number)"
                                class="bg-slate-700 hover:bg-rose-600 text-slate-200 hover:text-white py-1.5 rounded-xl font-bold transition-colors" title="Invalidar QR actual y crear uno nuevo">
                            <i class="fa-solid fa-rotate"></i>
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </main>

    <!-- Modal Crear / Editar Usuario (CRUD) -->
    <div x-show="userModalOpen" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-white mb-2" x-text="userForm.id ? 'Editar Usuario' : 'Registrar Nuevo Usuario'"></h3>
            <p class="text-xs text-slate-400 mb-4">Configura la cuenta y el rol de acceso del usuario al sistema.</p>
            <form @submit.prevent="saveUser()" class="space-y-4 text-sm">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Nombre Completo</label>
                    <input type="text" x-model="userForm.name" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Correo Electrónico</label>
                    <input type="email" x-model="userForm.email" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1" x-text="userForm.id ? 'Contraseña (vacío = conservar)' : 'Contraseña *'"></label>
                        <input type="password" x-model="userForm.password" :required="!userForm.id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-orange-300 mb-1"><i class="fa-solid fa-table-cells mr-1"></i>PIN Rápido (4 dígitos)</label>
                        <input type="text" inputmode="numeric" maxlength="4" pattern="\d{4}" x-model="userForm.quick_pin" placeholder="Ej: 1234 (opcional)"
                               class="w-full bg-slate-900 border border-orange-500/40 rounded-xl px-3 py-2 text-orange-300 font-mono font-bold tracking-widest focus:border-orange-500 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Rol de Acceso</label>
                        <select x-model="userForm.role_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                            <template x-for="r in rolesList" :key="r.id">
                                <option :value="r.id" x-text="r.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Estado</label>
                        <select x-model="userForm.status" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white focus:border-indigo-500">
                            <option value="active">Activo</option>
                            <option value="inactive">Inactivo</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end space-x-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="userModalOpen = false" class="bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-xl font-semibold">Cancelar</button>
                    <button type="submit" class="pos-active-pill px-5 py-2 rounded-xl font-extrabold">Guardar Usuario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Advertencia Cambio de Modo DGII -->
    <div x-show="dgiiConfirmModalOpen" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <div class="text-center mb-4">
                <div :class="pendingDgiiStatus == 1 ? 'bg-indigo-500/20 text-indigo-400 border-indigo-500/30' : 'bg-amber-500/20 text-amber-400 border-amber-500/30'" class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-3 border">
                    <i :class="pendingDgiiStatus == 1 ? 'fa-solid fa-shield-halved' : 'fa-solid fa-triangle-exclamation'" class="text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-white">Advertencia de Modo Fiscal</h3>
                <p class="text-xs text-slate-400 mt-1" x-text="pendingDgiiStatus == 1 ? 'Vas a activar la Facturación Electrónica DGII (e-CF).' : 'Vas a cambiar al Modo Comercial (Sin DGII / Ticket Interno).'"></p>
            </div>

            <div class="bg-slate-900/80 rounded-2xl p-4 border border-slate-700 text-xs text-slate-300 space-y-2 mb-6">
                <template x-if="pendingDgiiStatus == 1">
                    <p>Al activar el modo DGII, las ventas generarán comprobantes fiscales electrónicos (e-CF 31/32) con CUFE y se sincronizarán con los servidores de la DGII.</p>
                </template>
                <template x-if="pendingDgiiStatus == 0">
                    <p>Al desactivar la DGII, el POS funcionará exclusivamente para <b>control interno de inventario y ventas</b> emitiendo tickets comerciales libres sin comprobante fiscal.</p>
                </template>
            </div>

            <div class="flex gap-3">
                <button type="button" @click="dgiiConfirmModalOpen = false" class="flex-1 bg-slate-700 hover:bg-slate-600 text-white font-semibold py-3 rounded-xl transition-colors text-sm">
                    Cancelar
                </button>
                <button type="button" @click="confirmToggleDgiiMode()" :class="pendingDgiiStatus == 1 ? 'bg-indigo-600 hover:bg-indigo-500' : 'bg-amber-600 hover:bg-amber-500'" class="flex-1 text-white font-semibold py-3 rounded-xl transition-colors text-sm shadow-lg">
                    Confirmar Cambio
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Confirmación de Cobro & Devuelta -->
    <div x-show="checkoutConfirmModalOpen" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <div class="text-center mb-4">
                <div class="w-14 h-14 bg-emerald-500/20 text-emerald-400 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-emerald-500/30">
                    <i class="fa-solid fa-cash-register text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-white">Confirmar Cobro</h3>
                <p class="text-xs text-slate-400">Verifica los datos de pago antes de procesar</p>
            </div>

            <div class="bg-slate-900/90 rounded-2xl p-4 border border-slate-700 space-y-3 mb-6">
                <div class="space-y-1 text-xs border-b border-slate-800 pb-2.5">
                    <div class="flex justify-between text-slate-400">
                        <span>Subtotal + ITBIS:</span>
                        <span class="font-mono" x-text="'RD$' + (subtotal + taxTotal).toFixed(2)"></span>
                    </div>
                    <label class="flex items-center justify-between cursor-pointer pt-1">
                        <span class="flex items-center space-x-2 text-slate-300">
                            <input type="checkbox" x-model="includeTip" @change="onTipToggleChange()" class="rounded border-slate-600 bg-slate-800 text-amber-500 focus:ring-amber-500">
                            <span>Propina Legal (10% s/base)</span>
                        </span>
                        <span class="font-mono font-semibold" :class="includeTip ? 'text-amber-400' : 'text-slate-500'" x-text="'RD$' + tipAmount.toFixed(2)"></span>
                    </label>
                </div>
                <div class="flex justify-between items-center text-sm border-b border-slate-800 pb-2">
                    <span class="text-slate-400">Total a Pagar:</span>
                    <span class="text-xl font-bold text-emerald-400 font-mono" x-text="'RD$' + total.toFixed(2)"></span>
                </div>
                <div class="flex justify-between items-center text-xs text-slate-300">
                    <span class="text-slate-400">Forma de Pago:</span>
                    <span class="uppercase font-bold text-indigo-400" x-text="paymentMethod"></span>
                </div>

                <!-- Campo Efectivo Recibido y Cambio (Solo si es pago en efectivo) -->
                <div x-show="paymentMethod === 'cash'" class="pt-2 space-y-3 border-t border-slate-800">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Efectivo Recibido (RD$)</label>
                        <input type="number" step="0.01" x-model.number="cashReceived" class="w-full bg-slate-800 border border-slate-600 rounded-xl px-3 py-2 text-white font-bold text-base focus:border-indigo-500">
                    </div>
                    <!-- Botones de billetes rápidos -->
                    <div class="flex gap-2">
                        <button type="button" @click="cashReceived = total" class="bg-slate-800 hover:bg-slate-700 text-xs px-2.5 py-1 rounded-lg border border-slate-700">Exacto</button>
                        <button type="button" @click="cashReceived = 500" class="bg-slate-800 hover:bg-slate-700 text-xs px-2.5 py-1 rounded-lg border border-slate-700">RD$500</button>
                        <button type="button" @click="cashReceived = 1000" class="bg-slate-800 hover:bg-slate-700 text-xs px-2.5 py-1 rounded-lg border border-slate-700">RD$1000</button>
                        <button type="button" @click="cashReceived = 2000" class="bg-slate-800 hover:bg-slate-700 text-xs px-2.5 py-1 rounded-lg border border-slate-700">RD$2000</button>
                    </div>
                    <div class="bg-slate-800 p-3 rounded-xl flex justify-between items-center border border-slate-700">
                        <span class="text-xs text-slate-300 font-semibold uppercase">Devuelta / Cambio:</span>
                        <span class="text-lg font-bold font-mono" :class="cashChange >= 0 ? 'text-emerald-400' : 'text-rose-400'" x-text="'RD$' + cashChange.toFixed(2)"></span>
                    </div>
                </div>

                <!-- Desglose Pago Mixto (Varios métodos a la vez) -->
                <div x-show="paymentMethod === 'mixed'" class="pt-2 space-y-2.5 border-t border-slate-800">
                    <p class="text-[11px] text-slate-400">Ingresa el monto por cada forma de pago utilizada:</p>
                    <div class="grid grid-cols-1 gap-2 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="w-24 text-slate-300 font-semibold"><i class="fa-solid fa-money-bill-wave text-emerald-400 mr-1"></i>Efectivo</span>
                            <input type="number" step="0.01" min="0" x-model.number="mixedPayments.cash" class="flex-1 bg-slate-800 border border-slate-600 rounded-xl px-3 py-1.5 text-white font-mono focus:border-indigo-500">
                            <button type="button" @click="fillRemainingMixed('cash')" class="bg-slate-800 hover:bg-indigo-600 text-indigo-400 hover:text-white px-2.5 py-1.5 rounded-lg border border-slate-700 text-[10px] font-semibold">Restante</button>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-24 text-slate-300 font-semibold"><i class="fa-solid fa-credit-card text-indigo-400 mr-1"></i>Tarjeta</span>
                            <input type="number" step="0.01" min="0" x-model.number="mixedPayments.card" class="flex-1 bg-slate-800 border border-slate-600 rounded-xl px-3 py-1.5 text-white font-mono focus:border-indigo-500">
                            <button type="button" @click="fillRemainingMixed('card')" class="bg-slate-800 hover:bg-indigo-600 text-indigo-400 hover:text-white px-2.5 py-1.5 rounded-lg border border-slate-700 text-[10px] font-semibold">Restante</button>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-24 text-slate-300 font-semibold"><i class="fa-solid fa-mobile-screen text-sky-400 mr-1"></i>Transfer.</span>
                            <input type="number" step="0.01" min="0" x-model.number="mixedPayments.transfer" class="flex-1 bg-slate-800 border border-slate-600 rounded-xl px-3 py-1.5 text-white font-mono focus:border-indigo-500">
                            <button type="button" @click="fillRemainingMixed('transfer')" class="bg-slate-800 hover:bg-indigo-600 text-indigo-400 hover:text-white px-2.5 py-1.5 rounded-lg border border-slate-700 text-[10px] font-semibold">Restante</button>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-24 text-slate-300 font-semibold"><i class="fa-solid fa-file-invoice text-amber-400 mr-1"></i>Crédito</span>
                            <input type="number" step="0.01" min="0" x-model.number="mixedPayments.credit" class="flex-1 bg-slate-800 border border-slate-600 rounded-xl px-3 py-1.5 text-white font-mono focus:border-indigo-500">
                            <button type="button" @click="fillRemainingMixed('credit')" class="bg-slate-800 hover:bg-indigo-600 text-indigo-400 hover:text-white px-2.5 py-1.5 rounded-lg border border-slate-700 text-[10px] font-semibold">Restante</button>
                        </div>
                    </div>
                    <div class="bg-slate-800 p-2.5 rounded-xl border border-slate-700 space-y-1 text-xs">
                        <div class="flex justify-between"><span class="text-slate-400">Total Ingresado:</span><span class="font-bold font-mono text-white" x-text="'RD$' + mixedPaymentsTotal.toFixed(2)"></span></div>
                        <div class="flex justify-between" x-show="mixedPaymentsTotal + 0.01 < total">
                            <span class="text-rose-400 font-semibold">Falta por cubrir:</span>
                            <span class="font-bold font-mono text-rose-400" x-text="'RD$' + Math.max(0, total - mixedPaymentsTotal).toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between" x-show="mixedPaymentsTotal > total + 0.01">
                            <span class="text-emerald-400 font-semibold">Devuelta en efectivo:</span>
                            <span class="font-bold font-mono text-emerald-400" x-text="'RD$' + (mixedPaymentsTotal - total).toFixed(2)"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex gap-3">
                <button type="button" @click="checkoutConfirmModalOpen = false" class="flex-1 bg-slate-700 hover:bg-slate-600 text-white font-semibold py-3 rounded-xl transition-colors text-sm">
                    Cancelar
                </button>
                <button type="button" @click="confirmCheckout()" :disabled="loading || (paymentMethod === 'mixed' && (mixedPaymentsTotal + 0.01) < total)" class="flex-1 bg-emerald-600 hover:bg-emerald-500 disabled:bg-slate-700 disabled:text-slate-500 text-white font-semibold py-3 rounded-xl transition-colors text-sm shadow-lg shadow-emerald-600/30">
                    <span x-show="!loading"><i class="fa-solid fa-check mr-1"></i> Confirmar & Imprimir</span>
                    <span x-show="loading"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Procesando...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Abrir Caja -->
    <div x-show="openCashModalOpen" x-transition class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <div class="text-center mb-4">
                <div class="w-14 h-14 bg-emerald-500/20 text-emerald-400 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-emerald-500/30">
                    <i class="fa-solid fa-lock-open text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-white">Apertura de Caja</h3>
                <p class="text-xs text-slate-400">Indica el fondo inicial de efectivo en gaveta</p>
            </div>
            <form @submit.prevent="submitOpenCash()" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Fondo Inicial (RD$)</label>
                    <input type="number" step="0.01" min="0" x-model.number="openCashAmount" required
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white font-bold font-mono text-lg focus:border-emerald-500 focus:outline-none">
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="openCashAmount = 0" class="flex-1 bg-slate-900 hover:bg-slate-700 border border-slate-700 text-xs py-2 rounded-xl text-slate-300">RD$0</button>
                    <button type="button" @click="openCashAmount = 2000" class="flex-1 bg-slate-900 hover:bg-slate-700 border border-slate-700 text-xs py-2 rounded-xl text-slate-300">RD$2,000</button>
                    <button type="button" @click="openCashAmount = 5000" class="flex-1 bg-slate-900 hover:bg-slate-700 border border-slate-700 text-xs py-2 rounded-xl text-slate-300">RD$5,000</button>
                    <button type="button" @click="openCashAmount = 10000" class="flex-1 bg-slate-900 hover:bg-slate-700 border border-slate-700 text-xs py-2 rounded-xl text-slate-300">RD$10,000</button>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" @click="openCashModalOpen = false" class="flex-1 bg-slate-700 hover:bg-slate-600 text-white font-semibold py-3 rounded-xl text-sm">Cancelar</button>
                    <button type="submit" class="flex-1 bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-3 rounded-xl text-sm shadow-lg">Abrir Turno</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Movimiento de Caja Chica (Ingreso / Retiro) -->
    <div x-show="cashMovementModalOpen" x-transition class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-white mb-1" x-text="cashMovementForm.type === 'in' ? 'Registrar Ingreso de Efectivo' : 'Registrar Retiro / Gasto de Caja'"></h3>
            <p class="text-xs text-slate-400 mb-4">Este movimiento afecta el efectivo esperado en gaveta para el cuadre del turno.</p>
            <form @submit.prevent="submitCashMovement()" class="space-y-4 text-sm">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Monto (RD$) *</label>
                    <input type="number" step="0.01" min="0.01" x-model.number="cashMovementForm.amount" required placeholder="0.00"
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white font-bold font-mono focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Motivo / Descripción *</label>
                    <input type="text" x-model="cashMovementForm.reason" required placeholder="Ej: Compra de hielo, pago delivery, sencillo..."
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" @click="cashMovementModalOpen = false" class="flex-1 bg-slate-700 hover:bg-slate-600 text-white font-semibold py-2.5 rounded-xl">Cancelar</button>
                    <button type="submit" :class="cashMovementForm.type === 'in' ? 'bg-emerald-600 hover:bg-emerald-500' : 'bg-amber-600 hover:bg-amber-500'" class="flex-1 text-white font-bold py-2.5 rounded-xl shadow">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Cerrar Caja & Arqueo por Denominación -->
    <div x-show="closeCashModalOpen" x-transition class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-2xl w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4 border-b border-slate-700 pb-3">
                <div>
                    <h3 class="text-lg font-bold text-white"><i class="fa-solid fa-calculator text-rose-400 mr-2"></i>Cierre de Caja y Arqueo de Gaveta</h3>
                    <p class="text-xs text-slate-400">Cuenta los billetes/monedas o ingresa el total contado directamente.</p>
                </div>
                <button type="button" @click="closeCashModalOpen = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <!-- Conteo por denominación -->
                <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-3 space-y-2 max-h-72 overflow-y-auto">
                    <div class="flex justify-between items-center text-[11px] text-slate-400 uppercase font-bold pb-1 border-b border-slate-800">
                        <span>Denominación</span>
                        <span>Cantidad</span>
                    </div>
                    <template x-for="d in denominations" :key="d.value">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="text-slate-300" x-text="d.label"></span>
                            <div class="flex items-center space-x-2">
                                <input type="number" min="0" x-model.number="d.count" @input="closingCashAmount = totalDenominations"
                                       class="w-16 bg-slate-800 border border-slate-700 rounded-lg px-2 py-1 text-center text-white font-mono">
                                <span class="w-20 text-right font-mono text-emerald-400" x-text="'RD$' + (d.value * (parseInt(d.count) || 0)).toFixed(0)"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Resumen Arqueo -->
                <div class="bg-slate-900/90 border border-slate-700 rounded-2xl p-4 flex flex-col justify-between space-y-4">
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between"><span class="text-slate-400">Efectivo Esperado:</span><span class="font-bold font-mono text-white" x-text="'RD$' + parseFloat(cashStatus.expected_cash || 0).toFixed(2)"></span></div>
                        <div>
                            <label class="block text-slate-400 mb-1 font-semibold">Efectivo Contado en Gaveta (RD$)</label>
                            <input type="number" step="0.01" min="0" x-model.number="closingCashAmount"
                                   class="w-full bg-slate-800 border border-slate-600 rounded-xl px-3 py-2.5 text-emerald-400 font-bold font-mono text-lg focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div class="border-t border-slate-800 pt-2.5 flex justify-between items-center text-sm font-bold">
                            <span class="text-slate-300">Diferencia:</span>
                            <span class="font-mono"
                                  :class="(closingCashAmount - parseFloat(cashStatus.expected_cash || 0)) >= 0 ? 'text-emerald-400' : 'text-rose-400'"
                                  x-text="((closingCashAmount - parseFloat(cashStatus.expected_cash || 0)) >= 0 ? '+' : '') + 'RD$' + (closingCashAmount - parseFloat(cashStatus.expected_cash || 0)).toFixed(2)"></span>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="closeCashModalOpen = false" class="flex-1 bg-slate-700 hover:bg-slate-600 text-white font-semibold py-2.5 rounded-xl text-xs">Cancelar</button>
                        <button type="button" @click="submitCloseCash()" class="flex-1 bg-rose-600 hover:bg-rose-500 text-white font-bold py-2.5 rounded-xl text-xs shadow-lg">Confirmar Cierre</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Reporte de Cuadre de Caja (Cierre de Turno) -->
    <div x-show="cashReportModalOpen" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <div class="text-center mb-4">
                <div class="w-14 h-14 bg-indigo-500/20 text-indigo-400 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-indigo-500/30">
                    <i class="fa-solid fa-vault text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-white">Reporte de Cuadre de Caja</h3>
                <p class="text-xs text-slate-400">Resumen oficial de cierre de turno</p>
            </div>

            <div class="bg-slate-900/90 rounded-2xl p-4 border border-slate-700 space-y-2 text-xs font-mono mb-6">
                <div class="flex justify-between"><span class="text-slate-400">Fondo Inicial:</span><span class="text-white font-bold" x-text="'RD$' + parseFloat(lastCashReport.opening_amount || 0).toFixed(2)"></span></div>
                <div class="flex justify-between"><span class="text-slate-400">Ventas Efectivo:</span><span class="text-emerald-400 font-bold" x-text="'RD$' + parseFloat(lastCashReport.cash_total || 0).toFixed(2)"></span></div>
                <div class="flex justify-between"><span class="text-slate-400">Ventas Tarjeta:</span><span class="text-indigo-400 font-bold" x-text="'RD$' + parseFloat(lastCashReport.card_total || 0).toFixed(2)"></span></div>
                <div class="flex justify-between"><span class="text-slate-400">Ventas Transfer.:</span><span class="text-indigo-400 font-bold" x-text="'RD$' + parseFloat(lastCashReport.transfer_total || 0).toFixed(2)"></span></div>
                <div class="border-t border-slate-800 pt-2 flex justify-between"><span class="text-slate-400">Efectivo Esperado:</span><span class="text-white font-bold" x-text="'RD$' + parseFloat(lastCashReport.expected_cash || 0).toFixed(2)"></span></div>
                <div class="flex justify-between"><span class="text-slate-400">Efectivo Contado:</span><span class="text-emerald-400 font-bold" x-text="'RD$' + parseFloat(lastCashReport.closing_amount || 0).toFixed(2)"></span></div>
                <div class="border-t border-slate-800 pt-2 flex justify-between font-bold text-sm">
                    <span class="text-slate-300">Diferencia:</span>
                    <span :class="lastCashReport.difference >= 0 ? 'text-emerald-400' : 'text-rose-400'" x-text="(lastCashReport.difference >= 0 ? '+' : '') + 'RD$' + parseFloat(lastCashReport.difference || 0).toFixed(2)"></span>
                </div>
            </div>

            <div class="flex gap-3">
                <button @click="printCashReport()" class="flex-1 bg-slate-700 hover:bg-slate-600 text-white font-semibold py-3 rounded-xl transition-colors text-sm">
                    <i class="fa-solid fa-print mr-2"></i> Imprimir Arqueo
                </button>
                <button @click="cashReportModalOpen = false" class="flex-1 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold py-3 rounded-xl transition-colors text-sm shadow-lg">
                    Aceptar
                </button>
            </div>
        </div>
    </div>

    <!-- Plantilla Oculta para Impresión Térmica de Cuadre de Caja -->
    <div id="cash-report-receipt" class="hidden font-sans text-black bg-white p-2 w-[80mm] mx-auto text-xs leading-tight">
        <div class="text-center mb-3">
            <h2 class="font-bold text-sm uppercase" x-text="business.business_name || 'Comercial Pro'"></h2>
            <p>RNC: <span x-text="business.rnc || '130999991'"></span></p>
            <p class="font-bold mt-1">REPORTE DE CUADRE DE CAJA</p>
            <p>Cierre de Turno</p>
        </div>

        <div class="border-t border-b border-black py-1 my-2 text-[11px] space-y-0.5">
            <p><strong>Fecha/Hora:</strong> <span x-text="lastCashReport.closed_at || new Date().toLocaleString()"></span></p>
            <p><strong>Cajero:</strong> <span x-text="currentUser?.name || 'Administrador'"></span></p>
        </div>

        <div class="space-y-1 text-[11px] my-2 border-b border-black pb-2">
            <div class="flex justify-between"><span>Fondo Inicial:</span><span x-text="'RD$' + parseFloat(lastCashReport.opening_amount || 0).toFixed(2)"></span></div>
            <div class="flex justify-between"><span>Ventas Efectivo:</span><span x-text="'RD$' + parseFloat(lastCashReport.cash_total || 0).toFixed(2)"></span></div>
            <div class="flex justify-between"><span>Ventas Tarjeta:</span><span x-text="'RD$' + parseFloat(lastCashReport.card_total || 0).toFixed(2)"></span></div>
            <div class="flex justify-between"><span>Ventas Transfer.:</span><span x-text="'RD$' + parseFloat(lastCashReport.transfer_total || 0).toFixed(2)"></span></div>
            <div class="flex justify-between"><span>Ventas Crédito:</span><span x-text="'RD$' + parseFloat(lastCashReport.credit_total || 0).toFixed(2)"></span></div>
        </div>

        <div class="border-t border-black pt-1 space-y-1 text-[11px] font-bold">
            <div class="flex justify-between"><span>Efectivo Esperado:</span><span x-text="'RD$' + parseFloat(lastCashReport.expected_cash || 0).toFixed(2)"></span></div>
            <div class="flex justify-between"><span>Efectivo Contado:</span><span x-text="'RD$' + parseFloat(lastCashReport.closing_amount || 0).toFixed(2)"></span></div>
            <div class="flex justify-between text-sm border-t border-black pt-1">
                <span>DIFERENCIA:</span>
                <span x-text="(lastCashReport.difference >= 0 ? 'Sobrante ' : 'Faltante ') + 'RD$' + parseFloat(lastCashReport.difference || 0).toFixed(2)"></span>
            </div>
        </div>

        <div class="border-t border-dashed border-black pt-2 mt-3 text-center text-[10px]">
            <p>Firma de Cuadre: _______________________</p>
            <p class="mt-2">¡Cierre de Turno Exitoso!</p>
            <p class="text-[9px] text-gray-500 mt-2">Powered by POS Pro Comercial RD</p>
        </div>
    </div>

    <!-- Modal Crear / Editar Producto (Inventario) -->
    <div x-show="productModalOpen" x-transition class="fixed inset-0 bg-black/75 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-2xl w-full p-6 max-h-[90vh] overflow-y-auto">
            <h3 class="text-lg font-extrabold text-white mb-2" x-text="productForm.id ? 'Editar Producto / Plato' : 'Registrar Nuevo Producto / Plato'"></h3>
            <p class="text-xs text-slate-400 mb-4">Completa los datos del plato, bebida o insumo. Los campos marcados con * son obligatorios.</p>
            <form @submit.prevent="saveProduct()" class="space-y-4 text-sm">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1"><i class="fa-solid fa-barcode pos-theme-text mr-1"></i> Código / SKU *</label>
                    <input type="text" x-model="productForm.barcode" @change="checkExistingBarcode()" @keydown.enter.prevent="checkExistingBarcode()" required placeholder="Escanea código de barras o escribe código interno (ej: ASD-001)"
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-orange-500 focus:outline-none font-mono">
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Nombre del Plato o Producto *</label>
                        <input type="text" x-model="productForm.name" required placeholder="Ej: Churrasco Angus 12oz / Cerveza Presidente"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-orange-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Tipo de Ítem</label>
                        <select x-model="productForm.product_type" :disabled="!!productForm.is_ingredient"
                                class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-orange-500 focus:outline-none disabled:opacity-60">
                            <option value="standard">📦 Estándar (Controla Stock)</option>
                            <option value="prepared">🔥 Plato / Cocina (Carta Libre)</option>
                            <option value="service">🛎️ Servicio</option>
                        </select>
                    </div>
                </div>
                <label class="flex items-center space-x-2.5 bg-slate-900/80 border border-slate-700 rounded-xl px-3.5 py-2.5 cursor-pointer hover:border-purple-500/50 transition-colors">
                    <input type="checkbox" x-model="productForm.is_ingredient" @change="if(productForm.is_ingredient){ productForm.product_type = 'standard'; if(!productForm.sale_price) productForm.sale_price = 0; }"
                           class="rounded border-slate-600 bg-slate-800 text-purple-500 focus:ring-purple-500">
                    <span class="text-xs text-slate-200">
                        <strong class="text-purple-300">Es insumo / materia prima:</strong> lleva stock propio y <u>no aparece</u> en el menú de venta.
                    </span>
                </label>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="block text-xs font-medium text-slate-400">Categoría</label>
                            <button type="button" @click="openQuickCategoryModal()" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold flex items-center space-x-1">
                                <i class="fa-solid fa-plus text-[10px]"></i><span>Nueva Categoría</span>
                            </button>
                        </div>
                        <select x-model="productForm.category_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                            <option value="">Sin Categoría</option>
                            <template x-for="cat in categoriesList" :key="cat.id">
                                <option :value="cat.id" x-text="cat.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Impuesto (ITBIS DGII)</label>
                        <select x-model="productForm.tax_rate" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                            <option value="18.00">18% - ITBIS General</option>
                            <option value="16.00">16% - ITBIS Reducido</option>
                            <option value="0.00">0% - Exento de ITBIS</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Precio Costo (RD$)</label>
                        <input type="number" step="0.01" x-model="productForm.cost_price" placeholder="0.00"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1" x-text="productForm.is_ingredient ? 'Precio Venta (Opcional / 0 si es solo insumo)' : 'Precio Venta (RD$, ITBIS incluido) *'"></label>
                        <input type="number" step="0.01" x-model="productForm.sale_price" :required="!productForm.is_ingredient" placeholder="0.00"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-emerald-400 font-bold focus:border-indigo-500 focus:outline-none">
                        <p x-show="!productForm.is_ingredient && parseFloat(productForm.sale_price || 0) > 0" class="text-[10px] text-slate-400 mt-1"
                           x-text="(() => { const p = parseFloat(productForm.sale_price || 0); const r = parseFloat(productForm.tax_rate || 0); const b = r > 0 ? p / (1 + r/100) : p; const t = p - b; return 'Base: RD$' + b.toFixed(2) + ' + ITBIS: RD$' + t.toFixed(2); })()"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Precio Mayoreo (RD$)</label>
                        <input type="number" step="0.01" x-model="productForm.wholesale_price" placeholder="Opcional"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3" x-show="productForm.product_type === 'standard'">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1" x-text="productForm.id ? 'Stock Actual (solo lectura)' : 'Stock Inicial'"></label>
                        <input type="number" x-model="productForm.stock" x-ref="productStockInput" placeholder="0"
                               :disabled="!!productForm.id"
                               :class="productForm.id ? 'opacity-50 cursor-not-allowed' : ''"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none font-mono">
                        <p x-show="productForm.id" class="text-[10px] text-amber-400 mt-1 flex items-center justify-between gap-2">
                            <span><i class="fa-solid fa-triangle-exclamation mr-1"></i>El stock se modifica desde Kardex</span>
                            <button type="button" @click="const p = {...productForm}; productModalOpen = false; openStockMovementModal(p);"
                                    class="text-emerald-300 hover:text-emerald-200 underline font-bold">+ Dar Entrada / Ajustar</button>
                        </p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Stock Mínimo (Alerta)</label>
                        <input type="number" x-model="productForm.min_stock" placeholder="5"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Unidad Compra</label>
                        <input type="text" x-model="productForm.purchase_unit" placeholder="Paquete"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Unidad Venta</label>
                        <input type="text" x-model="productForm.sale_unit" placeholder="Unidad"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Factor Conversión</label>
                        <input type="number" step="0.0001" x-model="productForm.conversion_factor" placeholder="1.0000"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none font-mono">
                    </div>
                </div>
                <!-- Receta / Insumos que descuenta al vender -->
                <div x-show="!productForm.is_ingredient" class="bg-slate-900/70 border border-slate-700 rounded-2xl p-3.5 space-y-2.5">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-bold text-sky-300"><i class="fa-solid fa-cubes-stacked mr-1"></i>Receta / Insumos que descuenta al vender</span>
                        <span class="text-[10px] text-slate-400">Opcional (ej. 1 porción de carne o insumo por plato)</span>
                    </div>
                    <div class="flex gap-2">
                        <select x-model="recipeDraft.ingredient_id" class="flex-1 bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:border-orange-500 focus:outline-none">
                            <option value="">Selecciona un insumo registrado...</option>
                            <template x-for="ing in availableIngredients" :key="ing.id">
                                <option :value="ing.id" x-text="ing.name + ' (Stock: ' + ing.stock + ' ' + (ing.sale_unit || '') + ')'"></option>
                            </template>
                        </select>
                        <input type="number" step="1" min="1" x-model.number="recipeDraft.quantity" placeholder="Cant."
                               class="w-20 bg-slate-800 border border-slate-700 rounded-xl px-2.5 py-2 text-xs text-center text-white font-mono focus:border-indigo-500 focus:outline-none">
                        <button type="button" @click="addRecipeIngredient()" class="bg-sky-600 hover:bg-sky-500 text-white px-3 py-2 rounded-xl text-xs font-semibold">
                            <i class="fa-solid fa-plus"></i> Agregar
                        </button>
                    </div>
                    <div x-show="(productForm.recipes || []).length > 0" class="space-y-1.5 pt-1">
                        <template x-for="(rec, rIdx) in (productForm.recipes || [])" :key="rec.ingredient_id">
                            <div class="flex justify-between items-center bg-slate-800/90 border border-slate-700 rounded-xl px-3 py-1.5 text-xs">
                                <span class="text-slate-200">
                                    <strong class="text-sky-400 font-mono" x-text="parseFloat(rec.quantity) + 'x'"></strong>
                                    <span x-text="rec.ingredient_name"></span>
                                </span>
                                <button type="button" @click="removeRecipeIngredient(rIdx)" class="text-rose-400 hover:text-rose-300 px-1.5">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="flex justify-end space-x-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="productModalOpen = false" class="bg-slate-800 hover:bg-slate-700 text-white px-4 py-2.5 rounded-xl transition-colors font-semibold">Cancelar</button>
                    <button type="submit" class="pos-active-pill px-5 py-2.5 rounded-xl font-extrabold shadow-lg transition-all">
                        <i class="fa-solid fa-floppy-disk mr-1"></i> <span x-text="productForm.id ? 'Actualizar Producto' : 'Guardar Producto'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Entrada / Ajuste de Stock (Kardex) -->
    <div x-show="stockMovementModalOpen" x-transition class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-white mb-1 flex items-center space-x-2">
                <i class="fa-solid fa-boxes-packing text-emerald-400"></i>
                <span>Movimiento de Stock (Kardex)</span>
            </h3>
            <p class="text-xs text-slate-400 mb-4">
                Producto: <strong class="text-white" x-text="stockMovementForm.product_name"></strong>
                · Stock actual: <strong class="text-emerald-400 font-mono" x-text="stockMovementForm.current_stock"></strong>
            </p>
            <form @submit.prevent="submitStockMovement()" class="space-y-4 text-sm">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Tipo de Movimiento</label>
                    <select x-model="stockMovementForm.type" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-emerald-500 focus:outline-none">
                        <option value="in">Entrada / Compra (+ sumar al stock)</option>
                        <option value="out">Salida / Merma (- restar del stock)</option>
                        <option value="adjustment">Ajuste Directo (= fijar stock exacto)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1" x-text="stockMovementForm.type === 'adjustment' ? 'Nuevo Stock Exacto *' : 'Cantidad *'"></label>
                    <input type="number" min="1" step="1" required x-model.number="stockMovementForm.quantity"
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-emerald-400 font-bold text-base font-mono focus:border-emerald-500 focus:outline-none">
                    <p class="text-[11px] text-slate-400 mt-1">
                        Stock resultante:
                        <strong class="text-white font-mono"
                                x-text="stockMovementForm.type === 'in'
                                    ? (parseInt(stockMovementForm.current_stock || 0) + parseInt(stockMovementForm.quantity || 0))
                                    : (stockMovementForm.type === 'out'
                                        ? Math.max(0, parseInt(stockMovementForm.current_stock || 0) - parseInt(stockMovementForm.quantity || 0))
                                        : parseInt(stockMovementForm.quantity || 0))"></strong>
                    </p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Motivo / Nota</label>
                    <input type="text" x-model="stockMovementForm.reason" placeholder="Ej: Compra diaria de masas, reposición..."
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-emerald-500 focus:outline-none">
                </div>
                <div class="flex justify-end space-x-3 pt-2 border-t border-slate-700">
                    <button type="button" @click="stockMovementModalOpen = false" class="bg-slate-700 hover:bg-slate-600 text-white px-4 py-2.5 rounded-xl text-sm">Cancelar</button>
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 text-white px-5 py-2.5 rounded-xl font-bold text-sm shadow-lg">
                        <i class="fa-solid fa-check mr-1"></i> Aplicar Movimiento
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Crear Categoría Rápida -->
    <div x-show="quickCategoryModalOpen" x-transition class="fixed inset-0 bg-black/70 backdrop-blur-sm z-[60] flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-sm w-full p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-white mb-2">Nueva Categoría</h3>
            <p class="text-xs text-slate-400 mb-4">Crea una categoría rápida para asignarla al producto.</p>
            <form @submit.prevent="saveQuickCategory()" class="space-y-4 text-sm">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Nombre de la Categoría *</label>
                    <input type="text" x-model="quickCategoryForm.name" required placeholder="Ej: Bebidas, Lácteos, Limpieza..."
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Descripción (Opcional)</label>
                    <input type="text" x-model="quickCategoryForm.description" placeholder="Breve descripción"
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div class="flex justify-end space-x-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="quickCategoryModalOpen = false" class="bg-slate-800 hover:bg-slate-700 text-white px-4 py-2.5 rounded-xl transition-colors font-semibold">Cancelar</button>
                    <button type="submit" class="pos-active-pill px-5 py-2.5 rounded-xl font-extrabold">Crear Categoría</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Crear / Editar Cliente Rápido -->
    <div x-show="quickCustomerModalOpen" x-transition class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="pos-modal rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-white mb-2" x-text="quickCustomerForm.id ? 'Editar Cliente' : 'Registrar Nuevo Cliente'"></h3>
            <p class="text-xs text-slate-400 mb-4">Datos del receptor fiscal para comprobantes e-CF / DGII.</p>
            <form @submit.prevent="saveQuickCustomer()" class="space-y-4 text-sm">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Razón Social / Nombre *</label>
                    <input type="text" x-model="quickCustomerForm.business_name" required placeholder="Ej: Colmado Don Pepe SRL"
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">RNC / Cédula *</label>
                        <input type="text" x-model="quickCustomerForm.rnc_cedula" required placeholder="130999991"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Tipo</label>
                        <select x-model="quickCustomerForm.type" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                            <option value="rnc">RNC (Empresa)</option>
                            <option value="cedula">Cédula (Persona)</option>
                            <option value="extranjero">Extranjero</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Teléfono</label>
                        <input type="text" x-model="quickCustomerForm.phone" placeholder="809-555-1234"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Límite Crédito (RD$)</label>
                        <input type="number" step="0.01" x-model="quickCustomerForm.credit_limit" placeholder="0.00"
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Dirección</label>
                    <input type="text" x-model="quickCustomerForm.address" placeholder="Dirección del cliente"
                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div class="flex justify-end space-x-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="quickCustomerModalOpen = false" class="bg-slate-800 hover:bg-slate-700 text-white px-4 py-2.5 rounded-xl transition-colors font-semibold">Cancelar</button>
                    <button type="submit" class="pos-active-pill px-5 py-2.5 rounded-xl font-extrabold">
                        <i class="fa-solid fa-floppy-disk mr-1"></i> <span x-text="quickCustomerForm.id ? 'Actualizar Cliente' : 'Guardar Cliente'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script de Lógica Alpine.js -->
    <script>
        function posApp() {
            return {
                currentDate: new Date().toLocaleDateString('es-ES', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }),
                activeTab: 'pos',
                posTheme: 'ember',
                business: { id: 1, business_name: 'Comercial Pro', dgii_enabled: 0 },
                currentUser: null,
                loginForm: { email: 'admin@pos.do', password: 'password' },
                loginError: '',
                scanNotification: '',

                cyclePosTheme() {
                    const order = ['ember', 'sapphire', 'emerald'];
                    const next = order[(order.indexOf(this.posTheme) + 1) % order.length];
                    this.posTheme = next;
                    try { localStorage.setItem('pos_ui_theme', next); } catch (e) {}
                },

                getCartProductQty(productId) {
                    const found = (this.cart || []).find(i => i.id == productId);
                    return found ? parseFloat(found.quantity || 0) : 0;
                },

                getCategoryMeta(catName) {
                    const c = (catName || '').toLowerCase();
                    if (/corte|asado|parrilla|carne|res|cerdo|churrasco|costilla|pollo|bistec|ribeye|pica/.test(c)) {
                        return {
                            icon: 'fa-fire-flame-curved',
                            iconColor: 'text-orange-400',
                            bar: 'from-orange-500 via-amber-500 to-red-500',
                            badge: 'bg-orange-500/15 text-orange-300 border-orange-500/35',
                            hoverBorder: 'hover:border-orange-500/60',
                            btnHover: 'group-hover:bg-orange-500 group-hover:text-white group-hover:border-orange-400'
                        };
                    }
                    if (/cerveza|licor|trago|vino|bar|coctel|ron|whisky/.test(c)) {
                        return {
                            icon: 'fa-beer-mug-empty',
                            iconColor: 'text-amber-400',
                            bar: 'from-amber-400 via-yellow-500 to-orange-400',
                            badge: 'bg-amber-500/15 text-amber-300 border-amber-500/35',
                            hoverBorder: 'hover:border-amber-400/60',
                            btnHover: 'group-hover:bg-amber-500 group-hover:text-slate-950 group-hover:border-amber-300'
                        };
                    }
                    if (/agua/.test(c)) {
                        return {
                            icon: 'fa-droplet',
                            iconColor: 'text-cyan-400',
                            bar: 'from-cyan-400 via-sky-500 to-blue-500',
                            badge: 'bg-cyan-500/15 text-cyan-300 border-cyan-500/35',
                            hoverBorder: 'hover:border-cyan-400/60',
                            btnHover: 'group-hover:bg-cyan-500 group-hover:text-slate-950 group-hover:border-cyan-300'
                        };
                    }
                    if (/jugo|natural|batida|fruta|limonada/.test(c)) {
                        return {
                            icon: 'fa-lemon',
                            iconColor: 'text-emerald-400',
                            bar: 'from-emerald-400 via-lime-500 to-teal-500',
                            badge: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/35',
                            hoverBorder: 'hover:border-emerald-400/60',
                            btnHover: 'group-hover:bg-emerald-500 group-hover:text-slate-950 group-hover:border-emerald-300'
                        };
                    }
                    if (/bebida|refresco|soda|gaseosa/.test(c)) {
                        return {
                            icon: 'fa-glass-water',
                            iconColor: 'text-sky-400',
                            bar: 'from-sky-400 via-blue-500 to-indigo-500',
                            badge: 'bg-sky-500/15 text-sky-300 border-sky-500/35',
                            hoverBorder: 'hover:border-sky-400/60',
                            btnHover: 'group-hover:bg-sky-500 group-hover:text-white group-hover:border-sky-300'
                        };
                    }
                    if (/postre|dulce|helado|brownie|flan|leches|pastel/.test(c)) {
                        return {
                            icon: 'fa-ice-cream',
                            iconColor: 'text-pink-400',
                            bar: 'from-pink-500 via-rose-500 to-fuchsia-500',
                            badge: 'bg-pink-500/15 text-pink-300 border-pink-500/35',
                            hoverBorder: 'hover:border-pink-400/60',
                            btnHover: 'group-hover:bg-pink-500 group-hover:text-white group-hover:border-pink-300'
                        };
                    }
                    if (/guarnici|acompa|entrada|picadera|ensalada|tostone|yuca|papa/.test(c)) {
                        return {
                            icon: 'fa-bowl-food',
                            iconColor: 'text-violet-400',
                            bar: 'from-violet-500 via-purple-500 to-indigo-500',
                            badge: 'bg-violet-500/15 text-violet-300 border-violet-500/35',
                            hoverBorder: 'hover:border-violet-400/60',
                            btnHover: 'group-hover:bg-violet-500 group-hover:text-white group-hover:border-violet-300'
                        };
                    }
                    if (/pizza|pasta/.test(c)) {
                        return {
                            icon: 'fa-pizza-slice',
                            iconColor: 'text-red-400',
                            bar: 'from-red-500 via-orange-500 to-amber-500',
                            badge: 'bg-red-500/15 text-red-300 border-red-500/35',
                            hoverBorder: 'hover:border-red-400/60',
                            btnHover: 'group-hover:bg-red-500 group-hover:text-white group-hover:border-red-300'
                        };
                    }
                    return {
                        icon: 'fa-utensils',
                        iconColor: 'text-indigo-400',
                        bar: 'from-indigo-500 via-violet-500 to-purple-500',
                        badge: 'bg-indigo-500/15 text-indigo-300 border-indigo-500/35',
                        hoverBorder: 'hover:border-indigo-400/60',
                        btnHover: 'group-hover:bg-indigo-500 group-hover:text-white group-hover:border-indigo-300'
                    };
                },

                // Estado Multi-Ticket / Ventas Simultáneas
                tickets: [
                    { id: 1, name: 'Ticket 1', items: [], customer_id: 1, customer_name: '', payment_method: 'cash', ecf_type: '32', include_tip: false }
                ],
                activeTicketIndex: 0,

                get currentTicket() {
                    if (!this.tickets[this.activeTicketIndex]) {
                        this.activeTicketIndex = 0;
                    }
                    if (!this.tickets[0]) {
                        this.tickets = [ { id: Date.now(), name: 'Ticket 1', items: [], customer_id: 1, customer_name: '', payment_method: 'cash', ecf_type: '32', include_tip: false } ];
                        this.activeTicketIndex = 0;
                    }
                    return this.tickets[this.activeTicketIndex];
                },

                get cart() {
                    return this.currentTicket ? this.currentTicket.items : [];
                },

                get selectedCustomer() {
                    return this.currentTicket ? this.currentTicket.customer_id : 1;
                },
                set selectedCustomer(val) {
                    if (this.currentTicket) this.currentTicket.customer_id = val;
                },

                get customerName() {
                    return this.currentTicket ? this.currentTicket.customer_name : '';
                },
                set customerName(val) {
                    if (this.currentTicket) this.currentTicket.customer_name = val;
                },

                get paymentMethod() {
                    return this.currentTicket ? this.currentTicket.payment_method : 'cash';
                },
                set paymentMethod(val) {
                    if (this.currentTicket) this.currentTicket.payment_method = val;
                },

                get ecfType() {
                    return this.currentTicket ? this.currentTicket.ecf_type : '32';
                },
                set ecfType(val) {
                    if (this.currentTicket) this.currentTicket.ecf_type = val;
                },

                get includeTip() {
                    return this.currentTicket ? !!this.currentTicket.include_tip : false;
                },
                set includeTip(val) {
                    if (this.currentTicket) this.currentTicket.include_tip = !!val;
                },

                addNewTicket() {
                    const nextNum = this.tickets.length + 1;
                    const newTicket = {
                        id: Date.now(),
                        name: `Ticket ${nextNum}`,
                        items: [],
                        customer_id: 1,
                        customer_name: '',
                        payment_method: 'cash',
                        ecf_type: '32',
                        include_tip: false
                    };
                    this.tickets.push(newTicket);
                    this.activeTicketIndex = this.tickets.length - 1;
                    this.focusBarcodeSearch();
                },

                selectTicket(index) {
                    if (index >= 0 && index < this.tickets.length) {
                        this.activeTicketIndex = index;
                        this.focusBarcodeSearch();
                    }
                },

                closeTicket(index) {
                    if (this.tickets.length <= 1) {
                        this.clearCart();
                        return;
                    }
                    const ticketToClose = this.tickets[index];
                    if (ticketToClose.items.length > 0) {
                        if (!confirm(`¿Deseas cerrar el ${ticketToClose.name} con ${ticketToClose.items.length} productos pendientes?`)) {
                            return;
                        }
                    }
                    this.tickets.splice(index, 1);
                    if (this.activeTicketIndex >= this.tickets.length) {
                        this.activeTicketIndex = this.tickets.length - 1;
                    }
                    this.focusBarcodeSearch();
                },

                products: [],
                categories: [],
                customers: [],
                customerSearchQuery: '',
                customerTypeFilter: 'all',
                customerDeleteModalOpen: false,
                customerToDelete: null,
                customerDeleteError: '',
                salesSearchQuery: '',
                salesPaymentFilter: 'all',
                reportFilters: { date_from: '', date_to: '', limit: 15 },
                pendingQueueCount: 0,
                syncingDgii: false,
                searchQuery: '',
                selectedCategory: 'all',
                loading: false,
                modalOpen: false,
                lastSale: {},

                get filteredCustomers() {
                    if (!Array.isArray(this.customers)) return [];
                    const q = (this.customerSearchQuery || '').toLowerCase();
                    return this.customers.filter(c => {
                        const nameStr = (c.business_name || '').toLowerCase();
                        const rncStr = (c.rnc_cedula || '').toLowerCase();
                        const phoneStr = (c.phone || '').toLowerCase();
                        const matchesSearch = nameStr.includes(q) || rncStr.includes(q) || phoneStr.includes(q);
                        const matchesType = this.customerTypeFilter === 'all' || c.type === this.customerTypeFilter;
                        return matchesSearch && matchesType;
                    });
                },

                get filteredSalesHistory() {
                    if (!Array.isArray(this.salesHistory)) return [];
                    const q = (this.salesSearchQuery || '').toLowerCase();
                    return this.salesHistory.filter(s => {
                        const idStr = '#' + (s.id || '');
                        const rawId = String(s.id || '');
                        const cufeStr = (s.ecf_cufe || '').toLowerCase();
                        const typeStr = (s.ecf_type || '').toLowerCase();
                        const statusStr = (s.ecf_status || '').toLowerCase();
                        const methodStr = (s.payment_method || '').toLowerCase();

                        const matchesSearch = idStr.includes(q) || rawId.includes(q) || cufeStr.includes(q) || typeStr.includes(q) || statusStr.includes(q) || methodStr.includes(q);
                        const matchesPayment = this.salesPaymentFilter === 'all' || s.payment_method === this.salesPaymentFilter;
                        return matchesSearch && matchesPayment;
                    });
                },

                confirmDeleteCustomer(c) {
                    this.customerToDelete = c;
                    this.customerDeleteError = '';
                    this.customerDeleteModalOpen = true;
                },

                async executeDeleteCustomer() {
                    if (!this.customerToDelete) return;
                    const res = await fetch(`../api/customers.php?id=${this.customerToDelete.id}`, { method: 'DELETE' });
                    const data = await res.json();
                    if (data.success) {
                        this.customerDeleteModalOpen = false;
                        this.customerToDelete = null;
                        this.loadCustomers();
                    } else {
                        this.customerDeleteError = data.error || 'Error al eliminar el cliente';
                    }
                },

                // Audio Beep Synthesizer
                audioCtx: null,

                playBeep(type = 'success') {
                    try {
                        if (!this.audioCtx) {
                            this.audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                        }
                        const osc = this.audioCtx.createOscillator();
                        const gain = this.audioCtx.createGain();
                        osc.connect(gain);
                        gain.connect(this.audioCtx.destination);

                        if (type === 'success') {
                            osc.frequency.value = 800;
                            gain.gain.setValueAtTime(0.15, this.audioCtx.currentTime);
                            osc.start();
                            osc.stop(this.audioCtx.currentTime + 0.08);
                        } else {
                            osc.frequency.value = 280;
                            gain.gain.setValueAtTime(0.2, this.audioCtx.currentTime);
                            osc.start();
                            osc.stop(this.audioCtx.currentTime + 0.2);
                        }
                    } catch(e) {
                        // Ignorar restricciones de audio
                    }
                },

                // Lector de Código de Barras en POS
                handleBarcodeScan() {
                    const query = (this.searchQuery || '').trim();
                    if (!query) return;

                    const exactProduct = this.products.find(p => (p.barcode || '').toLowerCase() === query.toLowerCase());

                    if (exactProduct) {
                        this.addToCart(exactProduct);
                        this.playBeep('success');
                        this.searchQuery = '';
                        this.focusBarcodeSearch();
                    } else {
                        const filtered = this.filteredProducts;
                        if (filtered.length === 1) {
                            this.addToCart(filtered[0]);
                            this.playBeep('success');
                            this.searchQuery = '';
                            this.focusBarcodeSearch();
                        } else {
                            this.playBeep('error');
                            this.showScanNotification(`Código de fábrica "${query}" no encontrado`);
                        }
                    }
                },

                showScanNotification(msg) {
                    this.scanNotification = msg;
                    setTimeout(() => {
                        this.scanNotification = '';
                    }, 2500);
                },

                focusBarcodeSearch() {
                    this.$nextTick(() => {
                        if (this.$refs.barcodeInput) {
                            this.$refs.barcodeInput.focus();
                        }
                    });
                },

                // Detección e incremento automático en Inventario al escanear
                checkExistingBarcode() {
                    const scannedCode = (this.productForm.barcode || '').trim();
                    if (!scannedCode || this.productForm.id) return;

                    const match = this.products.find(p => (p.barcode || '').toLowerCase() === scannedCode.toLowerCase());
                    if (match) {
                        this.productForm = {
                            id: match.id,
                            business_id: match.business_id,
                            category_id: match.category_id || '',
                            barcode: match.barcode,
                            name: match.name,
                            product_type: match.product_type || 'standard',
                            is_ingredient: parseInt(match.is_ingredient || 0) === 1,
                            cost_price: match.cost_price,
                            wholesale_price: match.wholesale_price || '',
                            tax_rate: match.tax_rate !== undefined ? Number(match.tax_rate).toFixed(2) : '18.00',
                            stock: match.stock,
                            min_stock: match.min_stock,
                            purchase_unit: match.purchase_unit || 'Paquete',
                            sale_unit: match.sale_unit || 'Unidad',
                            conversion_factor: match.conversion_factor || 1.0000,
                            recipes: Array.isArray(match.recipes) ? JSON.parse(JSON.stringify(match.recipes)) : []
                        };
                        this.playBeep('success');
                        this.$nextTick(() => {
                            if (this.$refs.productStockInput) this.$refs.productStockInput.focus();
                        });
                    }
                },

                // Usuarios CRUD
                usersList: [],
                rolesList: [],
                userSearchQuery: '',
                userRoleFilter: 'all',
                userStatusFilter: 'all',
                get filteredUsers() {
                    const q = (this.userSearchQuery || '').toLowerCase().trim();
                    return this.usersList.filter(u => {
                        const matchesQ = !q || (u.name || '').toLowerCase().includes(q) || (u.email || '').toLowerCase().includes(q);
                        const matchesRole = this.userRoleFilter === 'all' || String(u.role_id) === String(this.userRoleFilter);
                        const matchesStatus = this.userStatusFilter === 'all' || u.status === this.userStatusFilter;
                        return matchesQ && matchesRole && matchesStatus;
                    });
                },
                userModalOpen: false,
                userForm: { id: null, business_id: 1, role_id: 3, name: '', email: '', password: '', status: 'active' },

                // Modal Confirmación Cobro
                checkoutConfirmModalOpen: false,
                cashReceived: 0,
                mixedPayments: { cash: 0, card: 0, transfer: 0, credit: 0 },

                get cashChange() {
                    return Math.max(0, (parseFloat(this.cashReceived) || 0) - this.total);
                },

                get mixedPaymentsTotal() {
                    return (parseFloat(this.mixedPayments.cash) || 0)
                         + (parseFloat(this.mixedPayments.card) || 0)
                         + (parseFloat(this.mixedPayments.transfer) || 0)
                         + (parseFloat(this.mixedPayments.credit) || 0);
                },

                fillRemainingMixed(method) {
                    const others = this.mixedPaymentsTotal - (parseFloat(this.mixedPayments[method]) || 0);
                    const remaining = Math.max(0, this.total - others);
                    this.mixedPayments[method] = parseFloat(remaining.toFixed(2));
                },

                // Confirmación Modo DGII
                dgiiConfirmModalOpen: false,
                pendingDgiiStatus: 0,

                // Configuración Fiscal DGII
                dgiiConfig: { business_name: '', trade_name: '', rnc: '', address: '', phone: '', email: '', dgii_enabled: 0, dgii_environment: 'test', certificate_ready: false, certificate_message: '' },
                dgiiSequences: [],
                dgiiCertPassword: '',
                receivedEcfs: [],

                // Inventario y Modales
                inventoryProducts: [],
                inventorySearchQuery: '',
                inventoryCategoryFilter: 'all',
                productModalOpen: false,
                stockMovementModalOpen: false,
                stockMovementForm: { product_id: null, product_name: '', current_stock: 0, type: 'in', quantity: 10, reason: 'Reposición / compra diaria' },
                productForm: { id: null, business_id: 1, category_id: '', barcode: '', name: '', product_type: 'standard', is_ingredient: false, cost_price: '', sale_price: '', wholesale_price: '', tax_rate: '18.00', stock: 10, min_stock: 5, purchase_unit: 'Paquete', sale_unit: 'Unidad', conversion_factor: 1.0000, recipes: [] },
                recipeDraft: { ingredient_id: '', quantity: 1 },
                categoriesList: [],

                get availableIngredients() {
                    const list = Array.isArray(this.inventoryProducts) && this.inventoryProducts.length > 0 ? this.inventoryProducts : this.products;
                    return (list || []).filter(p => p.id != this.productForm.id && (parseInt(p.is_ingredient || 0) === 1 || p.product_type === 'standard'));
                },

                addRecipeIngredient() {
                    const ingId = parseInt(this.recipeDraft.ingredient_id || 0);
                    const qty = parseFloat(this.recipeDraft.quantity || 0);
                    if (!ingId || qty <= 0) return;
                    const ingObj = this.availableIngredients.find(i => parseInt(i.id) === ingId);
                    if (!ingObj) return;
                    if (!Array.isArray(this.productForm.recipes)) this.productForm.recipes = [];
                    const existing = this.productForm.recipes.find(r => parseInt(r.ingredient_id) === ingId);
                    if (existing) {
                        existing.quantity = qty;
                    } else {
                        this.productForm.recipes.push({
                            ingredient_id: ingId,
                            ingredient_name: ingObj.name,
                            quantity: qty
                        });
                    }
                    this.recipeDraft = { ingredient_id: '', quantity: 1 };
                },

                removeRecipeIngredient(idx) {
                    if (Array.isArray(this.productForm.recipes)) {
                        this.productForm.recipes.splice(idx, 1);
                    }
                },

                get filteredInventoryProducts() {
                    if (!Array.isArray(this.inventoryProducts)) return [];
                    const q = (this.inventorySearchQuery || '').toLowerCase();
                    return this.inventoryProducts.filter(p => {
                        const barcodeStr = (p.barcode || '').toLowerCase();
                        const nameStr = (p.name || '').toLowerCase();
                        const typeStr = (p.product_type || '').toLowerCase();
                        const catStr = (p.category_name || '').toLowerCase();
                        const matchesSearch = nameStr.includes(q) || barcodeStr.includes(q) || typeStr.includes(q) || catStr.includes(q);
                        const matchesCategory = this.inventoryCategoryFilter === 'all' || p.category_name === this.inventoryCategoryFilter;
                        return matchesSearch && matchesCategory;
                    });
                },

                // Modal Rápido Categoría
                quickCategoryModalOpen: false,
                quickCategoryForm: { business_id: 1, name: '', description: '' },

                // Modal Rápido Cliente POS
                quickCustomerModalOpen: false,
                quickCustomerForm: { id: null, business_id: 1, business_name: '', rnc_cedula: '', type: 'rnc', phone: '', address: '', credit_limit: 0.00 },

                // Modales de Caja (Apertura, Movimientos y Arqueo con Desglose)
                openCashModalOpen: false,
                openCashAmount: 5000.00,
                closeCashModalOpen: false,
                closingCashAmount: 0.00,
                cashMovementModalOpen: false,
                cashMovementForm: { type: 'out', amount: '', reason: '' },
                cashReportModalOpen: false,
                lastCashReport: {},
                cashHistory: [],

                denominations: [
                    { value: 2000, label: 'RD$ 2,000 (Billete)', count: 0 },
                    { value: 1000, label: 'RD$ 1,000 (Billete)', count: 0 },
                    { value: 500,  label: 'RD$ 500 (Billete)',  count: 0 },
                    { value: 200,  label: 'RD$ 200 (Billete)',  count: 0 },
                    { value: 100,  label: 'RD$ 100 (Billete)',  count: 0 },
                    { value: 50,   label: 'RD$ 50 (Billete)',   count: 0 },
                    { value: 20,   label: 'RD$ 20 (Billete)',   count: 0 },
                    { value: 25,   label: 'RD$ 25 (Moneda)',    count: 0 },
                    { value: 10,   label: 'RD$ 10 (Moneda)',    count: 0 },
                    { value: 5,    label: 'RD$ 5 (Moneda)',     count: 0 },
                    { value: 1,    label: 'RD$ 1 (Moneda)',     count: 0 }
                ],

                get totalDenominations() {
                    return this.denominations.reduce((sum, d) => sum + (d.value * (parseInt(d.count) || 0)), 0);
                },

                // Reportes & Analítica Ejecutiva
                salesHistory: [],
                reportAnalytics: {
                    today_revenue: 0, today_tickets: 0, yesterday_revenue: 0, growth_pct: 0,
                    period_revenue: 0, period_tickets: 0, avg_ticket: 0, period_tax: 0, period_tips: 0,
                    estimated_profit: 0, margin_pct: 0, by_payment: {}, last_7_days: [], top_products: [], peak_hours: []
                },

                // Login Táctil con PIN Rápido
                loginMode: 'pin',
                pinStaffList: [],
                selectedPinUserId: null,
                pinInput: '',

                // Órdenes (Camarera), Plano del Salón y Cocina + PWA + Menú QR
                ordersLeftMode: 'floor',
                ordersList: [],
                qrTablesList: [],
                qrSettings: { tables_count: 15, qr_ordering_enabled: 1, qr_public_base_url: '', qr_geofence_enabled: false, qr_lat: '', qr_lng: '', qr_radius_meters: 150, qr_local_public_ip: '' },
                showTablesMap: true,
                deferredInstallPrompt: null,
                canInstallPwa: false,
                mobileOrdersView: 'menu',
                desktopOrdersTab: 'compose',
                editingOrderId: null,
                kitchenTypeFilter: 'all',
                kitchenSoundEnabled: true,
                mobileKitchenTab: 'pending',
                lastPendingCount: 0,
                orderSearchQuery: '',
                orderCategoryFilter: 'all',
                orderForm: { order_type: 'mesa', table_or_customer: '', notes: '', items: [] },
                ordersPollTimer: null,

                get tableNumbers() {
                    const count = Math.max(1, Math.min(60, parseInt(this.business?.tables_count || this.qrSettings?.tables_count || 15)));
                    return Array.from({ length: count }, (_, i) => i + 1);
                },

                get floorTables() {
                    return this.tableNumbers.map(num => {
                        const name = 'Mesa ' + num;
                        const ord = this.getActiveOrderForTable(name) || null;
                        const total = ord ? (ord.items || []).reduce((s, it) => s + (parseFloat(it.quantity || 0) * parseFloat(it.unit_price || 0)), 0) : 0;
                        return { num, name, ord, total };
                    });
                },

                async loadQrTables() {
                    try {
                        const res = await fetch('../api/qr_tables.php?business_id=1');
                        const data = await res.json();
                        if (data.success) {
                            const s = data.settings || {};
                            this.qrSettings = {
                                tables_count: parseInt(s.tables_count || 15),
                                qr_ordering_enabled: parseInt(s.qr_ordering_enabled ?? 1),
                                qr_public_base_url: s.qr_public_base_url || '',
                                qr_geofence_enabled: parseInt(s.qr_geofence_enabled || 0) === 1,
                                qr_lat: s.qr_lat ?? '',
                                qr_lng: s.qr_lng ?? '',
                                qr_radius_meters: parseInt(s.qr_radius_meters || 150),
                                qr_local_public_ip: s.qr_local_public_ip || ''
                            };
                            this.qrTablesList = data.tables || [];
                            if (this.business) this.business.tables_count = this.qrSettings.tables_count;
                        }
                    } catch (e) {
                        console.error('Error cargando mesas QR:', e);
                    }
                },

                async saveQrSettings() {
                    try {
                        const res = await fetch('../api/qr_tables.php?action=save_settings&business_id=1', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(this.qrSettings)
                        });
                        const data = await res.json();
                        if (data.success) {
                            await this.loadQrTables();
                            alert(data.message);
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error guardando configuración QR');
                    }
                },

                captureRestaurantGps() {
                    if (!navigator.geolocation) {
                        alert('Este navegador no soporta geolocalización GPS.');
                        return;
                    }
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.qrSettings.qr_lat = pos.coords.latitude.toFixed(7);
                            this.qrSettings.qr_lng = pos.coords.longitude.toFixed(7);
                            this.qrSettings.qr_geofence_enabled = true;
                        },
                        () => alert('No se pudo obtener la ubicación. Asegúrate de dar permiso de ubicación en el navegador o escribe Latitud y Longitud.'),
                        { enableHighAccuracy: true, timeout: 10000 }
                    );
                },

                async detectPublicWifiIp() {
                    try {
                        const res = await fetch('https://api.ipify.org?format=json');
                        const data = await res.json();
                        if (data && data.ip) {
                            this.qrSettings.qr_local_public_ip = data.ip;
                        }
                    } catch (e) {
                        alert('No se pudo consultar la IP pública (verifica conexión a internet).');
                    }
                },

                async regenerateTableQr(target) {
                    const msg = target === 'all'
                        ? '¿Regenerar las llaves QR de TODAS las mesas? Los códigos QR impresos anteriormente dejarán de funcionar.'
                        : `¿Regenerar el código QR de la Mesa ${target}? El QR anterior de esa mesa quedará invalidado.`;
                    if (!confirm(msg)) return;
                    const res = await fetch('../api/qr_tables.php?action=regenerate_token&business_id=1', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ table_number: target })
                    });
                    const data = await res.json();
                    if (data.success) {
                        await this.loadQrTables();
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                getTableQrUrl(tbl) {
                    let base = (this.qrSettings.qr_public_base_url || '').trim().replace(/\/+$/, '');
                    if (!base) {
                        const pathDir = window.location.pathname.replace(/\/[^/]*$/, '');
                        base = window.location.origin + pathDir;
                    }
                    const endpoint = base.endsWith('menu.php') ? base : (base + '/menu.php');
                    return `${endpoint}?mesa=${tbl.table_number}&k=${encodeURIComponent(tbl.qr_token)}`;
                },

                renderQrSvg(url) {
                    if (typeof qrcode === 'function') {
                        const qr = qrcode(0, 'M');
                        qr.addData(url);
                        qr.make();
                        return qr.createSvgTag({ cellSize: 3, margin: 1 });
                    }
                    return `<img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=${encodeURIComponent(url)}" class="w-32 h-32">`;
                },

                getOrderItemQty(productId) {
                    const item = (this.orderForm.items || []).find(i => parseInt(i.id) === parseInt(productId));
                    return item ? parseFloat(item.quantity) : 0;
                },

                async installPwaApp() {
                    if (!this.deferredInstallPrompt) return;
                    this.deferredInstallPrompt.prompt();
                    await this.deferredInstallPrompt.userChoice;
                    this.deferredInstallPrompt = null;
                    this.canInstallPwa = false;
                },

                get orderFormSubtotal() {
                    return this.orderForm.items.reduce((sum, i) => sum + ((parseFloat(i.sale_price) || 0) * (parseFloat(i.quantity) || 0)), 0);
                },

                getActiveOrderForTable(tableName) {
                    return this.ordersList.find(o => (o.table_or_customer || '').toLowerCase() === tableName.toLowerCase());
                },

                selectTableForOrder(tableName) {
                    const active = this.getActiveOrderForTable(tableName);
                    if (active) {
                        this.startAddingToOrder(active);
                    } else {
                        this.editingOrderId = null;
                        this.orderForm.order_type = 'mesa';
                        this.orderForm.table_or_customer = tableName;
                    }
                },

                startAddingToOrder(ord) {
                    this.editingOrderId = ord.id;
                    this.orderForm = {
                        order_type: ord.order_type || 'mesa',
                        table_or_customer: ord.table_or_customer,
                        notes: '',
                        items: []
                    };
                    this.desktopOrdersTab = 'compose';
                    this.mobileOrdersView = 'compose';
                },

                filteredKitchenOrders(status) {
                    return this.ordersList.filter(o => {
                        if (o.status !== status) return false;
                        if (this.kitchenTypeFilter !== 'all' && o.order_type !== this.kitchenTypeFilter) return false;
                        return true;
                    });
                },

                getOrderElapsedMinutes(createdAt) {
                    if (!createdAt) return 0;
                    const dt = new Date(createdAt.replace(' ', 'T'));
                    if (isNaN(dt.getTime())) return 0;
                    return Math.max(0, Math.floor((Date.now() - dt.getTime()) / 60000));
                },

                get filteredOrderProducts() {
                    return this.products.filter(p => {
                        if (parseInt(p.is_ingredient || 0) === 1) return false;
                        const matchesCat = this.orderCategoryFilter === 'all' || p.category_name === this.orderCategoryFilter;
                        const q = (this.orderSearchQuery || '').toLowerCase().trim();
                        const matchesQ = !q || (p.name || '').toLowerCase().includes(q) || (p.barcode || '').toLowerCase().includes(q);
                        return matchesCat && matchesQ;
                    });
                },

                // Caja
                cashStatus: { status: 'closed' },

                init() {
                    try {
                        const savedTheme = localStorage.getItem('pos_ui_theme');
                        if (savedTheme && ['ember', 'sapphire', 'emerald'].includes(savedTheme)) {
                            this.posTheme = savedTheme;
                        }
                    } catch (e) {}
                    this.checkAuth();
                    this.loadPinStaff();
                    window.addEventListener('keydown', (e) => {
                        if (!this.currentUser) {
                            if (this.loginMode === 'pin' && !['INPUT', 'TEXTAREA', 'SELECT'].includes((e.target?.tagName || ''))) {
                                if (/^\d$/.test(e.key)) {
                                    e.preventDefault();
                                    this.pressPinKey(e.key);
                                } else if (e.key === 'Backspace') {
                                    e.preventDefault();
                                    this.pinInput = this.pinInput.slice(0, -1);
                                } else if (e.key === 'Escape') {
                                    this.pinInput = '';
                                }
                            }
                            return;
                        }
                        if (this.activeTab === 'pos') {
                            if (e.key === 'F2') {
                                e.preventDefault();
                                this.focusBarcodeSearch();
                            } else if (e.key === 'F4') {
                                e.preventDefault();
                                this.addNewTicket();
                            } else if (e.key === 'F8') {
                                e.preventDefault();
                                this.includeTip = !this.includeTip;
                            } else if (e.key === 'F9') {
                                e.preventDefault();
                                if (this.cart.length > 0 && !this.loading && !this.checkoutConfirmModalOpen) {
                                    this.checkout();
                                }
                            }
                        }
                    });
                    if ('serviceWorker' in navigator) {
                        navigator.serviceWorker.register('sw.js').catch(() => {});
                    }
                    window.addEventListener('beforeinstallprompt', (e) => {
                        e.preventDefault();
                        this.deferredInstallPrompt = e;
                        this.canInstallPwa = true;
                    });
                    window.addEventListener('appinstalled', () => {
                        this.deferredInstallPrompt = null;
                        this.canInstallPwa = false;
                    });
                    this.ordersPollTimer = setInterval(() => {
                        if (this.currentUser && (this.activeTab === 'pos' || this.activeTab === 'kitchen' || this.activeTab === 'orders')) {
                            this.loadOrders();
                        }
                    }, 8000);
                },

                async checkAuth() {
                    try {
                        const res = await fetch('../api/auth.php?action=me');
                        const data = await res.json();
                        if (data.success && data.user) {
                            this.currentUser = data.user;
                            this.activeTab = (data.user.allowed_tabs && data.user.allowed_tabs[0]) ? data.user.allowed_tabs[0] : 'pos';
                            this.loadData();
                            if (this.activeTab === 'pos') this.focusBarcodeSearch();
                        } else {
                            this.currentUser = null;
                        }
                    } catch (e) {
                        this.currentUser = null;
                    }
                },

                async login() {
                    this.loginError = '';
                    try {
                        const res = await fetch('../api/auth.php?action=login', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(this.loginForm)
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.currentUser = data.user;
                            this.activeTab = (data.user.allowed_tabs && data.user.allowed_tabs[0]) ? data.user.allowed_tabs[0] : 'pos';
                            this.loadData();
                            if (this.activeTab === 'pos') this.focusBarcodeSearch();
                        } else {
                            this.loginError = data.error || 'Error al iniciar sesión';
                        }
                    } catch (e) {
                        this.loginError = 'Error de conexión con el servidor';
                    }
                },

                async loadPinStaff() {
                    try {
                        const res = await fetch('../api/auth.php?action=staff_list');
                        const data = await res.json();
                        if (data.success) {
                            this.pinStaffList = data.data || [];
                            const withPin = this.pinStaffList.filter(u => u.has_pin == 1);
                            if (withPin.length > 0) {
                                if (!this.selectedPinUserId || !withPin.some(u => u.id == this.selectedPinUserId)) {
                                    this.selectedPinUserId = withPin[0].id;
                                }
                            } else {
                                this.loginMode = 'password';
                            }
                        }
                    } catch (e) {}
                },

                pressPinKey(digit) {
                    if (!this.selectedPinUserId) {
                        this.loginError = 'Selecciona tu perfil primero';
                        return;
                    }
                    if (this.pinInput.length >= 4) return;
                    this.loginError = '';
                    this.pinInput += String(digit);
                    this.playBeep('success');
                    if (this.pinInput.length === 4) {
                        this.submitPinLogin();
                    }
                },

                async submitPinLogin() {
                    try {
                        const res = await fetch('../api/auth.php?action=pin_login', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ user_id: this.selectedPinUserId, pin: this.pinInput })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.pinInput = '';
                            this.loginError = '';
                            this.currentUser = data.user;
                            this.activeTab = (data.user.allowed_tabs && data.user.allowed_tabs[0]) ? data.user.allowed_tabs[0] : 'pos';
                            this.loadData();
                            if (this.activeTab === 'pos') this.focusBarcodeSearch();
                        } else {
                            this.pinInput = '';
                            this.loginError = data.error || 'PIN incorrecto';
                            this.playBeep('error');
                        }
                    } catch (e) {
                        this.pinInput = '';
                        this.loginError = 'Error de conexión';
                    }
                },

                getQuickModifiers(productName) {
                    const n = (productName || '').toLowerCase();
                    if (/churrasco|ribeye|pica|costilla|asado|parrilla|carne|res|cerdo|bistec|hamburguesa|corte|filete/.test(n)) {
                        return ['Término Medio', 'Término 3/4', 'Bien Cocido', '+ Yuca', '+ Tostones', '+ Papas', 'Sin Salsa'];
                    }
                    if (/pollo|pechuga|alita/.test(n)) {
                        return ['Bien Cocido', '+ Yuca', '+ Tostones', '+ Papas', 'Salsa Aparte'];
                    }
                    if (/cerveza|agua|jugo|limonada|refresco|coca|soda|bebida|trago/.test(n)) {
                        return ['Bien Fría', 'Sin Hielo', 'Poco Azúcar', 'Con Limón'];
                    }
                    return ['Para Empacar', 'Sin Cebolla', 'Salsa Aparte'];
                },

                toggleItemModifier(item, mod) {
                    const current = (item.item_notes || '').trim();
                    const parts = current ? current.split(',').map(s => s.trim()).filter(Boolean) : [];
                    const idx = parts.findIndex(p => p.toLowerCase() === mod.toLowerCase());
                    if (idx !== -1) {
                        parts.splice(idx, 1);
                    } else {
                        parts.push(mod);
                    }
                    item.item_notes = parts.join(', ');
                },

                async promptMoveTable(ord) {
                    const freeTables = this.tableNumbers
                        .map(n => `Mesa ${n}`)
                        .filter(tName => !this.getActiveOrderForTable(tName));
                    const hint = freeTables.length > 0 ? freeTables.slice(0, 10).join(', ') : 'Ej: Mesa 5';
                    const target = prompt(`Mudar cuenta de ${ord.table_or_customer} (Orden #${ord.id}) a otra mesa libre.\n\nMesas libres: ${hint}\n\nEscribe el número o nombre de la nueva mesa:`, freeTables[0] || '');
                    if (!target || !target.trim()) return;
                    const normalized = /^\d+$/.test(target.trim()) ? `Mesa ${target.trim()}` : target.trim();
                    try {
                        const res = await fetch('../api/orders.php?action=move_table', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id: ord.id, new_table: normalized })
                        });
                        const data = await res.json();
                        if (data.success) {
                            await this.loadOrders();
                        } else {
                            alert(data.error || 'No se pudo mudar la mesa');
                        }
                    } catch (e) {
                        alert('Error de conexión al mudar mesa');
                    }
                },

                async logout() {
                    await fetch('../api/auth.php?action=logout', { method: 'POST' });
                    this.currentUser = null;
                    this.pinInput = '';
                    this.loadPinStaff();
                    this.tickets = [{ id: 1, name: 'Ticket 1', items: [], customer_id: 1, customer_name: '', payment_method: 'cash', ecf_type: '32' }];
                    this.activeTicketIndex = 0;
                },

                isTabAllowed(tab) {
                    if (!this.currentUser) return false;
                    return this.currentUser.allowed_tabs && this.currentUser.allowed_tabs.includes(tab);
                },

                async loadData() {
                    if (!this.currentUser) return;
                    try {
                        const resBiz = await fetch('../api/business.php?business_id=1');
                        const dataBiz = await resBiz.json();
                        if (dataBiz.success) {
                            this.business = dataBiz.data;
                        }

                        const resProd = await fetch('../api/products.php?business_id=1');
                        const dataProd = await resProd.json();
                        if (dataProd.success) {
                            this.products = dataProd.data;
                            this.inventoryProducts = dataProd.data;
                            this.categories = [...new Set(this.products.map(p => p.category_name).filter(Boolean))];
                        }

                        const resCust = await fetch('../api/customers.php?business_id=1');
                        const dataCust = await resCust.json();
                        if (dataCust.success) {
                            this.customers = dataCust.data;
                        }

                        this.loadCategories();
                        this.loadCashStatus();
                        if (this.isTabAllowed('orders') || this.isTabAllowed('kitchen')) {
                            this.loadOrders();
                        }
                        if (this.isTabAllowed('reports')) {
                            this.loadReports();
                        }
                        if (this.isTabAllowed('users')) {
                            this.loadUsers();
                            this.loadRoles();
                        }
                    } catch (e) {
                        console.error('Error cargando datos:', e);
                    }
                },

                async loadOrders() {
                    try {
                        const action = this.activeTab === 'kitchen' ? 'kitchen' : 'list';
                        const res = await fetch(`../api/orders.php?action=${action}&business_id=1`);
                        const data = await res.json();
                        if (data.success) {
                            const newPending = data.data.filter(o => o.status === 'pending').length;
                            if (this.activeTab === 'kitchen' && this.kitchenSoundEnabled && newPending > this.lastPendingCount && this.lastPendingCount >= 0) {
                                this.playBeep('success');
                            }
                            this.lastPendingCount = newPending;
                            this.ordersList = data.data;
                        }
                    } catch (e) {
                        console.error('Error cargando órdenes:', e);
                    }
                },

                addProductToOrder(product) {
                    const existing = this.orderForm.items.find(i => i.id == product.id);
                    if (existing) {
                        existing.quantity += 1;
                    } else {
                        this.orderForm.items.push({
                            id: product.id,
                            name: product.name,
                            sale_price: parseFloat(product.sale_price),
                            quantity: 1,
                            item_notes: ''
                        });
                    }
                    this.playBeep('success');
                },

                updateOrderItemQty(idx, delta) {
                    const item = this.orderForm.items[idx];
                    if (!item) return;
                    item.quantity += delta;
                    if (item.quantity <= 0) {
                        this.orderForm.items.splice(idx, 1);
                    }
                },

                async submitKitchenOrder() {
                    if (!this.editingOrderId && !this.orderForm.table_or_customer.trim()) {
                        alert('Por favor indica la mesa o el nombre del cliente.');
                        return;
                    }
                    if (this.orderForm.items.length === 0) return;

                    try {
                        const url = this.editingOrderId ? '../api/orders.php?action=add_items' : '../api/orders.php';
                        const payload = this.editingOrderId
                            ? {
                                order_id: this.editingOrderId,
                                notes: this.orderForm.notes,
                                items: this.orderForm.items
                              }
                            : {
                                business_id: 1,
                                user_id: this.currentUser?.id || 1,
                                order_type: this.orderForm.order_type,
                                table_or_customer: this.orderForm.table_or_customer,
                                notes: this.orderForm.notes,
                                items: this.orderForm.items
                              };

                        const res = await fetch(url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(payload)
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.editingOrderId = null;
                            this.orderForm = { order_type: 'mesa', table_or_customer: '', notes: '', items: [] };
                            this.mobileOrdersView = 'active';
                            this.desktopOrdersTab = 'active';
                            await this.loadOrders();
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error de conexión al enviar orden');
                    }
                },

                printOrderSlip(ord) {
                    const win = window.open('', '_blank', 'width=360,height=550');
                    if (!win) return;
                    const subtotal = (ord.items || []).reduce((s, it) => s + (parseFloat(it.quantity) * parseFloat(it.unit_price)), 0);
                    const rowsHtml = (ord.items || []).map(it =>
                        `<tr><td style="padding:3px 0;"><b>${parseFloat(it.quantity)}x</b> ${it.product_name}${it.item_notes ? `<br><small style="color:#555;">Nota: ${it.item_notes}</small>` : ''}</td><td style="text-align:right;vertical-align:top;">RD$${(parseFloat(it.quantity) * parseFloat(it.unit_price)).toFixed(2)}</td></tr>`
                    ).join('');
                    win.document.write(`
                        <html><head><title>Orden #${ord.id}</title>
                        <style>body{font-family:monospace;width:76mm;margin:10px auto;font-size:12px;}table{width:100%;border-collapse:collapse;}hr{border:none;border-top:1px dashed #000;}</style>
                        </head><body>
                        <h3 style="text-align:center;margin:0;">${this.business.business_name || 'POS Pro'}</h3>
                        <p style="text-align:center;margin:2px 0;"><b>COMANDA / PRE-CUENTA #${ord.id}</b></p>
                        <hr>
                        <p style="margin:2px 0;"><b>Mesa/Cliente:</b> ${ord.table_or_customer}</p>
                        ${ord.guest_name ? `<p style="margin:2px 0;"><b>A nombre de:</b> ${ord.guest_name}</p>` : ''}
                        <p style="margin:2px 0;"><b>Tipo:</b> ${(ord.order_type || '').toUpperCase()}</p>
                        <p style="margin:2px 0;"><b>Hora:</b> ${ord.created_at || ''}</p>
                        ${ord.notes ? `<p style="margin:4px 0;"><b>Nota:</b> ${ord.notes}</p>` : ''}
                        <hr>
                        <table>${rowsHtml}</table>
                        <hr>
                        <p style="text-align:right;font-size:14px;"><b>Subtotal: RD$${subtotal.toFixed(2)}</b></p>
                        <p style="text-align:center;font-size:10px;">Documento no fiscal - Pre-cuenta</p>
                        <script>window.onload=function(){window.print();};<\/script>
                        </body></html>
                    `);
                    win.document.close();
                },

                async updateOrderStatus(orderId, status) {
                    try {
                        const res = await fetch('../api/orders.php', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id: orderId, status: status })
                        });
                        const data = await res.json();
                        if (data.success) {
                            await this.loadOrders();
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error actualizando estado de la orden');
                    }
                },

                async cancelOrder(orderId) {
                    if (!confirm(`¿Cancelar la orden #${orderId} (En Espera)? Solo el personal o encargado puede realizar esta acción.`)) return;
                    try {
                        const res = await fetch(`../api/orders.php?id=${orderId}`, { method: 'DELETE' });
                        const data = await res.json();
                        if (data.success) {
                            await this.loadOrders();
                        } else {
                            alert(data.error || 'No se pudo cancelar la orden');
                            await this.loadOrders();
                        }
                    } catch (e) {
                        alert('Error de conexión al cancelar la orden');
                    }
                },

                sendOrderToPos(order) {
                    const mappedItems = (order.items || []).map(it => {
                        const prod = this.products.find(p => p.id == it.product_id) || {};
                        return {
                            id: it.product_id,
                            name: it.product_name,
                            sale_price: parseFloat(it.unit_price || prod.sale_price || 0),
                            retail_price: parseFloat(prod.sale_price || it.unit_price || 0),
                            wholesale_price: prod.wholesale_price ? parseFloat(prod.wholesale_price) : null,
                            use_wholesale: false,
                            sale_unit: prod.sale_unit || 'Unidad',
                            product_type: prod.product_type || 'prepared',
                            tax_rate: prod.tax_rate !== undefined ? prod.tax_rate : 18,
                            stock: prod.stock || 999,
                            quantity: parseFloat(it.quantity)
                        };
                    });

                    const ticketLabel = order.guest_name
                        ? `${order.table_or_customer || ('Orden #' + order.id)} · ${order.guest_name}`
                        : (order.table_or_customer || `Orden #${order.id}`);
                    const customerDisplay = order.guest_name
                        ? `${order.table_or_customer ? order.table_or_customer + ' - ' : ''}${order.guest_name}`
                        : (order.table_or_customer || '');

                    // Si la orden ya está abierta en un ticket, actualizarla y seleccionarla sin duplicar
                    const existingTicketIdx = this.tickets.findIndex(t => t.order_id == order.id);
                    if (existingTicketIdx !== -1) {
                        this.tickets[existingTicketIdx].items = mappedItems;
                        this.tickets[existingTicketIdx].name = ticketLabel;
                        this.tickets[existingTicketIdx].customer_name = customerDisplay;
                        this.activeTicketIndex = existingTicketIdx;
                    } else if (this.currentTicket && this.currentTicket.items.length === 0 && !this.currentTicket.order_id) {
                        this.currentTicket.name = ticketLabel;
                        this.currentTicket.customer_name = customerDisplay;
                        this.currentTicket.items = mappedItems;
                        this.currentTicket.order_id = order.id;
                    } else {
                        this.tickets.push({
                            id: Date.now(),
                            name: ticketLabel,
                            items: mappedItems,
                            customer_id: 1,
                            customer_name: customerDisplay,
                            payment_method: 'cash',
                            ecf_type: '32',
                            include_tip: false,
                            order_id: order.id
                        });
                        this.activeTicketIndex = this.tickets.length - 1;
                    }

                    this.activeTab = 'pos';
                    this.mobilePosView = 'cart';
                },

                async loadUsers() {
                    const res = await fetch('../api/users.php?business_id=1');
                    const data = await res.json();
                    if (data.success) this.usersList = data.data;
                },

                async loadRoles() {
                    const res = await fetch('../api/users.php?action=roles');
                    const data = await res.json();
                    if (data.success) this.rolesList = data.data;
                },

                openUserModal() {
                    this.userForm = { id: null, business_id: 1, role_id: 3, name: '', email: '', password: '', quick_pin: '', status: 'active' };
                    this.userModalOpen = true;
                },

                editUser(u) {
                    this.userForm = { id: u.id, business_id: u.business_id, role_id: u.role_id, name: u.name, email: u.email, password: '', quick_pin: u.quick_pin || '', status: u.status };
                    this.userModalOpen = true;
                },

                async saveUser() {
                    const method = this.userForm.id ? 'PUT' : 'POST';
                    const res = await fetch('../api/users.php', {
                        method: method,
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(this.userForm)
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.userModalOpen = false;
                        this.loadUsers();
                        this.loadPinStaff();
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                async deleteUser(id) {
                    if (!confirm('¿Estás seguro de eliminar este usuario?')) return;
                    const res = await fetch(`../api/users.php?id=${id}`, { method: 'DELETE' });
                    const data = await res.json();
                    if (data.success) {
                        this.loadUsers();
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                toggleDgiiMode() {
                    this.pendingDgiiStatus = this.business.dgii_enabled == 1 ? 0 : 1;
                    this.dgiiConfirmModalOpen = true;
                },

                async confirmToggleDgiiMode() {
                    this.dgiiConfirmModalOpen = false;
                    const res = await fetch('../api/business.php?business_id=1', {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            dgii_enabled: this.pendingDgiiStatus,
                            business_name: this.business.business_name,
                            rnc: this.business.rnc
                        })
                    });
                    const data = await res.json();
                    if (data.success) {
                        await this.loadData();
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                async loadCategories() {
                    const res = await fetch('../api/products.php?action=categories&business_id=1');
                    const data = await res.json();
                    if (data.success) this.categoriesList = data.data;
                },

                openProductModal() {
                    this.productForm = { id: null, business_id: 1, category_id: '', barcode: '', name: '', product_type: 'standard', is_ingredient: false, cost_price: '', sale_price: '', wholesale_price: '', tax_rate: '18.00', stock: 10, min_stock: 5, purchase_unit: 'Paquete', sale_unit: 'Unidad', conversion_factor: 1.0000, recipes: [] };
                    this.recipeDraft = { ingredient_id: '', quantity: 1 };
                    this.loadCategories();
                    this.productModalOpen = true;
                },

                editProduct(p) {
                    this.productForm = {
                        ...p,
                        is_ingredient: parseInt(p.is_ingredient || 0) === 1,
                        wholesale_price: p.wholesale_price || '',
                        tax_rate: p.tax_rate !== undefined ? Number(p.tax_rate).toFixed(2) : '18.00',
                        recipes: Array.isArray(p.recipes) ? JSON.parse(JSON.stringify(p.recipes)) : []
                    };
                    this.recipeDraft = { ingredient_id: '', quantity: 1 };
                    this.loadCategories();
                    this.productModalOpen = true;
                },

                async loadBusinessConfig() {
                    try {
                        const res = await fetch('../api/business.php?business_id=1');
                        const data = await res.json();
                        if (data.success) {
                            this.business = data.data;
                            this.dgiiConfig = { ...data.data };
                            this.dgiiSequences = data.sequences || [];
                        }
                        await this.loadReceivedEcfs();
                    } catch (e) {
                        console.error('Error cargando config DGII:', e);
                    }
                },

                async loadReceivedEcfs() {
                    try {
                        const res = await fetch('../api/dgii_inbox.php?action=received&business_id=1');
                        const data = await res.json();
                        if (data.success) this.receivedEcfs = data.data;
                    } catch (e) {}
                },

                async simulateIncomingEcf() {
                    const res = await fetch('../api/dgii_inbox.php?action=simulate_receive&business_id=1', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ sender_rnc: '101000001', sender_name: 'Suplidor Pruebas SRL', total: 1180.00 })
                    });
                    const data = await res.json();
                    if (data.success) {
                        await this.loadReceivedEcfs();
                        alert(data.message);
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                async sendCommercialDecision(rec, decision) {
                    let reason = '';
                    if (decision === 'rejected') {
                        reason = prompt('Indica el motivo del rechazo comercial (ACECF):', 'Monto o ítems incorrectos');
                        if (reason === null) return;
                    }
                    const res = await fetch('../api/dgii_inbox.php?action=commercial_approval&business_id=1', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: rec.id, decision: decision, reason: reason })
                    });
                    const data = await res.json();
                    if (data.success) {
                        await this.loadReceivedEcfs();
                        alert(data.message);
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                async checkSaleTrackId(sale) {
                    const res = await fetch('../api/dgii_inbox.php?action=query_trackid&business_id=1', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ track_id: sale.track_id, sale_id: sale.id })
                    });
                    const data = await res.json();
                    if (data.success) {
                        alert(data.message + '\n' + JSON.stringify(data.status_data || {}));
                        await this.loadReports();
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                async saveBusinessConfig() {
                    try {
                        const res = await fetch('../api/business.php?business_id=1', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(this.dgiiConfig)
                        });
                        const data = await res.json();
                        if (data.success) {
                            await this.loadBusinessConfig();
                            alert(data.message);
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error guardando configuración fiscal');
                    }
                },

                async uploadDgiiCertificate() {
                    const fileInput = this.$refs.pfxFileInput;
                    const formData = new FormData();
                    if (fileInput && fileInput.files && fileInput.files[0]) {
                        formData.append('certificate', fileInput.files[0]);
                    }
                    formData.append('certificate_password', this.dgiiCertPassword || '');

                    try {
                        const res = await fetch('../api/business.php?action=upload_certificate&business_id=1', {
                            method: 'POST',
                            body: formData
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.dgiiCertPassword = '';
                            if (fileInput) fileInput.value = '';
                            await this.loadBusinessConfig();
                            alert(data.message);
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error subiendo el certificado');
                    }
                },

                async saveDgiiSequences() {
                    try {
                        const res = await fetch('../api/business.php?action=sequences&business_id=1', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ sequences: this.dgiiSequences })
                        });
                        const data = await res.json();
                        if (data.success) {
                            await this.loadBusinessConfig();
                            alert(data.message);
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error actualizando secuencias');
                    }
                },

                async saveProduct() {
                    const method = this.productForm.id ? 'PUT' : 'POST';
                    const res = await fetch('../api/products.php', {
                        method: method,
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(this.productForm)
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.productModalOpen = false;
                        this.loadData();
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                openStockMovementModal(p) {
                    this.stockMovementForm = {
                        product_id: p.id,
                        product_name: p.name,
                        current_stock: parseInt(p.stock || 0),
                        type: 'in',
                        quantity: 10,
                        reason: 'Reposición / compra diaria'
                    };
                    this.stockMovementModalOpen = true;
                },

                async submitStockMovement() {
                    try {
                        const res = await fetch('../api/inventory.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                business_id: 1,
                                product_id: this.stockMovementForm.product_id,
                                user_id: this.currentUser?.id || 1,
                                type: this.stockMovementForm.type,
                                quantity: parseInt(this.stockMovementForm.quantity || 0),
                                reason: this.stockMovementForm.reason || 'Ajuste manual de inventario'
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.stockMovementModalOpen = false;
                            await this.loadData();
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error registrando movimiento de inventario');
                    }
                },

                // Métodos Categoría Rápida Formulario
                openQuickCategoryModal() {
                    this.quickCategoryForm = { business_id: 1, name: '', description: '' };
                    this.quickCategoryModalOpen = true;
                },

                async saveQuickCategory() {
                    const res = await fetch('../api/products.php?action=create_category', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(this.quickCategoryForm)
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.quickCategoryModalOpen = false;
                        await this.loadCategories();
                        this.productForm.category_id = data.id;
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                // Métodos Cliente Rápido POS / Directorio
                openQuickCustomerModal() {
                    this.quickCustomerForm = { id: null, business_id: 1, business_name: '', rnc_cedula: '', type: 'rnc', phone: '', address: '', credit_limit: 0.00 };
                    this.quickCustomerModalOpen = true;
                },

                editCustomer(c) {
                    this.quickCustomerForm = { ...c };
                    this.quickCustomerModalOpen = true;
                },

                async saveQuickCustomer() {
                    const method = this.quickCustomerForm.id ? 'PUT' : 'POST';
                    const res = await fetch('../api/customers.php', {
                        method: method,
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(this.quickCustomerForm)
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.quickCustomerModalOpen = false;
                        await this.loadData();
                        if (data.id) this.selectedCustomer = data.id;
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                get filteredProducts() {
                    if (!Array.isArray(this.products)) return [];
                    const q = (this.searchQuery || '').toLowerCase();
                    return this.products.filter(p => {
                        if (parseInt(p.is_ingredient || 0) === 1) return false;
                        const barcodeStr = (p.barcode || '').toLowerCase();
                        const nameStr = (p.name || '').toLowerCase();
                        const matchesSearch = nameStr.includes(q) || barcodeStr.includes(q);
                        const matchesCategory = this.selectedCategory === 'all' || p.category_name === this.selectedCategory;
                        return matchesSearch && matchesCategory;
                    });
                },

                addToCart(product) {
                    if (product.product_type === 'standard' && product.stock <= 0) {
                        this.playBeep('error');
                        this.showScanNotification(`Agotado: "${product.name}" no tiene stock`);
                        return;
                    }
                    const existing = this.cart.find(item => item.id === product.id);
                    if (existing) {
                        if (product.product_type === 'prepared' || existing.quantity < product.stock) {
                            existing.quantity++;
                        } else {
                            this.playBeep('error');
                            this.showScanNotification(`Stock máximo alcanzado para "${product.name}"`);
                        }
                    } else {
                        this.cart.push({
                            ...product,
                            retail_price: parseFloat(product.sale_price),
                            wholesale_price: product.wholesale_price ? parseFloat(product.wholesale_price) : null,
                            use_wholesale: false,
                            quantity: 1
                        });
                    }
                },

                toggleItemWholesale(index) {
                    const item = this.cart[index];
                    if (!item || !item.wholesale_price || parseFloat(item.wholesale_price) <= 0) return;
                    item.use_wholesale = !item.use_wholesale;
                    item.sale_price = item.use_wholesale ? parseFloat(item.wholesale_price) : parseFloat(item.retail_price);
                },

                validateCartQuantity(index) {
                    const item = this.cart[index];
                    if (!item) return;

                    let val = parseInt(item.quantity);
                    if (isNaN(val) || val < 1) {
                        item.quantity = 1;
                        return;
                    }

                    const product = this.products.find(p => p.id === item.id);
                    if (product && product.product_type === 'standard' && val > product.stock) {
                        item.quantity = product.stock;
                        this.playBeep('error');
                        this.showScanNotification(`Stock máximo disponible para "${product.name}" es ${product.stock}`);
                    }
                },

                updateQuantity(index, change) {
                    const item = this.cart[index];
                    const newQty = item.quantity + change;
                    const product = this.products.find(p => p.id === item.id);

                    if (newQty > 0 && (product.product_type === 'prepared' || newQty <= product.stock)) {
                        item.quantity = newQty;
                    } else if (newQty <= 0) {
                        this.cart.splice(index, 1);
                    } else {
                        this.playBeep('error');
                        this.showScanNotification('Stock máximo alcanzado');
                    }
                },

                clearCart() {
                    if (this.currentTicket) {
                        this.currentTicket.items = [];
                        this.currentTicket.include_tip = false;
                    }
                    this.focusBarcodeSearch();
                },

                calcItemTaxBreakdown(item) {
                    const qty = parseFloat(item.quantity) || 0;
                    const gross = Math.round(((parseFloat(item.sale_price) || 0) * qty) * 100) / 100;
                    const rate = item.tax_rate !== undefined && item.tax_rate !== null ? parseFloat(item.tax_rate) : 18;
                    const base = rate > 0 ? (Math.round((gross / (1 + (rate / 100))) * 100) / 100) : gross;
                    const tax = Math.round((gross - base) * 100) / 100;
                    return { gross, base, tax };
                },

                getTicketTotal(ticket) {
                    if (!ticket || !ticket.items) return 0;
                    let sub = 0;
                    let tax = 0;
                    for (const item of ticket.items) {
                        const br = this.calcItemTaxBreakdown(item);
                        sub += br.base;
                        tax += br.tax;
                    }
                    const tip = ticket.include_tip ? (Math.round(sub * 0.10 * 100) / 100) : 0;
                    return Math.round((sub + tax + tip) * 100) / 100;
                },

                get subtotal() {
                    const sum = this.cart.reduce((acc, item) => acc + this.calcItemTaxBreakdown(item).base, 0);
                    return Math.round(sum * 100) / 100;
                },

                get taxTotal() {
                    const sum = this.cart.reduce((acc, item) => acc + this.calcItemTaxBreakdown(item).tax, 0);
                    return Math.round(sum * 100) / 100;
                },

                get tipAmount() {
                    return this.includeTip ? (Math.round(this.subtotal * 0.10 * 100) / 100) : 0;
                },

                get total() {
                    return Math.round((this.subtotal + this.taxTotal + this.tipAmount) * 100) / 100;
                },

                onTipToggleChange() {
                    if (this.paymentMethod === 'cash') {
                        this.cashReceived = Math.ceil(this.total);
                    }
                },

                checkout() {
                    if (this.cart.length === 0) return;
                    this.cashReceived = Math.ceil(this.total);
                    this.mixedPayments = { cash: 0, card: 0, transfer: 0, credit: 0 };
                    this.checkoutConfirmModalOpen = true;
                },

                async confirmCheckout() {
                    this.checkoutConfirmModalOpen = false;
                    this.loading = true;
                    try {
                        const paymentsPayload = this.paymentMethod === 'mixed'
                            ? [
                                { method: 'cash', amount: parseFloat(this.mixedPayments.cash) || 0 },
                                { method: 'card', amount: parseFloat(this.mixedPayments.card) || 0 },
                                { method: 'transfer', amount: parseFloat(this.mixedPayments.transfer) || 0 },
                                { method: 'credit', amount: parseFloat(this.mixedPayments.credit) || 0 }
                              ].filter(p => p.amount > 0)
                            : [];

                        const response = await fetch('../api/process_sale.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                business_id: 1,
                                branch_id: 1,
                                customer_id: this.selectedCustomer,
                                customer_name: this.selectedCustomer == 1 ? this.customerName : '',
                                user_id: this.currentUser?.id || 1,
                                payment_method: this.paymentMethod,
                                payments: paymentsPayload,
                                ecf_type: this.business.dgii_enabled == 1 ? this.ecfType : 'TICKET',
                                include_tip: this.includeTip,
                                items: this.cart.map(i => ({ id: i.id, quantity: i.quantity, sale_price: i.sale_price, use_wholesale: !!i.use_wholesale, name: i.name }))
                            })
                        });
                        const result = await response.json();

                        if (result.success) {
                            this.lastSale = result;

                            // Si el ticket provenía de una orden de cocina/camarera, marcarla como pagada y refrescar lista
                            if (this.currentTicket && this.currentTicket.order_id) {
                                try {
                                    await fetch('../api/orders.php', {
                                        method: 'PUT',
                                        headers: { 'Content-Type': 'application/json' },
                                        body: JSON.stringify({
                                            id: this.currentTicket.order_id,
                                            status: 'paid',
                                            sale_id: result.sale_id
                                        })
                                    });
                                    await this.loadOrders();
                                } catch (err) {}
                                delete this.currentTicket.order_id;
                            }

                            // Abrir factura automáticamente en una nueva pestaña para impresión/visualización
                            window.open(`ticket.php?id=${result.sale_id}`, '_blank');

                            // Si hay más de 1 ticket abierto, cerrar el cobrado y pasar al siguiente
                            if (this.tickets.length > 1) {
                                this.tickets.splice(this.activeTicketIndex, 1);
                                if (this.activeTicketIndex >= this.tickets.length) {
                                    this.activeTicketIndex = this.tickets.length - 1;
                                }
                            } else {
                                // Si era el único ticket, limpiarlo para la próxima venta
                                this.currentTicket.items = [];
                                this.currentTicket.customer_id = 1;
                                this.currentTicket.customer_name = '';
                                this.currentTicket.payment_method = 'cash';
                                this.currentTicket.include_tip = false;
                            }

                            this.loadData();
                            this.focusBarcodeSearch();
                        } else {
                            alert('Error: ' + result.error);
                        }
                    } catch (e) {
                        alert('Error de red al procesar la venta');
                        console.error(e);
                    } finally {
                        this.loading = false;
                    }
                },

                printTicket() {
                    window.print();
                },

                printCashReport() {
                    window.print();
                },

                async loadInventory() {
                    const res = await fetch('../api/products.php?business_id=1');
                    const data = await res.json();
                    if (data.success) this.inventoryProducts = data.data;
                },

                async loadCustomers() {
                    const res = await fetch('../api/customers.php?business_id=1');
                    const data = await res.json();
                    if (data.success) this.customers = data.data;
                },

                async loadReports() {
                    const params = new URLSearchParams({
                        action: 'sales',
                        business_id: 1,
                        limit: this.reportFilters.limit || 15
                    });
                    if (this.reportFilters.date_from) params.append('date_from', this.reportFilters.date_from);
                    if (this.reportFilters.date_to) params.append('date_to', this.reportFilters.date_to);

                    const res = await fetch(`../api/reports.php?${params.toString()}`);
                    const data = await res.json();
                    if (data.success) {
                        this.salesHistory = data.data;
                        this.pendingQueueCount = data.pending_queue_count || 0;
                        if (data.analytics) {
                            this.reportAnalytics = data.analytics;
                        }
                    }
                },

                getMax7DayRevenue() {
                    const arr = (this.reportAnalytics?.last_7_days || []).map(d => parseFloat(d.total || 0));
                    return Math.max(1, ...arr);
                },

                getMaxTopProductRevenue() {
                    const arr = (this.reportAnalytics?.top_products || []).map(p => parseFloat(p.revenue || 0));
                    return Math.max(1, ...arr);
                },

                exportSalesCsv() {
                    const rows = this.filteredSalesHistory || [];
                    if (rows.length === 0) {
                        alert('No hay ventas en la vista actual para exportar.');
                        return;
                    }
                    const headers = ['ID Venta', 'Fecha', 'Cliente / Mesa', 'RNC / Cedula', 'Tipo Comprobante', 'e-NCF', 'Subtotal', 'ITBIS', 'Propina 10%', 'Total RD$', 'Metodo Pago', 'Estado'];
                    const csvLines = [headers.join(',')];
                    rows.forEach(s => {
                        const cols = [
                            s.id,
                            `"${(s.created_at || '').replace(/"/g, '""')}"`,
                            `"${(s.customer_name || 'Consumidor Final').replace(/"/g, '""')}"`,
                            `"${(s.rnc_cedula || '').replace(/"/g, '""')}"`,
                            `"${s.ecf_type || 'TICKET'}"`,
                            `"${s.ecf_ncf || ''}"`,
                            Number(s.subtotal || 0).toFixed(2),
                            Number(s.tax_total || 0).toFixed(2),
                            Number(s.tip_amount || 0).toFixed(2),
                            Number(s.total || 0).toFixed(2),
                            `"${s.payment_method || ''}"`,
                            `"${s.status || ''}"`
                        ];
                        csvLines.push(cols.join(','));
                    });
                    const blob = new Blob(['\uFEFF' + csvLines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `reporte_ventas_${new Date().toISOString().slice(0, 10)}.csv`;
                    a.click();
                    URL.revokeObjectURL(url);
                },

                export607Csv() {
                    const rows = (this.filteredSalesHistory || []).filter(s => s.status === 'completed');
                    if (rows.length === 0) {
                        alert('No hay ventas completadas para generar el pre-reporte 607.');
                        return;
                    }
                    const headers = ['RNC/Cedula', 'Tipo ID', 'NCF / e-NCF', 'NCF Modificado', 'Fecha Comprobante', 'Monto Facturado (Sin ITBIS)', 'ITBIS Facturado', 'Propina Legal (10%)', 'Efectivo', 'Tarjeta', 'Transferencia', 'Venta a Credito'];
                    const csvLines = [headers.join(',')];
                    rows.forEach(s => {
                        const rnc = (s.rnc_cedula || '').replace(/\D/g, '');
                        const tipoId = rnc.length === 9 ? '1' : (rnc.length === 11 ? '2' : '3');
                        const dt = (s.created_at || '').slice(0, 10).replace(/-/g, '');
                        const tot = Number(s.total || 0).toFixed(2);
                        const cols = [
                            `"${rnc}"`,
                            tipoId,
                            `"${s.ecf_ncf || ('INTERNO-' + s.id)}"`,
                            `"${s.reference_ncf || ''}"`,
                            `"${dt}"`,
                            Number(s.subtotal || 0).toFixed(2),
                            Number(s.tax_total || 0).toFixed(2),
                            Number(s.tip_amount || 0).toFixed(2),
                            s.payment_method === 'cash' ? tot : '0.00',
                            s.payment_method === 'card' ? tot : '0.00',
                            s.payment_method === 'transfer' ? tot : '0.00',
                            s.payment_method === 'credit' ? tot : '0.00'
                        ];
                        csvLines.push(cols.join(','));
                    });
                    const blob = new Blob(['\uFEFF' + csvLines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `DGII_607_ventas_${new Date().toISOString().slice(0, 10)}.csv`;
                    a.click();
                    URL.revokeObjectURL(url);
                },

                async syncDgiiQueue() {
                    this.syncingDgii = true;
                    try {
                        const res = await fetch('../api/sync_dgii.php?business_id=1');
                        const data = await res.json();
                        if (data.success) {
                            const r = data.result || {};
                            const modo = r.certificate_mode === 'pfx_ready' ? 'Certificado .pfx activo' : 'Modo simulación (sin .pfx)';
                            alert(`Sincronización (${modo}): ${r.processed || 0} procesado(s), ${r.errors || 0} error(es).`);
                            await this.loadReports();
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error de conexión al sincronizar con DGII');
                    } finally {
                        this.syncingDgii = false;
                    }
                },

                async issueCreditNote(sale) {
                    const label = sale.ecf_ncf ? `${sale.ecf_ncf} (#${sale.id})` : `#${sale.id}`;
                    const reason = prompt(`¿Emitir Nota de Crédito (34) / Anular factura ${label}?\nSe devolverá el stock al inventario.\n\nMotivo:`, 'Devolución / Anulación');
                    if (reason === null) return;

                    try {
                        const res = await fetch('../api/credit_note.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                sale_id: sale.id,
                                user_id: this.currentUser?.id || 1,
                                reason: reason
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            alert(data.message);
                            if (data.credit_note_id) {
                                window.open(`ticket.php?id=${data.credit_note_id}`, '_blank');
                            }
                            this.loadData();
                            this.loadReports();
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error emitiendo Nota de Crédito');
                    }
                },

                async loadCashStatus() {
                    const res = await fetch('../api/cash.php?action=status&business_id=1');
                    const data = await res.json();
                    if (data.success) {
                        this.cashStatus = data.data || { status: 'closed' };
                    }
                    this.loadCashHistory();
                },

                async loadCashHistory() {
                    const res = await fetch('../api/cash.php?action=history&business_id=1');
                    const data = await res.json();
                    if (data.success) {
                        this.cashHistory = data.data;
                    }
                },

                reprintCashReport(item) {
                    this.lastCashReport = {
                        opening_amount: item.opening_amount,
                        cash_total: item.total_sales_cash,
                        card_total: item.total_sales_card,
                        transfer_total: item.total_sales_transfer,
                        credit_total: item.total_sales_credit,
                        expected_cash: item.expected_amount,
                        closing_amount: item.closing_amount,
                        difference: (item.closing_amount - item.expected_amount),
                        closed_at: item.closed_at ? new Date(item.closed_at).toLocaleString() : new Date().toLocaleString()
                    };
                    this.cashReportModalOpen = true;
                },

                openCashMovementModal(type) {
                    this.cashMovementForm = { type: type, amount: '', reason: '' };
                    this.cashMovementModalOpen = true;
                },

                async submitCashMovement() {
                    try {
                        const res = await fetch('../api/cash.php?action=movement', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                business_id: 1,
                                user_id: this.currentUser?.id || 1,
                                type: this.cashMovementForm.type,
                                amount: parseFloat(this.cashMovementForm.amount),
                                reason: this.cashMovementForm.reason
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.cashMovementModalOpen = false;
                            this.loadCashStatus();
                        } else {
                            alert('Error: ' + data.error);
                        }
                    } catch (e) {
                        alert('Error registrando movimiento');
                    }
                },

                openCashModal() {
                    this.openCashAmount = 5000.00;
                    this.openCashModalOpen = true;
                },

                async submitOpenCash() {
                    const res = await fetch('../api/cash.php?action=open', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ business_id: 1, branch_id: 1, user_id: this.currentUser?.id || 1, opening_amount: parseFloat(this.openCashAmount) })
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.openCashModalOpen = false;
                        this.loadCashStatus();
                    } else {
                        alert('Error: ' + data.error);
                    }
                },

                closeCashModal() {
                    this.denominations.forEach(d => d.count = 0);
                    this.closingCashAmount = 0.00;
                    this.closeCashModalOpen = true;
                },

                async submitCloseCash() {
                    const res = await fetch('../api/cash.php?action=close', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            cash_register_id: this.cashStatus.id,
                            closing_amount: parseFloat(this.closingCashAmount)
                        })
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.closeCashModalOpen = false;

                        // Guardar reporte para mostrar modal de cuadre y permitir impresión
                        this.lastCashReport = {
                            opening_amount: data.opening_amount,
                            cash_total: data.summary?.cash_total || 0,
                            card_total: data.summary?.card_total || 0,
                            transfer_total: data.summary?.transfer_total || 0,
                            credit_total: data.summary?.credit_total || 0,
                            expected_cash: data.expected_cash,
                            closing_amount: data.closing_amount,
                            difference: data.difference,
                            closed_at: new Date().toLocaleString()
                        };

                        this.cashReportModalOpen = true;
                        this.loadCashStatus();
                    } else {
                        alert('Error: ' + data.error);
                    }
                }
            }
        }
    </script>
</body>
</html>
