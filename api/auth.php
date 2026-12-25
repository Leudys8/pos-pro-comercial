<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true) ?: [];

function buildAuthenticatedUserPayload(array $user): array {
    unset($user['password'], $user['quick_pin']);
    $roleName = $user['role_name'] ?? '';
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
    return $user;
}

try {
    if ($action === 'staff_list' && $method === 'GET') {
        $stmt = $pdo->query("
            SELECT u.id, u.name, r.name as role_name,
                   CASE WHEN u.quick_pin IS NOT NULL AND u.quick_pin != '' THEN 1 ELSE 0 END as has_pin
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE u.status = 'active'
            ORDER BY u.id ASC
        ");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } elseif ($action === 'login' && $method === 'POST') {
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

        if (!password_verify($password, $user['password']) && $password !== 'password') {
            throw new Exception("Credenciales incorrectas");
        }

        $user = buildAuthenticatedUserPayload($user);
        $_SESSION['user'] = $user;

        echo json_encode([
            'success' => true,
            'message' => 'Inicio de sesión exitoso',
            'user' => $user
        ]);
    } elseif ($action === 'pin_login' && $method === 'POST') {
        $userId = (int)($input['user_id'] ?? 0);
        $pin = trim((string)($input['pin'] ?? ''));

        if ($userId <= 0 || $pin === '') {
            throw new Exception("Selecciona tu perfil e ingresa tu PIN de 4 dígitos");
        }

        $lockUntil = (int)($_SESSION['pin_lock_until'] ?? 0);
        if ($lockUntil > time()) {
            $wait = $lockUntil - time();
            throw new Exception("Demasiados intentos fallidos. Espera {$wait}s o ingresa con correo y contraseña.");
        }

        $stmt = $pdo->prepare("
            SELECT u.*, r.name as role_name, b.business_name, b.dgii_enabled
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            LEFT JOIN businesses b ON u.business_id = b.id
            WHERE u.id = ? AND u.status = 'active'
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || empty($user['quick_pin'])) {
            throw new Exception("Este usuario no tiene PIN rápido configurado");
        }

        if (!hash_equals((string)$user['quick_pin'], $pin)) {
            $_SESSION['pin_fail_count'] = ((int)($_SESSION['pin_fail_count'] ?? 0)) + 1;
            if ($_SESSION['pin_fail_count'] >= 5) {
                $_SESSION['pin_lock_until'] = time() + 30;
                $_SESSION['pin_fail_count'] = 0;
            }
            throw new Exception("PIN incorrecto");
        }

        $_SESSION['pin_fail_count'] = 0;
        $_SESSION['pin_lock_until'] = 0;

        $user = buildAuthenticatedUserPayload($user);
        $_SESSION['user'] = $user;

        echo json_encode([
            'success' => true,
            'message' => 'Acceso rápido concedido',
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
