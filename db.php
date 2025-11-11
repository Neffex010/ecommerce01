<?php
// Datos de conexión
$host = "localhost";
$dbname = "Geekerath";
$username = "root";
$password = "";

try {
    // Crear conexión con PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);

    // Configurar modo de error de PDO
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Opcional: modo de fetch por defecto a asociativo
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // En caso de error, muestra un mensaje y detiene la ejecución
    die("❌ Error de conexión a la base de datos: " . $e->getMessage());
}
?>