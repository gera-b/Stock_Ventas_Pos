
<?php
// Configuración centralizada de conexión a MySQL mediante PDO

// Parámetros de conexión para entorno local (XAMPP)
$host    = '127.0.0.1';
$db      = 'stock_ventas_db';
$user    = 'root';
$pass    = '';
$charset = 'utf8mb4';

// Cadena DSN (Data Source Name) con codificación UTF-8 completa
$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

// Opciones recomendadas de PDO para seguridad y depuración clara
$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanzar excepciones ante errores SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devolver filas como arrays asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Usar consultas preparadas nativas de MySQL
];

try {
    // Crear la instancia PDO compartida por toda la aplicación
    $pdo = new PDO($dsn, $user, $pass, $opciones);
} catch (PDOException $e) {
    // Detener la ejecución mostrando un mensaje claro si falla la conexión
    die('Error de conexión a la base de datos: ' . $e->getMessage());
}