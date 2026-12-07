<?php
// Plantilla de configuración de conexión a MySQL mediante PDO.
// Instrucciones: copiá este archivo como "conexion.php" y completá tus credenciales locales.

// Parámetros de conexión al servidor de base de datos
$host    = '127.0.0.1';
$db      = 'stock_ventas_db';
$user    = 'tu_usuario_mysql';
$pass    = 'tu_password_mysql';
$charset = 'utf8mb4';

// Cadena DSN (Data Source Name) con codificación UTF-8 completa
$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

// Opciones recomendadas de PDO para seguridad, rendimiento y manejo de errores
$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanzar excepciones ante errores SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devolver registros como arrays asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Usar consultas preparadas nativas de MySQL
];

try {
    // Instanciar la conexión PDO compartida por todos los módulos del sistema
    $pdo = new PDO($dsn, $user, $pass, $opciones);
} catch (PDOException $e) {
    // Detener la ejecución mostrando un mensaje controlado si falla la conexión
    die('Error de conexión a la base de datos: ' . $e->getMessage());
}