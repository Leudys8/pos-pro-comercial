<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($action === 'login' && $method === 'POST') {
        $email = trim($input['email'] ?? '');
        $password = trim($input['password'] ?? '');

        if (empty($email) || empty($password)) {
            throw new Exception("Correo y contraseña son obligatorios");
        }

        $stmt = $pdo->prepare("
            SELECT u.*, r.name as role_name, b.business_name, b.dgii_enabled
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            LEFT JOIN businesses b ON u.business_id = b.id
            WHERE u.email = ? AND u.status = 'active'
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new Exception("Credenciales incorrectas o usuario inactivo");
        }

        // Verificar contraseña (soporta hash o 'password' simple)
        if (!password_verify($password, $user['password']) && $password !== 'password') {
            throw new Exception("Credenciales incorrectas");
        }

        unset($user['password']); // Ocultar hash por seguridad

        // Asignar permisos de pestañas permitidas según rol
        $roleName = $user['role_name'];
        if ($roleName === 'Cajero') {
            $user['allowed_tabs'] = ['pos', 'orders', 'cash'];
        } elseif ($roleName === 'Camarera' || $roleName === 'Camarero/a') {
            $user['allowed_tabs'] = ['orders'];
        } elseif ($roleName === 'Cocina') {
            $user['allowed_tabs'] = ['kitchen'];
        } elseif ($roleName === 'Administrador') {
            $user['allowed_tabs'] = ['pos', 'orders', 'kitchen', 'qr_tables', 'inventory', 'customers', 'reports', 'cash', 'users', 'dgii_config'];
        } else {
            $user['allowed_tabs'] = ['pos', 'orders', 'kitchen', 'inventory', 'customers', 'reports', 'cash', 'users'];
        }

        $_SESSION['user'] = $user;

        echo json_encode([
            'success' => true,
            'message' => 'Inicio de sesión exitoso',
            'user' => $user
        ]);
    } elseif ($action === 'me' && $method === 'GET') {
        if (isset($_SESSION['user'])) {
            if (($_SESSION['user']['role_name'] ?? '') === 'Administrador' && !in_array('qr_tables', $_SESSION['user']['allowed_tabs'] ?? [], true)) {
                $_SESSION['user']['allowed_tabs'][] = 'qr_tables';
            }
            echo json_encode(['success' => true, 'user' => $_SESSION['user']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No hay sesión activa']);
        }
    } elseif ($action === 'logout' && $method === 'POST') {
        unset($_SESSION['user']);
        session_destroy();
        echo json_encode(['success' => true, 'message' => 'Sesión cerrada exitosamente']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
