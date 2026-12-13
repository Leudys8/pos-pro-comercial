<?php
/**
 * Configuración de Conexión a Base de Datos (PDO)
 * Compatible con Laragon y XAMPP
 */

$host = 'localhost';
$dbname = 'pos_dgi_db';
$username = 'root';
$password = ''; // Por defecto en Laragon y XAMPP está vacío

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die(json_encode([
        "error" => "Error de conexión a la base de datos: " . $e->getMessage()
    ]));
}
