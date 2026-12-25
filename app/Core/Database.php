<?php
/**
 * Conexión a Base de Datos (PDO) - Patrón Singleton con Auto-Creación y Migraciones
 * Garantiza que la base de datos y tablas existan automáticamente sin requerir importación manual.
 */

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $localCfgFile = __DIR__ . '/../../config/local.php';
            $localCfg = file_exists($localCfgFile) ? (require $localCfgFile) : [];

            $host = getenv('DB_HOST') ?: ($localCfg['db_host'] ?? 'localhost');
            $port = getenv('DB_PORT') ?: ($localCfg['db_port'] ?? '3306');
            $dbname = getenv('DB_NAME') ?: ($localCfg['db_name'] ?? 'pos_pro_db');
            $username = getenv('DB_USER') ?: ($localCfg['db_user'] ?? 'root');
            $password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($localCfg['db_pass'] ?? '');

            try {
                // 1. Intentar crear la base de datos si no existe (en entornos con permisos como Laragon/XAMPP)
                try {
                    $pdoTemp = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                    ]);
                    $pdoTemp->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                } catch (PDOException $ignored) {
                    // En hostings compartidos o nube la BD ya viene creada previamente
                }

                // 2. Conectar a la base de datos definitiva
                self::$instance = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);

                // 3. Ejecutar migraciones automáticas si las tablas no existen
                self::runMigrations(self::$instance);

            } catch (PDOException $e) {
                die(json_encode([
                    "success" => false,
                    "error" => "Error de conexión a la base de datos: " . $e->getMessage()
                ]));
            }
        }
        return self::$instance;
    }

    private static function runMigrations(PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS businesses (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_name VARCHAR(150) NOT NULL,
                trade_name VARCHAR(150) DEFAULT NULL,
                rnc VARCHAR(20) UNIQUE NOT NULL,
                address TEXT NOT NULL,
                phone VARCHAR(50) DEFAULT NULL,
                email VARCHAR(150) DEFAULT NULL,
                currency VARCHAR(10) DEFAULT 'DOP',
                tax_rate DECIMAL(5,2) DEFAULT 18.00,
                dgii_enabled TINYINT(1) DEFAULT 0,
                dgii_environment ENUM('test', 'production') DEFAULT 'test',
                dgii_certificate_path VARCHAR(255) DEFAULT NULL,
                dgii_certificate_password VARCHAR(255) DEFAULT NULL,
                tables_count INT NOT NULL DEFAULT 15,
                qr_ordering_enabled TINYINT(1) NOT NULL DEFAULT 1,
                qr_public_base_url VARCHAR(255) DEFAULT NULL,
                qr_geofence_enabled TINYINT(1) NOT NULL DEFAULT 0,
                qr_lat DECIMAL(10,7) DEFAULT NULL,
                qr_lng DECIMAL(10,7) DEFAULT NULL,
                qr_radius_meters INT NOT NULL DEFAULT 150,
                qr_local_public_ip VARCHAR(64) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS branches (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                name VARCHAR(150) NOT NULL,
                address TEXT NOT NULL,
                phone VARCHAR(50) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS roles (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(50) NOT NULL,
                description VARCHAR(255) DEFAULT NULL
            );

            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                branch_id INT DEFAULT NULL,
                role_id INT NOT NULL,
                name VARCHAR(150) NOT NULL,
                email VARCHAR(150) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                quick_pin VARCHAR(10) DEFAULT NULL,
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
                FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
                FOREIGN KEY (role_id) REFERENCES roles(id)
            );

            CREATE TABLE IF NOT EXISTS categories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS brands (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS products (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                category_id INT DEFAULT NULL,
                brand_id INT DEFAULT NULL,
                barcode VARCHAR(100) NOT NULL,
                name VARCHAR(150) NOT NULL,
                product_type ENUM('standard', 'prepared', 'service') DEFAULT 'standard',
                is_ingredient TINYINT(1) NOT NULL DEFAULT 0,
                cost_price DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
                sale_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                wholesale_price DECIMAL(12,2) DEFAULT NULL,
                tax_rate DECIMAL(5,2) NOT NULL DEFAULT 18.00,
                stock INT NOT NULL DEFAULT 0,
                min_stock INT DEFAULT 5,
                unit_measure VARCHAR(20) DEFAULT 'UN',
                purchase_unit VARCHAR(50) DEFAULT 'Unidad',
                sale_unit VARCHAR(50) DEFAULT 'Unidad',
                conversion_factor DECIMAL(12,4) DEFAULT 1.0000,
                allows_decimals TINYINT(1) DEFAULT 0,
                has_expiration TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
                FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
                FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
                UNIQUE KEY (business_id, barcode)
            );

            CREATE TABLE IF NOT EXISTS product_lots (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                lot_number VARCHAR(100) NOT NULL,
                quantity INT NOT NULL DEFAULT 0,
                expiration_date DATE DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS product_recipes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                ingredient_id INT NOT NULL,
                quantity DECIMAL(12,4) NOT NULL DEFAULT 1.0000,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                FOREIGN KEY (ingredient_id) REFERENCES products(id) ON DELETE CASCADE,
                UNIQUE KEY uniq_prod_ing (product_id, ingredient_id)
            );

            CREATE TABLE IF NOT EXISTS customers (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                business_name VARCHAR(150) NOT NULL,
                rnc_cedula VARCHAR(20) NOT NULL,
                type ENUM('rnc', 'cedula', 'extranjero') DEFAULT 'rnc',
                email VARCHAR(150) DEFAULT NULL,
                phone VARCHAR(50) DEFAULT NULL,
                address TEXT DEFAULT NULL,
                credit_limit DECIMAL(12,2) DEFAULT 0.00,
                current_balance DECIMAL(12,2) DEFAULT 0.00,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS suppliers (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                name VARCHAR(150) NOT NULL,
                rnc VARCHAR(20) DEFAULT NULL,
                contact_person VARCHAR(100) DEFAULT NULL,
                phone VARCHAR(50) DEFAULT NULL,
                email VARCHAR(150) DEFAULT NULL,
                address TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS cash_registers (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                branch_id INT DEFAULT NULL,
                user_id INT NOT NULL,
                opening_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                closing_amount DECIMAL(12,2) DEFAULT NULL,
                expected_amount DECIMAL(12,2) DEFAULT NULL,
                total_sales_cash DECIMAL(12,2) DEFAULT 0.00,
                total_sales_card DECIMAL(12,2) DEFAULT 0.00,
                total_sales_transfer DECIMAL(12,2) DEFAULT 0.00,
                total_sales_credit DECIMAL(12,2) DEFAULT 0.00,
                status ENUM('open', 'closed') DEFAULT 'open',
                opened_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                closed_at TIMESTAMP NULL DEFAULT NULL,
                notes TEXT,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS sales (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                branch_id INT DEFAULT NULL,
                customer_id INT DEFAULT NULL,
                customer_name VARCHAR(150) DEFAULT NULL,
                user_id INT NOT NULL,
                cash_register_id INT DEFAULT NULL,
                subtotal DECIMAL(12,2) NOT NULL,
                tax_total DECIMAL(12,2) NOT NULL,
                tip_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                discount DECIMAL(12,2) DEFAULT 0.00,
                total DECIMAL(12,2) NOT NULL,
                payment_method ENUM('cash', 'card', 'transfer', 'credit', 'mixed') NOT NULL,
                ecf_type VARCHAR(20) DEFAULT '32',
                ecf_ncf VARCHAR(30) DEFAULT NULL,
                ecf_cufe VARCHAR(255) DEFAULT NULL,
                ecf_qr_url TEXT DEFAULT NULL,
                ecf_status ENUM('pending', 'approved', 'rejected', 'offline_queued', 'not_required') DEFAULT 'approved',
                reference_sale_id INT DEFAULT NULL,
                reference_ncf VARCHAR(30) DEFAULT NULL,
                status ENUM('completed', 'cancelled') DEFAULT 'completed',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (cash_register_id) REFERENCES cash_registers(id)
            );

            CREATE TABLE IF NOT EXISTS sale_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                sale_id INT NOT NULL,
                product_id INT NOT NULL,
                quantity DECIMAL(12,4) NOT NULL,
                unit_price DECIMAL(12,2) NOT NULL,
                tax_amount DECIMAL(12,2) NOT NULL,
                subtotal DECIMAL(12,2) NOT NULL,
                FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
                FOREIGN KEY (product_id) REFERENCES products(id)
            );

            CREATE TABLE IF NOT EXISTS dgii_ecf_queue (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                sale_id INT NOT NULL,
                ecf_type VARCHAR(10) DEFAULT NULL,
                payload_xml LONGTEXT NOT NULL,
                track_id VARCHAR(100) DEFAULT NULL,
                response_json LONGTEXT DEFAULT NULL,
                attempts INT DEFAULT 0,
                last_error TEXT DEFAULT NULL,
                status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
                FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS inventory_movements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                product_id INT NOT NULL,
                user_id INT NOT NULL,
                type ENUM('in', 'out', 'adjustment', 'transfer', 'sale') NOT NULL,
                quantity DECIMAL(12,4) NOT NULL,
                previous_stock DECIMAL(12,4) NOT NULL,
                new_stock DECIMAL(12,4) NOT NULL,
                reason VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
                FOREIGN KEY (product_id) REFERENCES products(id),
                FOREIGN KEY (user_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS dgii_sequences (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                ecf_type VARCHAR(10) NOT NULL,
                prefix VARCHAR(5) NOT NULL,
                current_number BIGINT NOT NULL DEFAULT 0,
                max_number BIGINT NOT NULL DEFAULT 100000,
                expiration_date DATE DEFAULT NULL,
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_biz_ecf_type (business_id, ecf_type),
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS kitchen_orders (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                user_id INT NOT NULL,
                order_type ENUM('mesa', 'llevar', 'delivery') DEFAULT 'mesa',
                source ENUM('staff', 'qr') NOT NULL DEFAULT 'staff',
                bill_requested TINYINT(1) NOT NULL DEFAULT 0,
                table_or_customer VARCHAR(150) NOT NULL,
                guest_name VARCHAR(120) DEFAULT NULL,
                notes TEXT DEFAULT NULL,
                status ENUM('pending', 'preparing', 'ready', 'paid', 'cancelled') DEFAULT 'pending',
                sale_id INT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS restaurant_tables (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL DEFAULT 1,
                table_number INT NOT NULL,
                qr_token VARCHAR(32) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_biz_table (business_id, table_number),
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS kitchen_order_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_id INT NOT NULL,
                product_id INT NOT NULL,
                product_name VARCHAR(150) NOT NULL,
                quantity DECIMAL(12,4) NOT NULL,
                unit_price DECIMAL(12,2) NOT NULL,
                item_notes VARCHAR(255) DEFAULT NULL,
                FOREIGN KEY (order_id) REFERENCES kitchen_orders(id) ON DELETE CASCADE,
                FOREIGN KEY (product_id) REFERENCES products(id)
            );

            CREATE TABLE IF NOT EXISTS sale_payments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                sale_id INT NOT NULL,
                payment_method ENUM('cash', 'card', 'transfer', 'credit') NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS cash_movements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cash_register_id INT NOT NULL,
                business_id INT NOT NULL,
                user_id INT NOT NULL,
                type ENUM('in', 'out') NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                reason VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (cash_register_id) REFERENCES cash_registers(id) ON DELETE CASCADE,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS dgii_auth_seeds (
                id INT AUTO_INCREMENT PRIMARY KEY,
                seed_value VARCHAR(128) NOT NULL,
                expires_at DATETIME NOT NULL,
                used TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS dgii_received_ecf (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL DEFAULT 1,
                sender_rnc VARCHAR(20) NOT NULL,
                sender_name VARCHAR(150) DEFAULT NULL,
                ecf_type VARCHAR(10) NOT NULL,
                encf VARCHAR(30) NOT NULL,
                issue_date VARCHAR(20) DEFAULT NULL,
                total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                xml_content LONGTEXT NOT NULL,
                arecf_xml LONGTEXT DEFAULT NULL,
                arecf_status ENUM('generated', 'error') DEFAULT 'generated',
                acecf_xml LONGTEXT DEFAULT NULL,
                acecf_status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
                reject_reason VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
            );
        ");

        // Seeders automáticos si la tabla businesses está vacía
        $stmtCheck = $pdo->query("SELECT COUNT(*) FROM businesses");
        if ($stmtCheck->fetchColumn() == 0) {
            $pdo->exec("
                INSERT INTO roles (id, name, description) VALUES
                (1, 'Administrador', 'Control total del sistema y configuración fiscal'),
                (2, 'Supervisor', 'Supervisión de cajas, anulaciones y reportes'),
                (3, 'Cajero', 'Operación exclusiva del punto de venta (POS) y caja');

                INSERT INTO businesses (id, business_name, trade_name, rnc, address, phone, email, dgii_enabled) VALUES
                (1, 'Comercial Don Juan SRL', 'Colmado Don Juan', '130999991', 'Av. 27 de Febrero, Santo Domingo', '809-555-1234', 'ventas@donjuan.do', 0);

                INSERT INTO branches (id, business_id, name, address) VALUES
                (1, 1, 'Sucursal Principal - Distrito Nacional', 'Av. 27 de Febrero #45, Santo Domingo');

                INSERT INTO users (id, business_id, branch_id, role_id, name, email, password) VALUES
                (1, 1, 1, 1, 'Administrador General', 'admin@pos.do', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
                (2, 1, 1, 3, 'María Cajera Mostrador', 'cajero@pos.do', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

                INSERT INTO categories (business_id, name, description) VALUES
                (1, 'Bebidas y Refrescos', 'Agua, jugos y gaseosas'),
                (1, 'Abarrotes', 'Arroz, aceite, habichuelas y enlatados');

                INSERT INTO customers (business_id, business_name, rnc_cedula, type, email, phone) VALUES
                (1, 'Consumidor Final', '000000000', 'cedula', 'ventas@pos.do', '809-000-0000'),
                (1, 'Empresa Cliente SRL', '101000001', 'rnc', 'facturacion@empresa.do', '809-555-9876');

                INSERT INTO cash_registers (business_id, branch_id, user_id, opening_amount, status) VALUES
                (1, 1, 1, 5000.00, 'open');
            ");
        } else {
            // Asegurar que exista el usuario cajero en instalaciones existentes
            $stmtCajero = $pdo->query("SELECT COUNT(*) FROM users WHERE email = 'cajero@pos.do'");
            if ($stmtCajero->fetchColumn() == 0) {
                $pdo->exec("
                    INSERT INTO users (business_id, branch_id, role_id, name, email, password) VALUES
                    (1, 1, 3, 'María Cajera Mostrador', 'cajero@pos.do', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
                ");
            }
        }

        // Asegurar columna customer_name en sales para instalaciones existentes
        $stmtCol = $pdo->query("SHOW COLUMNS FROM sales LIKE 'customer_name'");
        if ($stmtCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE sales ADD COLUMN customer_name VARCHAR(150) DEFAULT NULL AFTER customer_id");
        }

        // Asegurar columna tax_rate en products para instalaciones existentes
        $stmtTaxCol = $pdo->query("SHOW COLUMNS FROM products LIKE 'tax_rate'");
        if ($stmtTaxCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE products ADD COLUMN tax_rate DECIMAL(5,2) NOT NULL DEFAULT 18.00 AFTER wholesale_price");
        }

        // Asegurar columna tip_amount en sales para propina legal (10% opcional)
        $stmtTipCol = $pdo->query("SHOW COLUMNS FROM sales LIKE 'tip_amount'");
        if ($stmtTipCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE sales ADD COLUMN tip_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER tax_total");
        }

        // Asegurar columna is_ingredient en products para masas / materia prima
        $stmtIngCol = $pdo->query("SHOW COLUMNS FROM products LIKE 'is_ingredient'");
        if ($stmtIngCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE products ADD COLUMN is_ingredient TINYINT(1) NOT NULL DEFAULT 0 AFTER product_type");
        }

        // Asegurar columnas de referencia e-CF en sales y tracking en dgii_ecf_queue
        $stmtRefCol = $pdo->query("SHOW COLUMNS FROM sales LIKE 'reference_sale_id'");
        if ($stmtRefCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE sales ADD COLUMN reference_sale_id INT DEFAULT NULL AFTER ecf_status, ADD COLUMN reference_ncf VARCHAR(30) DEFAULT NULL AFTER reference_sale_id");
        }
        $stmtTrkCol = $pdo->query("SHOW COLUMNS FROM dgii_ecf_queue LIKE 'track_id'");
        if ($stmtTrkCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE dgii_ecf_queue ADD COLUMN ecf_type VARCHAR(10) DEFAULT NULL AFTER sale_id, ADD COLUMN track_id VARCHAR(100) DEFAULT NULL AFTER payload_xml, ADD COLUMN response_json LONGTEXT DEFAULT NULL AFTER track_id");
        }

        // Asegurar secuencias e-NCF iniciales por defecto para pruebas/certificación DGII
        $stmtSeq = $pdo->query("SELECT COUNT(*) FROM dgii_sequences");
        if ($stmtSeq->fetchColumn() == 0) {
            $pdo->exec("
                INSERT INTO dgii_sequences (business_id, ecf_type, prefix, current_number, max_number, expiration_date, is_active) VALUES
                (1, '31', 'E31', 0, 100000, '2027-12-31', 1),
                (1, '32', 'E32', 0, 100000, '2027-12-31', 1),
                (1, '33', 'E33', 0, 100000, '2027-12-31', 1),
                (1, '34', 'E34', 0, 100000, '2027-12-31', 1),
                (1, '44', 'E44', 0, 100000, '2027-12-31', 1),
                (1, '45', 'E45', 0, 100000, '2027-12-31', 1);
            ");
        }

        // Asegurar roles y usuarios demo para Camarera y Cocina
        $stmtRoleCam = $pdo->query("SELECT id FROM roles WHERE name = 'Camarera'");
        $camRoleId = $stmtRoleCam->fetchColumn();
        if (!$camRoleId) {
            $pdo->exec("INSERT INTO roles (name, description) VALUES ('Camarera', 'Toma de órdenes en salón y seguimiento de entregas')");
            $camRoleId = $pdo->lastInsertId();
        }
        $stmtRoleCoc = $pdo->query("SELECT id FROM roles WHERE name = 'Cocina'");
        $cocRoleId = $stmtRoleCoc->fetchColumn();
        if (!$cocRoleId) {
            $pdo->exec("INSERT INTO roles (name, description) VALUES ('Cocina', 'Recepción y preparación de órdenes en cocina')");
            $cocRoleId = $pdo->lastInsertId();
        }

        $stmtCamUser = $pdo->query("SELECT COUNT(*) FROM users WHERE email = 'camarera@pos.do'");
        if ($stmtCamUser->fetchColumn() == 0) {
            $stmtIns = $pdo->prepare("INSERT INTO users (business_id, branch_id, role_id, name, email, password) VALUES (1, 1, ?, 'Ana Camarera', 'camarera@pos.do', ?)");
            $stmtIns->execute([$camRoleId, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi']);
        }
        $stmtCocUser = $pdo->query("SELECT COUNT(*) FROM users WHERE email = 'cocina@pos.do'");
        if ($stmtCocUser->fetchColumn() == 0) {
            $stmtIns = $pdo->prepare("INSERT INTO users (business_id, branch_id, role_id, name, email, password) VALUES (1, 1, ?, 'Chef Cocina', 'cocina@pos.do', ?)");
            $stmtIns->execute([$cocRoleId, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi']);
        }

        // Migraciones para Menú QR por Mesa y Geocerca GPS
        $stmtQrCols = $pdo->query("SHOW COLUMNS FROM businesses LIKE 'tables_count'");
        if ($stmtQrCols->rowCount() === 0) {
            $pdo->exec("
                ALTER TABLE businesses
                ADD COLUMN tables_count INT NOT NULL DEFAULT 15 AFTER dgii_certificate_password,
                ADD COLUMN qr_ordering_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER tables_count,
                ADD COLUMN qr_public_base_url VARCHAR(255) DEFAULT NULL AFTER qr_ordering_enabled,
                ADD COLUMN qr_geofence_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER qr_public_base_url,
                ADD COLUMN qr_lat DECIMAL(10,7) DEFAULT NULL AFTER qr_geofence_enabled,
                ADD COLUMN qr_lng DECIMAL(10,7) DEFAULT NULL AFTER qr_lat,
                ADD COLUMN qr_radius_meters INT NOT NULL DEFAULT 150 AFTER qr_lng,
                ADD COLUMN qr_local_public_ip VARCHAR(64) DEFAULT NULL AFTER qr_radius_meters
            ");
        }

        $stmtOrdSrc = $pdo->query("SHOW COLUMNS FROM kitchen_orders LIKE 'source'");
        if ($stmtOrdSrc->rowCount() === 0) {
            $pdo->exec("
                ALTER TABLE kitchen_orders
                ADD COLUMN source ENUM('staff', 'qr') NOT NULL DEFAULT 'staff' AFTER order_type,
                ADD COLUMN bill_requested TINYINT(1) NOT NULL DEFAULT 0 AFTER source
            ");
        }

        $stmtGuestCol = $pdo->query("SHOW COLUMNS FROM kitchen_orders LIKE 'guest_name'");
        if ($stmtGuestCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE kitchen_orders ADD COLUMN guest_name VARCHAR(120) DEFAULT NULL AFTER table_or_customer");
        }

        // Asegurar columna quick_pin en users para acceso táctil rápido de 4 dígitos
        $stmtPinCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'quick_pin'");
        if ($stmtPinCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN quick_pin VARCHAR(10) DEFAULT NULL AFTER password");
            $pdo->exec("UPDATE users SET quick_pin = '1234' WHERE id = 1 AND quick_pin IS NULL");
            $pdo->exec("UPDATE users SET quick_pin = '2222' WHERE email = 'camarera@pos.do' AND quick_pin IS NULL");
            $pdo->exec("UPDATE users SET quick_pin = '3333' WHERE email = 'cocina@pos.do' AND quick_pin IS NULL");
        }

        // Sembrar tokens únicos por mesa según tables_count
        $stmtBizTbl = $pdo->query("SELECT id, tables_count FROM businesses");
        foreach ($stmtBizTbl->fetchAll() as $bizRow) {
            $bId = (int)$bizRow['id'];
            $tCount = max(1, min(60, (int)($bizRow['tables_count'] ?: 15)));
            $stmtInsTbl = $pdo->prepare("INSERT IGNORE INTO restaurant_tables (business_id, table_number, qr_token, is_active) VALUES (?, ?, ?, 1)");
            for ($n = 1; $n <= $tCount; $n++) {
                $stmtInsTbl->execute([$bId, $n, bin2hex(random_bytes(6))]);
            }
        }
    }
}
