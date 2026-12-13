# Sistema POS Pro con Facturación DGI & PHP

Sistema de Punto de Venta moderno, robusto y adaptable a dispositivos móviles, desarrollado con PHP (PDO), MySQL, Tailwind CSS y Alpine.js, con integración simulada/real para facturación electrónica DGI.

---

## 🚀 Instalación y Configuración Local (Laragon o XAMPP)

1. **Copiar el proyecto:**
   - Copia la carpeta `pos-system` dentro de la carpeta raíz de tu servidor local:
     - En **Laragon**: `C:\laragon\www\pos-system`
     - En **XAMPP**: `C:\xampp\htdocs\pos-system`

2. **Crear la Base de Datos:**
   - Abre **phpMyAdmin** (`http://localhost/phpmyadmin` o desde Laragon).
   - Crea una base de datos nueva llamada `pos_dgi_db` (o importa directamente el archivo `database.sql`).
   - Importa el archivo `database.sql` incluido en el proyecto.

3. **Ejecutar el Sistema:**
   - Abre tu navegador web e ingresa a:
     `http://localhost/pos-system/public/` (o si usas Laragon Virtual Hosts: `http://pos-system.test/public/`).

---

## 📱 Acceso desde Celulares y Tablets en la Red Local (Wi-Fi)

1. Asegúrate de que tu computadora y tu celular estén conectados a la **misma red Wi-Fi**.
2. Obtén la IP local de tu PC (ej. `192.168.1.50` ejecutando `ipconfig` en la terminal).
3. En el navegador de tu celular, ingresa:
   `http://192.168.1.50/pos-system/public/`
4. La interfaz se adaptará automáticamente gracias a **Tailwind CSS**, ofreciendo una experiencia fluida tipo aplicación móvil.

---

## 🏛️ Integración con la DGI

El servicio ubicado en `app/services/DgiService.php` se encarga de:
- Construir el esquema XML oficial requerido por la DGI.
- Generar el **CUFE** (Código Único de Factura Electrónica).
- Crear la URL y cadena para el código QR de validación fiscal.
- Autorizar la transacción en tiempo real al procesar la venta en el POS.
