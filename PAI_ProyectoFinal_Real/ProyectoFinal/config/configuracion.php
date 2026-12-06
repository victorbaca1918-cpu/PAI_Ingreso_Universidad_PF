<?php
declare(strict_types=1);

$variables = [];
foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USERNAME', 'DB_PASSWORD'] as $clave) {
    $valor = getenv($clave);
    $variables[$clave] = $valor !== false ? $valor : ($_ENV[$clave] ?? $_SERVER[$clave] ?? null);
}
$remoto = str_ends_with(strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]), '.wasmer.app')
    || count(array_filter($variables, static fn($v) => $v !== null)) > 0;
if ($remoto) {
    foreach (['DB_HOST', 'DB_NAME', 'DB_USERNAME', 'DB_PASSWORD'] as $clave) {
        if ($variables[$clave] === null || ($clave !== 'DB_PASSWORD' && $variables[$clave] === '')) {
            error_log('Variable de conexión ausente: ' . $clave);
            throw new RuntimeException('Configuración de base de datos incompleta.');
        }
    }
}
return [
    'host' => $variables['DB_HOST'] ?? '127.0.0.1',
    'port' => (int) ($variables['DB_PORT'] ?? 3306),
    'database' => $variables['DB_NAME'] ?? 'admision_universitaria',
    'charset' => 'utf8mb4',
    'username' => $variables['DB_USERNAME'] ?? 'root',
    'password' => $variables['DB_PASSWORD'] ?? '',
];
