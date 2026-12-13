-- ==========================================================
-- Sistema POS Comercial Profesional (Multinegocio & DGII - RD)
-- Base de Datos MySQL / MariaDB (Compatible con Laragon / XAMPP)
-- ==========================================================

CREATE DATABASE IF NOT EXISTS pos_pro_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pos_pro_db;

-- 1. Tabla de Negocios (Multi-Tenant / Inquilinos)
CREATE TABLE IF NOT EXISTS businesses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    business_name VARCHAR(150) NOT NULL,
    trade_name VARCHAR(150) DEFAULT NULL,
    rnc VARCHAR(20) UNIQUE NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    currency VARCHAR(10) DEFAULT 'DOP',
    tax_rate DECIMAL(5,2) DEFAULT 18.00, -- ITBIS 18% RD
    dgii_enabled TINYINT(1) DEFAULT 0,
    dgii_environment ENUM('test', 'production') DEFAULT 'test',
    dgii_certificate_path VARCHAR(255) DEFAULT NULL,
    dgii_certificate_password VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Sucursales
CREATE TABLE IF NOT EXISTS branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
);

-- 3. Roles y Permisos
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
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- 4. Categorías y Marcas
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

-- 5. Productos y Lotes (Soporte FEFO / Vencimientos)
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    category_id INT DEFAULT NULL,
    brand_id INT DEFAULT NULL,
    barcode VARCHAR(100) NOT NULL,
    name VARCHAR(150) NOT NULL,
    cost_price DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
    sale_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    wholesale_price DECIMAL(12,2) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    min_stock INT DEFAULT 5,
    unit_measure VARCHAR(20) DEFAULT 'UN',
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

-- 6. Clientes y Proveedores (DGII RNC / Cédula)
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

-- 7. Caja y Turnos (Arqueo)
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

-- 8. Ventas, Items y Pagos (Transaccional Atómico)
CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    branch_id INT DEFAULT NULL,
    customer_id INT DEFAULT NULL,
    user_id INT NOT NULL,
    cash_register_id INT DEFAULT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    tax_total DECIMAL(12,2) NOT NULL,
    discount DECIMAL(12,2) DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'transfer', 'credit', 'mixed') NOT NULL,
    ecf_type VARCHAR(5) DEFAULT '32', -- 31: Credito Fiscal, 32: Consumo, etc.
    ecf_ncf VARCHAR(30) DEFAULT NULL,
    ecf_cufe VARCHAR(255) DEFAULT NULL,
    ecf_qr_url TEXT DEFAULT NULL,
    ecf_status ENUM('pending', 'approved', 'rejected', 'offline_queued') DEFAULT 'approved',
    status ENUM('completed', 'cancelled') DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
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

-- 9. Cola de Sincronización e-CF (Offline Queue para DGII)
CREATE TABLE IF NOT EXISTS dgii_ecf_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    sale_id INT NOT NULL,
    payload_xml LONGTEXT NOT NULL,
    attempts INT DEFAULT 0,
    last_error TEXT DEFAULT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
);

-- 10. Movimientos de Inventario (Kardex Auditable)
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

-- ==========================================================
-- Semillas Iniciales (Datos de Prueba RD)
-- ==========================================================

INSERT INTO roles (name, description) VALUES
('Administrador', 'Control total del sistema y configuración fiscal'),
('Supervisor', 'Supervisión de cajas, anulaciones y reportes'),
('Cajero', 'Operación exclusiva del punto de venta (POS)');

INSERT INTO businesses (business_name, trade_name, rnc, address, phone, email, dgii_enabled) VALUES
('Comercial Don Juan SRL', 'Colmado Don Juan', '130999991', 'Av. 27 de Febrero, Santo Domingo', '809-555-1234', 'ventas@donjuan.do', 1);

INSERT INTO branches (business_id, name, address) VALUES
(1, 'Sucursal Principal - Distrito Nacional', 'Av. 27 de Febrero #45, Santo Domingo');

INSERT INTO users (business_id, branch_id, role_id, name, email, password) VALUES
(1, 1, 1, 'Administrador General', 'admin@pos.do', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); -- password: password

INSERT INTO categories (business_id, name, description) VALUES
(1, 'Bebidas y Refrescos', 'Agua, jugos y gaseosas'),
(1, 'Abarrotes', 'Arroz, aceite, habichuelas y enlatados'),
(1, 'Lácteos y Embutidos', 'Quesos, salami y leche');

INSERT INTO products (business_id, category_id, barcode, name, cost_price, sale_price, stock, unit_measure) VALUES
(1, 1, '7461234567890', 'Presidente Light 355ml', 75.0000, 110.00, 120, 'UN'),
(1, 1, '7461234567891', 'Agua Planeta Azul 500ml', 12.0000, 25.00, 200, 'UN'),
(1, 2, '7461234567892', 'Arroz Premium 5lb', 160.0000, 220.00, 50, 'UN'),
(1, 3, '7461234567893', 'Salami Induveca Super Especial 2lb', 180.0000, 260.00, 40, 'UN');

INSERT INTO customers (business_id, business_name, rnc_cedula, type, email, phone) VALUES
(1, 'Consumidor Final', '000000000', 'cedula', 'ventas@pos.do', '809-000-0000'),
(1, 'Empresa Cliente SRL', '101000001', 'rnc', 'facturacion@empresa.do', '809-555-9876');

INSERT INTO cash_registers (business_id, branch_id, user_id, opening_amount, status) VALUES
(1, 1, 1, 5000.00, 'open');
