<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/Database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($method === 'GET') {
        $businessId = $_GET['business_id'] ?? 1;
        $stmt = $pdo->prepare("SELECT * FROM expenses WHERE business_id = ? ORDER BY id DESC LIMIT 50");
        $stmt->execute([$businessId]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } elseif ($method === 'POST') {
        $businessId = $input['business_id'] ?? 1;
        $userId = $input['user_id'] ?? 1;
        $concept = $input['concept'] ?? '';
        $category = $input['category'] ?? 'General';
        $amount = $input['amount'] ?? 0.00;
        $paymentMethod = $input['payment_method'] ?? 'cash';

        if (empty($concept) || $amount <= 0) {
            throw new Exception("Concepto y monto son obligatorios");
        }

        $stmt = $pdo->prepare("
            INSERT INTO expenses (business_id, user_id, concept, category, amount, payment_method)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        // Nota: Asegurarse de tener la tabla expenses o crearla si no existe. Crearemos la tabla si es necesario en database.sql o aquí de manera segura.
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS expenses (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_id INT NOT NULL,
                user_id INT NOT NULL,
                concept VARCHAR(150) NOT NULL,
                category VARCHAR(100) DEFAULT 'General',
                amount DECIMAL(12,2) NOT NULL,
                payment_method VARCHAR(50) DEFAULT 'cash',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
            )
        ");

        $stmt->execute([$businessId, $userId, $concept, $category, $amount, $paymentMethod]);
        echo json_encode(['success' => true, 'message' => 'Gasto registrado correctamente', 'id' => $pdo->lastInsertId()]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
