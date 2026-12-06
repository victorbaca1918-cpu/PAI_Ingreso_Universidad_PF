<?php
declare(strict_types=1);
function obtenerConexion(): PDO
{
if (!class_exists('PDO') || !in_array('mysql', PDO::getAvailableDrivers(), true)) {
    error_log('Falta el controlador PDO MySQL (pdo_mysql).');
    throw new RuntimeException('Controlador MySQL no disponible.');
}
$config = require __DIR__ . '/../config/configuracion.php';
$dsn = sprintf(
'mysql:host=%s;port=%d;dbname=%s;charset=%s',
$config['host'],
$config['port'],
$config['database'],
$config['charset']
);
$opciones = [
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
PDO::ATTR_EMULATE_PREPARES => false,
];
try {
return new PDO(
$dsn,
$config['username'],
$config['password'],
$opciones
);
} catch (PDOException $e) {
error_log('Error de conexión PDO: ' . $e->getMessage());
throw new RuntimeException('No fue posible conectar con la base de datos.');
}
}