<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($method === 'GET') {
        $businessId = $_GET['business_id'] ?? 1;
        $action = $_GET['action'] ?? '';

        if ($action === 'roles') {
            $stmt = $pdo->query("SELECT * FROM roles ORDER BY id ASC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } else {
            $stmt = $pdo->prepare("
                SELECT u.id, u.business_id, u.branch_id, u.role_id, u.name, u.email, u.quick_pin, u.status, u.created_at, r.name as role_name
                FROM users u
                LEFT JOIN roles r ON u.role_id = r.id
                WHERE u.business_id = ?
                ORDER BY u.id ASC
            ");
            $stmt->execute([$businessId]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        }
    } elseif ($method === 'POST') {
        $businessId = $input['business_id'] ?? 1;
        $branchId = $input['branch_id'] ?? 1;
        $roleId = $input['role_id'] ?? 3; // Default Cajero
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = trim($input['password'] ?? '');
        $quickPin = trim((string)($input['quick_pin'] ?? ''));
        $status = $input['status'] ?? 'active';

        if (empty($name) || empty($email) || empty($password)) {
            throw new Exception("Nombre, correo y contraseña son obligatorios");
        }
        if ($quickPin !== '' && !preg_match('/^\d{4}$/', $quickPin)) {
            throw new Exception("El PIN rápido debe ser exactamente de 4 dígitos numéricos");
        }

        // Verificar si el correo ya existe
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmtCheck->execute([$email]);
        if ($stmtCheck->fetch()) {
            throw new Exception("El correo electrónico ya está registrado");
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO users (business_id, branch_id, role_id, name, email, password, quick_pin, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$businessId, $branchId, $roleId, $name, $email, $passwordHash, $quickPin !== '' ? $quickPin : null, $status]);

        echo json_encode(['success' => true, 'message' => 'Usuario registrado exitosamente', 'id' => $pdo->lastInsertId()]);
    } elseif ($method === 'PUT') {
        $id = $input['id'] ?? null;
        if (!$id) throw new Exception("ID de usuario no proporcionado");

        $roleId = $input['role_id'] ?? 3;
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = trim($input['password'] ?? '');
        $quickPin = trim((string)($input['quick_pin'] ?? ''));
        $status = $input['status'] ?? 'active';

        if (empty($name) || empty($email)) {
            throw new Exception("Nombre y correo son obligatorios");
        }
        if ($quickPin !== '' && !preg_match('/^\d{4}$/', $quickPin)) {
            throw new Exception("El PIN rápido debe ser exactamente de 4 dígitos numéricos");
        }

        // Verificar correo único excluyendo el mismo usuario
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmtCheck->execute([$email, $id]);
        if ($stmtCheck->fetch()) {
            throw new Exception("El correo electrónico pertenece a otro usuario");
        }

        if (!empty($password)) {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                UPDATE users
                SET role_id = ?, name = ?, email = ?, password = ?, quick_pin = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([$roleId, $name, $email, $passwordHash, $quickPin !== '' ? $quickPin : null, $status, $id]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE users
                SET role_id = ?, name = ?, email = ?, quick_pin = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([$roleId, $name, $email, $quickPin !== '' ? $quickPin : null, $status, $id]);
        }

        echo json_encode(['success' => true, 'message' => 'Usuario actualizado correctamente']);
    } elseif ($method === 'DELETE') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception("ID de usuario no proporcionado");

        // No permitir eliminar al usuario ID 1 principal
        if ((int)$id === 1) {
            throw new Exception("No se puede eliminar al Administrador principal del sistema");
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Usuario eliminado correctamente']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
