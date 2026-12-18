# Guía para Conectar el Menú QR de Mesas con Cloudflare Tunnel (HTTPS)

Con **Cloudflare Tunnel (Plan Free $0/mes)** y tu dominio (~US$11/año), los clientes escanean el QR de su mesa con sus propios datos móviles (4G/5G) o Wi-Fi, el GPS valida que estén dentro del local y el pedido cae directo en **Cocina** en la PC con Laragon, **sin exponer el sistema POS administrativo a internet**.

## 1. Configurar el Subdominio Seguro en Cloudflare Zero Trust

1. Crea una cuenta gratis en https://one.dash.cloudflare.com → **Networks → Tunnels → Create a tunnel** (`Cloudflared`).
2. Ponle nombre (ej. `asados-pos`), descarga e instala el servicio de Windows en la PC servidor de Laragon con el comando que te muestra Cloudflare.
3. En la pestaña **Public Hostname**, agrega **SOLO** las rutas del menú público para que el POS administrativo (`index.php`) quede bloqueado desde internet:

| Subdomain | Domain | Path | Service |
| :--- | :--- | :--- | :--- |
| `asados` | `tudominio.com` | `pos-system/public/menu.php` | `http://localhost:80` |
| `asados` | `tudominio.com` | `pos-system/api/qr_menu.php` | `http://localhost:80` |
| `asados` | `tudominio.com` | `pos-system/public/assets/*` | `http://localhost:80` |

*(Si agregas una regla final sin Path apuntando a `HTTP Status 404`, cualquier intento externo de entrar a `index.php`, `cash.php` o `users.php` será bloqueado por Cloudflare antes de llegar a Laragon).*

## 2. Configurar en el Sistema (`Mesas & QR`)

1. Entra al POS como **Administrador** → pestaña **`Mesas & QR`**.
2. En **URL Base para los QR**, escribe:
   `https://asados.tudominio.com/pos-system/public`
   *(Si mientras tanto lo están probando solo con el Wi-Fi local sin dominio aún, déjalo en blanco o pon `http://192.168.1.10/pos-system/public` y funcionará igual en la red local).*
3. Activa **Validar Ubicación del Cliente (Geocerca GPS)** y haz clic en **`📍 Capturar Ubicación Actual del Local`** (radio recomendado: `120` a `150` metros).
4. Haz clic en **Guardar Configuración** y luego en **`🖨️ Imprimir Tarjetas QR`** para imprimir los QR individuales de `Mesa 1` hasta `Mesa N`.
