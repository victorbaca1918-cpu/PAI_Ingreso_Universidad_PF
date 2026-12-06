<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/sesion.php';
require_once __DIR__ . '/../src/conexion.php';

requerirAdmin();

$ctx = contextoListado($_POST);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir(urlListado($ctx));
}

$campos = [
    'id_aspirante', 'curp', 'nombres', 'apellidos', 'correo', 'fecha_nacimiento',
    'promedio_prepa', 'id_carrera', 'id_turno', 'id_genero', 'solicita_beca', 'acepta_reglamento',
];
$datos = [];
foreach ($campos as $campo) {
    $datos[$campo] = trim((string) ($_POST[$campo] ?? ''));
}

$idAspirante = filter_var($datos['id_aspirante'], FILTER_VALIDATE_INT) !== false
    ? (int) $datos['id_aspirante']
    : 0;

$urlGestionar = 'gestionar.php?' . http_build_query([
    'id'         => $idAspirante,
    'q'          => $ctx['q'],
    'por_pagina' => $ctx['por_pagina'],
    'pagina'     => $ctx['pagina'],
]);

if (!validarCsrf($_POST['csrf_token'] ?? null)) {
    guardarMensajeFlash('danger', 'La sesión del formulario expiró o no es válida. Intenta de nuevo.');
    redirigir($idAspirante > 0 ? $urlGestionar : urlListado($ctx));
}

$errores = [];

if ($idAspirante <= 0) {
    $errores[] = 'El identificador del aspirante no es válido.';
}
if (!preg_match('/^[A-Z0-9]{18}$/i', $datos['curp'])) {
    $errores[] = 'La CURP debe contener exactamente 18 caracteres alfanuméricos.';
}
if (longitudUtf8($datos['nombres']) < 2 || longitudUtf8($datos['nombres']) > 80) {
    $errores[] = 'El nombre debe tener entre 2 y 80 caracteres.';
}
if (longitudUtf8($datos['apellidos']) < 2 || longitudUtf8($datos['apellidos']) > 80) {
    $errores[] = 'Los apellidos deben tener entre 2 y 80 caracteres.';
}
if (filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) === false || longitudUtf8($datos['correo']) > 120) {
    $errores[] = 'Ingrese un correo electrónico válido (máximo 120 caracteres).';
}
$fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $datos['fecha_nacimiento']);
if (!$fecha || $fecha->format('Y-m-d') !== $datos['fecha_nacimiento'] || $fecha > new DateTimeImmutable('today')) {
    $errores[] = 'Ingrese una fecha de nacimiento válida.';
}
if (filter_var($datos['promedio_prepa'], FILTER_VALIDATE_FLOAT) === false) {
    $errores[] = 'El promedio debe ser un número válido.';
} elseif ((float) $datos['promedio_prepa'] < 6.0 || (float) $datos['promedio_prepa'] > 10.0) {
    $errores[] = 'El promedio debe estar entre 6.0 y 10.0.';
}
foreach (['id_carrera' => 'una carrera', 'id_turno' => 'un turno', 'id_genero' => 'un género'] as $campo => $nombre) {
    if (filter_var($datos[$campo], FILTER_VALIDATE_INT) === false || (int) $datos[$campo] <= 0) {
        $errores[] = "Seleccione $nombre válido.";
    }
}
if (!in_array($datos['solicita_beca'], ['0', '1'], true)) {
    $errores[] = 'El valor de solicitud de beca no es válido.';
}
if ($datos['acepta_reglamento'] !== '1') {
    $errores[] = 'El aspirante debe mantener aceptado el reglamento y la política de privacidad.';
}

if ($errores) {
    guardarMensajeFlash('danger', implode(' ', $errores));
    redirigir($idAspirante > 0 ? $urlGestionar : urlListado($ctx));
}

try {
    $pdo = obtenerConexion();

    $existe = $pdo->prepare('SELECT COUNT(*) FROM aspirantes WHERE id_aspirante = :id AND activo = 1');
    $existe->execute([':id' => $idAspirante]);
    if ((int) $existe->fetchColumn() === 0) {
        guardarMensajeFlash('warning', 'El aspirante ya no está disponible.');
        redirigir(urlListado($ctx));
    }

    $catalogos = [
        'carreras' => ['id_carrera', 'La carrera seleccionada no existe.'],
        'turnos'   => ['id_turno', 'El turno seleccionado no existe.'],
        'generos'  => ['id_genero', 'El género seleccionado no existe.'],
    ];
    foreach ($catalogos as $tabla => [$columna, $mensajeError]) {
        $sentenciaCat = $pdo->prepare("SELECT COUNT(*) FROM $tabla WHERE $columna = :id");
        $sentenciaCat->execute([':id' => (int) $datos[$columna]]);
        if ((int) $sentenciaCat->fetchColumn() === 0) {
            $errores[] = $mensajeError;
        }
    }
    if ($errores) {
        guardarMensajeFlash('danger', implode(' ', $errores));
        redirigir($urlGestionar);
    }

    $sql = 'UPDATE aspirantes
            SET curp              = :curp,
                nombres           = :nombres,
                apellidos         = :apellidos,
                correo            = :correo,
                fecha_nacimiento  = :fecha_nacimiento,
                promedio_prepa    = :promedio_prepa,
                id_carrera        = :id_carrera,
                id_turno          = :id_turno,
                id_genero         = :id_genero,
                solicita_beca     = :solicita_beca,
                acepta_reglamento = 1
            WHERE id_aspirante = :id_aspirante AND activo = 1';

    $pdo->prepare($sql)->execute([
        ':id_aspirante'     => $idAspirante,
        ':curp'             => strtoupper($datos['curp']),
        ':nombres'          => $datos['nombres'],
        ':apellidos'        => $datos['apellidos'],
        ':correo'           => strtolower($datos['correo']),
        ':fecha_nacimiento' => $datos['fecha_nacimiento'],
        ':promedio_prepa'   => (float) $datos['promedio_prepa'],
        ':id_carrera'       => (int) $datos['id_carrera'],
        ':id_turno'         => (int) $datos['id_turno'],
        ':id_genero'        => (int) $datos['id_genero'],
        ':solicita_beca'    => (int) $datos['solicita_beca'],
    ]);

    guardarMensajeFlash('success', 'El aspirante fue actualizado correctamente.');
    redirigir(urlListado($ctx));
} catch (PDOException $e) {
    $codigoError = date('Ymd-His');
    error_log("[$codigoError] Error PDO en actualizar.php: " . $e->getMessage());
    if ($e->getCode() === '23000') {
        guardarMensajeFlash('danger', 'No se actualizó: la CURP o el correo ya pertenecen a otro aspirante.');
    } else {
        guardarMensajeFlash('danger', 'No fue posible actualizar el registro. Código: ' . $codigoError);
    }
    redirigir($urlGestionar);
} catch (Throwable $e) {
    $codigoError = date('Ymd-His');
    error_log("[$codigoError] Error en actualizar.php: " . $e->getMessage());
    guardarMensajeFlash('danger', 'No fue posible procesar la actualización. Código: ' . $codigoError);
    redirigir($urlGestionar);
}