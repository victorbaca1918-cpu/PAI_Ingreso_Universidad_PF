<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/sesion.php';
require_once __DIR__ . '/../src/conexion.php';

requerirAdmin();

$ctx = contextoListado($_POST);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir(urlListado($ctx));
}

if (!validarCsrf($_POST['csrf_token'] ?? null)) {
    guardarMensajeFlash('danger', 'La sesión del formulario expiró o no es válida. Intenta de nuevo.');
    redirigir(urlListado($ctx));
}

$id = filter_var(trim((string) ($_POST['id_aspirante'] ?? '')), FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    guardarMensajeFlash('danger', 'El identificador del aspirante no es válido.');
    redirigir(urlListado($ctx));
}

try {
    $pdo = obtenerConexion();

    $sentencia = $pdo->prepare('UPDATE aspirantes SET activo = 0 WHERE id_aspirante = :id AND activo = 1');
    $sentencia->execute([':id' => $id]);

    if ($sentencia->rowCount() === 1) {
        guardarMensajeFlash('success', 'El aspirante fue quitado de la página correctamente.');
    } else {
        guardarMensajeFlash('warning', 'El aspirante no existe o ya había sido quitado.');
    }
} catch (Throwable $e) {
    $codigoError = date('Ymd-His');
    error_log("[$codigoError] Error en eliminar.php: " . $e->getMessage());
    guardarMensajeFlash('danger', 'No fue posible quitar el registro. Código: ' . $codigoError);
}

redirigir(urlListado($ctx));