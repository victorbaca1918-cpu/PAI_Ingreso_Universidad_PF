<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/sesion.php';
require_once __DIR__ . '/../src/conexion.php';

requerirAdmin();

$errores = [];
$carreras = [];
$turnos = [];
$generos = [];
$datos = [
    'curp' => '', 'nombres' => '', 'apellidos' => '', 'correo' => '',
    'fecha_nacimiento' => '', 'promedio_prepa' => '', 'id_carrera' => '',
    'id_turno' => '', 'id_genero' => '', 'solicita_beca' => '', 'acepta_reglamento' => '',
];

try {
    $pdo = obtenerConexion();
    $carreras = $pdo->query('SELECT id_carrera, siglas, nombre FROM carreras ORDER BY nombre')->fetchAll();
    $turnos   = $pdo->query('SELECT id_turno, nombre FROM turnos ORDER BY id_turno')->fetchAll();
    $generos  = $pdo->query('SELECT id_genero, nombre FROM generos ORDER BY id_genero')->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($datos as $campo => $_) {
            $datos[$campo] = trim((string) ($_POST[$campo] ?? ''));
        }
        $datos['curp'] = strtoupper($datos['curp']);
        $datos['correo'] = strtolower($datos['correo']);

        if (!validarCsrf($_POST['csrf_token'] ?? null)) {
            $errores[] = 'La sesión del formulario expiró o no es válida. Intenta enviarlo nuevamente.';
        }
        if (!preg_match('/^[A-Z0-9]{18}$/', $datos['curp'])) {
            $errores[] = 'La CURP debe tener exactamente 18 caracteres alfanuméricos.';
        }
        if (longitudUtf8($datos['nombres']) < 2 || longitudUtf8($datos['nombres']) > 80) {
            $errores[] = 'El nombre debe tener entre 2 y 80 caracteres.';
        }
        if (longitudUtf8($datos['apellidos']) < 2 || longitudUtf8($datos['apellidos']) > 80) {
            $errores[] = 'Los apellidos deben tener entre 2 y 80 caracteres.';
        }
        if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) || longitudUtf8($datos['correo']) > 120) {
            $errores[] = 'El correo electrónico no es válido (máximo 120 caracteres).';
        }
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $datos['fecha_nacimiento']);
        if (!$fecha || $fecha->format('Y-m-d') !== $datos['fecha_nacimiento'] || $fecha > new DateTimeImmutable('today')) {
            $errores[] = 'La fecha de nacimiento no es válida.';
        }
        if (!is_numeric($datos['promedio_prepa']) || (float) $datos['promedio_prepa'] < 6.0 || (float) $datos['promedio_prepa'] > 10.0) {
            $errores[] = 'El promedio debe estar entre 6.0 y 10.0.';
        }
        if (!in_array($datos['id_carrera'], array_map('strval', array_column($carreras, 'id_carrera')), true)) {
            $errores[] = 'Selecciona una carrera.';
        }
        if (!in_array($datos['id_turno'], array_map('strval', array_column($turnos, 'id_turno')), true)) {
            $errores[] = 'Selecciona un turno.';
        }
        if (!in_array($datos['id_genero'], array_map('strval', array_column($generos, 'id_genero')), true)) {
            $errores[] = 'Selecciona un género.';
        }
        if ($datos['acepta_reglamento'] !== '1') {
            $errores[] = 'Debes aceptar el reglamento y la política de privacidad.';
        }

        if (!$errores) {
            try {
                $sql = 'INSERT INTO aspirantes
                        (curp, nombres, apellidos, correo, fecha_nacimiento, promedio_prepa,
                         id_carrera, id_turno, id_genero, solicita_beca, acepta_reglamento, activo)
                        VALUES (:curp, :nombres, :apellidos, :correo, :fecha_nacimiento, :promedio_prepa,
                                :id_carrera, :id_turno, :id_genero, :solicita_beca, 1, 1)';
                $pdo->prepare($sql)->execute([
                    ':curp'             => $datos['curp'],
                    ':nombres'          => $datos['nombres'],
                    ':apellidos'        => $datos['apellidos'],
                    ':correo'           => $datos['correo'],
                    ':fecha_nacimiento' => $datos['fecha_nacimiento'],
                    ':promedio_prepa'   => (float) $datos['promedio_prepa'],
                    ':id_carrera'       => (int) $datos['id_carrera'],
                    ':id_turno'         => (int) $datos['id_turno'],
                    ':id_genero'        => (int) $datos['id_genero'],
                    ':solicita_beca'    => $datos['solicita_beca'] === '1' ? 1 : 0,
                ]);
                guardarMensajeFlash('success', '¡Solicitud registrada correctamente! Aparece al inicio de la tabla.');
                redirigir('index.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errores[] = str_contains($e->getMessage(), 'correo')
                        ? 'Ya existe una solicitud registrada con ese correo electrónico.'
                        : 'Ya existe una solicitud registrada con esa CURP.';
                } else {
                    throw $e;
                }
            }
        }
    }
} catch (Throwable $e) {
    $codigoError = date('Ymd-His');
    error_log("[$codigoError] Error en insert.php: " . $e->getMessage());
    $errores[] = 'No fue posible procesar la información. Código: ' . $codigoError;
}

$mensaje = obtenerMensajeFlash();
?>
<!doctype html>
<html lang="es" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registro de Admisión Universitaria</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { background-color: #000000 !important; }
</style>
</head>
<body class="bg-black text-light">
<main class="container my-4" style="max-width: 820px;">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h1 class="fw-bold mb-0">Registro de Admisión Universitaria</h1>
        <span class="badge text-bg-secondary">Sesión: <?= escapar((string) $_SESSION['usuario_demo']) ?></span>
    </div>
    <p class="text-secondary mb-4">Llena todos los datos para iniciar el trámite de ingreso. Los campos con * son obligatorios.</p>

    <?= htmlMensajeFlash($mensaje) ?>

    <?php if ($errores): ?>
        <div class="alert alert-danger border-start border-5 border-danger">
            <ul class="mb-0">
                <?php foreach ($errores as $error): ?>
                    <li><?= escapar($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="insert.php" class="card bg-dark border-secondary p-4">
        <?= campoCsrf() ?>
        <div class="row g-3">

            <div class="col-12">
                <label for="curp" class="form-label">CURP *</label>
                <input type="text" class="form-control bg-black text-light border-secondary text-uppercase" id="curp" name="curp"
                       minlength="18" maxlength="18" placeholder="18 caracteres" required
                       value="<?= escapar($datos['curp']) ?>">
            </div>

            <div class="col-md-6">
                <label for="nombres" class="form-label">Nombre(s) *</label>
                <input type="text" class="form-control bg-black text-light border-secondary" id="nombres" name="nombres"
                       minlength="2" maxlength="80" required value="<?= escapar($datos['nombres']) ?>">
            </div>
            <div class="col-md-6">
                <label for="apellidos" class="form-label">Apellidos *</label>
                <input type="text" class="form-control bg-black text-light border-secondary" id="apellidos" name="apellidos"
                       minlength="2" maxlength="80" required value="<?= escapar($datos['apellidos']) ?>">
            </div>

            <div class="col-md-6">
                <label for="correo" class="form-label">Correo electrónico *</label>
                <input type="email" class="form-control bg-black text-light border-secondary" id="correo" name="correo"
                       maxlength="120" required value="<?= escapar($datos['correo']) ?>">
            </div>
            <div class="col-md-6">
                <label for="fecha_nacimiento" class="form-label">Fecha de nacimiento *</label>
                <input type="date" class="form-control bg-black text-light border-secondary" id="fecha_nacimiento" name="fecha_nacimiento"
                       max="<?= date('Y-m-d') ?>" required value="<?= escapar($datos['fecha_nacimiento']) ?>">
            </div>

            <div class="col-md-4">
                <label for="promedio_prepa" class="form-label">Promedio de preparatoria (6.0 - 10.0) *</label>
                <input type="number" class="form-control bg-black text-light border-secondary" id="promedio_prepa" name="promedio_prepa"
                       min="6" max="10" step="0.1" required value="<?= escapar($datos['promedio_prepa']) ?>">
            </div>
            <div class="col-md-5">
                <label for="id_carrera" class="form-label">Carrera a ingresar *</label>
                <select class="form-select bg-black text-light border-secondary" id="id_carrera" name="id_carrera" required>
                    <option value="">-- Seleccione una carrera --</option>
                    <?php foreach ($carreras as $c): ?>
                        <option value="<?= (int) $c['id_carrera'] ?>" <?= $datos['id_carrera'] === (string) $c['id_carrera'] ? 'selected' : '' ?>>
                            <?= escapar($c['siglas'] . ' - ' . $c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="id_turno" class="form-label">Turno preferido *</label>
                <select class="form-select bg-black text-light border-secondary" id="id_turno" name="id_turno" required>
                    <option value="">-- Seleccione --</option>
                    <?php foreach ($turnos as $t): ?>
                        <option value="<?= (int) $t['id_turno'] ?>" <?= $datos['id_turno'] === (string) $t['id_turno'] ? 'selected' : '' ?>>
                            <?= escapar((string) $t['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12">
                <fieldset class="border border-secondary rounded p-3">
                    <legend class="float-none w-auto px-2 fs-6">Género *</legend>
                    <?php foreach ($generos as $g): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="id_genero"
                                   id="genero<?= (int) $g['id_genero'] ?>" value="<?= (int) $g['id_genero'] ?>" required
                                   <?= $datos['id_genero'] === (string) $g['id_genero'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="genero<?= (int) $g['id_genero'] ?>"><?= escapar((string) $g['nombre']) ?></label>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
            </div>

            <div class="col-12">
                <fieldset class="border border-secondary rounded p-3">
                    <legend class="float-none w-auto px-2 fs-6">Opciones adicionales</legend>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="solicita_beca" name="solicita_beca" value="1"
                               <?= $datos['solicita_beca'] === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="solicita_beca">Solicitar estudio socioeconómico para Beca Académica (opcional)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="acepta_reglamento" name="acepta_reglamento" value="1" required
                               <?= $datos['acepta_reglamento'] === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="acepta_reglamento">Acepto el reglamento y la política de privacidad de la Universidad. *</label>
                    </div>
                </fieldset>
            </div>

            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Enviar solicitud de ingreso</button>
                <a href="index.php" class="btn btn-outline-secondary">Ver aspirantes registrados</a>
            </div>
        </div>
    </form>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>