<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/sesion.php';
require_once __DIR__ . '/../src/conexion.php';

requerirAdmin();

$ctx = contextoListado($_GET);
$urlListado = urlListado($ctx);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    guardarMensajeFlash('danger', 'Identificador de aspirante no válido.');
    redirigir($urlListado);
}

$aspirante = null;
$carreras = [];
$turnos = [];
$generos = [];

try {
    $pdo = obtenerConexion();

    $carreras = $pdo->query('SELECT id_carrera, siglas FROM carreras ORDER BY siglas ASC')->fetchAll();
    $turnos   = $pdo->query('SELECT id_turno, nombre FROM turnos ORDER BY id_turno ASC')->fetchAll();
    $generos  = $pdo->query('SELECT id_genero, nombre FROM generos ORDER BY id_genero ASC')->fetchAll();

    $sql = 'SELECT a.id_aspirante, a.curp, a.nombres, a.apellidos, a.correo,
                   a.fecha_nacimiento, a.promedio_prepa, a.id_carrera,
                   a.id_turno, a.id_genero, a.solicita_beca, a.acepta_reglamento
            FROM aspirantes AS a
            WHERE a.id_aspirante = :id AND a.activo = 1';
    $sentencia = $pdo->prepare($sql);
    $sentencia->execute([':id' => $id]);
    $aspirante = $sentencia->fetch();

    if (!$aspirante) {
        guardarMensajeFlash('warning', 'El aspirante solicitado no existe o ya fue quitado de la página.');
        redirigir($urlListado);
    }
} catch (Throwable $e) {
    $codigoError = date('Ymd-His');
    error_log("[$codigoError] Error al consultar aspirante en gestionar.php: " . $e->getMessage());
    guardarMensajeFlash('danger', 'No fue posible consultar la información del aspirante. Código: ' . $codigoError);
    redirigir($urlListado);
}

$mensaje = obtenerMensajeFlash();
?>
<!doctype html>
<html lang="es" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gestionar aspirante</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { background-color: #000000 !important; }
</style>
</head>
<body class="bg-black text-light">
<main class="container my-4" style="max-width: 820px;">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h1 class="fw-bold mb-0">Gestionar aspirante</h1>
        <span class="badge text-bg-secondary">Sesión: <?= escapar((string) $_SESSION['usuario_demo']) ?></span>
    </div>
    <p class="text-secondary mb-4">Modifica los datos del registro seleccionado y guarda los cambios.</p>

    <?= htmlMensajeFlash($mensaje) ?>

    <form id="form-actualizar" method="post" action="actualizar.php" class="card bg-dark border-secondary p-4">
        <?= campoCsrf() ?>
        <input type="hidden" name="id_aspirante" value="<?= (int) $aspirante['id_aspirante'] ?>">
        <input type="hidden" name="q" value="<?= escapar($ctx['q']) ?>">
        <input type="hidden" name="por_pagina" value="<?= escapar($ctx['por_pagina']) ?>">
        <input type="hidden" name="pagina" value="<?= (int) $ctx['pagina'] ?>">

        <div class="row g-3">
            <div class="col-md-6">
                <label for="curp" class="form-label">CURP</label>
                <input type="text" id="curp" name="curp" class="form-control bg-black text-light border-secondary text-uppercase"
                       minlength="18" maxlength="18" value="<?= escapar((string) $aspirante['curp']) ?>" required>
            </div>

            <div class="col-md-6">
                <label for="correo" class="form-label">Correo electrónico</label>
                <input type="email" id="correo" name="correo" class="form-control bg-black text-light border-secondary"
                       maxlength="120" value="<?= escapar((string) $aspirante['correo']) ?>" required>
            </div>

            <div class="col-md-6">
                <label for="nombres" class="form-label">Nombre(s)</label>
                <input type="text" id="nombres" name="nombres" class="form-control bg-black text-light border-secondary"
                       minlength="2" maxlength="80" value="<?= escapar((string) $aspirante['nombres']) ?>" required>
            </div>

            <div class="col-md-6">
                <label for="apellidos" class="form-label">Apellidos</label>
                <input type="text" id="apellidos" name="apellidos" class="form-control bg-black text-light border-secondary"
                       minlength="2" maxlength="80" value="<?= escapar((string) $aspirante['apellidos']) ?>" required>
            </div>

            <div class="col-md-4">
                <label for="fecha_nacimiento" class="form-label">Fecha de nacimiento</label>
                <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="form-control bg-black text-light border-secondary"
                       max="<?= date('Y-m-d') ?>"
                       value="<?= escapar(date('Y-m-d', strtotime((string) $aspirante['fecha_nacimiento']))) ?>" required>
            </div>

            <div class="col-md-4">
                <label for="promedio_prepa" class="form-label">Promedio de preparatoria (6.0 - 10.0)</label>
                <input type="number" id="promedio_prepa" name="promedio_prepa" class="form-control bg-black text-light border-secondary"
                       min="6" max="10" step="0.1"
                       value="<?= escapar(number_format((float) $aspirante['promedio_prepa'], 1, '.', '')) ?>" required>
            </div>

            <div class="col-md-4">
                <label for="id_carrera" class="form-label">Carrera</label>
                <select id="id_carrera" name="id_carrera" class="form-select bg-black text-light border-secondary" required>
                    <option value="">Seleccione una carrera</option>
                    <?php foreach ($carreras as $carrera): ?>
                        <option value="<?= (int) $carrera['id_carrera'] ?>"
                            <?= (int) $aspirante['id_carrera'] === (int) $carrera['id_carrera'] ? 'selected' : '' ?>>
                            <?= escapar((string) $carrera['siglas']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="id_turno" class="form-label">Turno</label>
                <select id="id_turno" name="id_turno" class="form-select bg-black text-light border-secondary" required>
                    <option value="">Seleccione un turno</option>
                    <?php foreach ($turnos as $turno): ?>
                        <option value="<?= (int) $turno['id_turno'] ?>"
                            <?= (int) $aspirante['id_turno'] === (int) $turno['id_turno'] ? 'selected' : '' ?>>
                            <?= escapar((string) $turno['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="id_genero" class="form-label">Género</label>
                <select id="id_genero" name="id_genero" class="form-select bg-black text-light border-secondary" required>
                    <option value="">Seleccione un género</option>
                    <?php foreach ($generos as $genero): ?>
                        <option value="<?= (int) $genero['id_genero'] ?>"
                            <?= (int) $aspirante['id_genero'] === (int) $genero['id_genero'] ? 'selected' : '' ?>>
                            <?= escapar((string) $genero['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="solicita_beca" class="form-label">¿Solicita beca?</label>
                <select id="solicita_beca" name="solicita_beca" class="form-select bg-black text-light border-secondary" required>
                    <option value="1" <?= (int) $aspirante['solicita_beca'] === 1 ? 'selected' : '' ?>>Sí</option>
                    <option value="0" <?= (int) $aspirante['solicita_beca'] === 0 ? 'selected' : '' ?>>No</option>
                </select>
            </div>

            <div class="col-md-6">
                <label for="acepta_reglamento" class="form-label">Reglamento</label>
                <select id="acepta_reglamento" name="acepta_reglamento" class="form-select bg-black text-light border-secondary" required>
                    <option value="1" selected>Aceptado</option>
                </select>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
            <button type="submit" form="form-eliminar" class="btn btn-danger">Quitar de la página</button>
            <a href="<?= escapar($urlListado) ?>" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>

    <form id="form-eliminar" method="post" action="eliminar.php"
          onsubmit="return confirm('¿Quitar este aspirante de la página? El registro se conserva en la base de datos.');">
        <?= campoCsrf() ?>
        <input type="hidden" name="id_aspirante" value="<?= (int) $aspirante['id_aspirante'] ?>">
        <input type="hidden" name="q" value="<?= escapar($ctx['q']) ?>">
        <input type="hidden" name="por_pagina" value="<?= escapar($ctx['por_pagina']) ?>">
        <input type="hidden" name="pagina" value="<?= (int) $ctx['pagina'] ?>">
    </form>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>