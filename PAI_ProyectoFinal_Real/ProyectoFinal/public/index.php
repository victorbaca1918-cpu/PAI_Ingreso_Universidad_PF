<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/sesion.php';
require_once __DIR__ . '/../src/conexion.php';

requerirLogin();

$ctx = contextoListado($_GET);
$q = $ctx['q'];
$porPagina = $ctx['por_pagina'];
$pagina = $ctx['pagina'];

$aspirantes = [];
$totalRegistros = 0;
$totalPaginas = 1;
$errorPublico = '';

try {
    $pdo = obtenerConexion();

    $from = " FROM aspirantes AS a
              INNER JOIN carreras AS c ON c.id_carrera = a.id_carrera
              INNER JOIN turnos AS t ON t.id_turno = a.id_turno
              INNER JOIN generos AS g ON g.id_genero = a.id_genero
              WHERE a.activo = 1";
    if ($q !== '') {
        $from .= " AND (a.curp LIKE :curp OR CONCAT(a.nombres, ' ', a.apellidos) LIKE :nombre_completo)";
    }
    $termino = '%' . $q . '%';

    // 1) Total de registros visibles
    $sentenciaTotal = $pdo->prepare('SELECT COUNT(*)' . $from);
    if ($q !== '') {
        $sentenciaTotal->bindValue(':curp', $termino, PDO::PARAM_STR);
        $sentenciaTotal->bindValue(':nombre_completo', $termino, PDO::PARAM_STR);
    }
    $sentenciaTotal->execute();
    $totalRegistros = (int) $sentenciaTotal->fetchColumn();

    // 2) Ajustar la página al rango válido
    if ($porPagina === 'todos') {
        $totalPaginas = 1;
        $pagina = 1;
    } else {
        $totalPaginas = max(1, (int) ceil($totalRegistros / (int) $porPagina));
        $pagina = min($pagina, $totalPaginas);
    }

    // 3) Consultar la página actual
    $sql = "SELECT a.id_aspirante, a.curp, a.nombres, a.apellidos, a.correo,
                   a.fecha_nacimiento, a.promedio_prepa,
                   c.siglas AS carrera, t.nombre AS turno, g.nombre AS genero,
                   a.solicita_beca, a.acepta_reglamento, a.fecha_registro"
         . $from
         . " ORDER BY a.id_aspirante DESC";
    if ($porPagina !== 'todos') {
        $sql .= " LIMIT :limite OFFSET :desplazamiento";
    }

    $sentencia = $pdo->prepare($sql);
    if ($q !== '') {
        $sentencia->bindValue(':curp', $termino, PDO::PARAM_STR);
        $sentencia->bindValue(':nombre_completo', $termino, PDO::PARAM_STR);
    }
    if ($porPagina !== 'todos') {
        $sentencia->bindValue(':limite', (int) $porPagina, PDO::PARAM_INT);
        $sentencia->bindValue(':desplazamiento', ($pagina - 1) * (int) $porPagina, PDO::PARAM_INT);
    }
    $sentencia->execute();
    $aspirantes = $sentencia->fetchAll();
} catch (Throwable $e) {
    $codigoError = date('Ymd-His');
    error_log("[$codigoError] Error en index.php: " . $e->getMessage());
    $errorPublico = 'No fue posible consultar la información. Código: ' . $codigoError;
}

$ctx['pagina'] = $pagina;
$mensaje = obtenerMensajeFlash();
$rolActivo = esAdmin() ? 'Admin' : 'Visualizador';

function urlPagina(string $q, string $porPagina, int $pagina): string
{
    $parametros = [];
    if ($q !== '') {
        $parametros['q'] = $q;
    }
    $parametros['por_pagina'] = $porPagina;
    $parametros['pagina'] = $pagina;
    return 'index.php?' . http_build_query($parametros);
}
?>
<!doctype html>
<html lang="es" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Aspirantes de Admisión Universitaria</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { background-color: #000000 !important; }

    .tabla-compacta th,
    .tabla-compacta td {
        white-space: nowrap;
        padding: 0.35rem 0.65rem;
        font-size: 0.875rem;
    }

    .tabla-compacta td code {
        color: #f783ac;
        font-size: 0.85rem;
    }
</style>
</head>
<body class="bg-black text-light">
<main class="container-fluid px-4 my-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
            <h1 class="fw-bold mb-1">Aspirantes de Admisión Universitaria</h1>
            <p class="text-secondary mb-0">Consulta los aspirantes que ya iniciaron su trámite de ingreso.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge text-bg-secondary">Sesión: <?= escapar((string) $_SESSION['usuario_demo']) ?></span>
            <span class="badge <?= esAdmin() ? 'text-bg-info' : 'text-bg-warning' ?>"><?= escapar($rolActivo) ?></span>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar sesión</a>
        </div>
    </div>

    <div class="mt-3">
        <?= htmlMensajeFlash($mensaje) ?>
    </div>

    <form method="get" action="index.php" class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <label for="q" class="form-label mb-0">CURP o nombre</label>
        <input
            id="q"
            name="q"
            type="search"
            maxlength="50"
            class="form-control form-control-sm bg-dark text-light border-secondary"
            style="width: 18rem;"
            value="<?= escapar($q) ?>"
        >
        <label for="por_pagina" class="form-label mb-0 ms-2">Por página</label>
        <select id="por_pagina" name="por_pagina" class="form-select form-select-sm bg-dark text-light border-secondary" style="width: auto;">
            <?php foreach (OPCIONES_POR_PAGINA as $opcion): ?>
                <option value="<?= escapar($opcion) ?>" <?= $porPagina === $opcion ? 'selected' : '' ?>>
                    <?= $opcion === 'todos' ? 'Todos' : escapar($opcion) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary btn-sm px-3">Buscar</button>
        <a href="index.php" class="ms-1">Mostrar todos</a>
    </form>

    <?php if ($errorPublico !== ''): ?>
        <div class="alert alert-danger border-start border-5 border-danger d-inline-block py-2 px-3 mb-3">
            <?= escapar($errorPublico) ?>
        </div>
    <?php else: ?>
        <p class="mb-2">
            Aspirantes registrados: <strong><?= $totalRegistros ?></strong>
            <?php if ($porPagina !== 'todos'): ?>
                <span class="text-secondary">· Página <?= $pagina ?> de <?= $totalPaginas ?></span>
            <?php endif; ?>
        </p>

        <?php if ($aspirantes === []): ?>
            <div class="alert alert-warning border-start border-5 border-warning d-inline-block py-2 px-3">
                No existen aspirantes que coincidan con la búsqueda.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover table-sm align-middle tabla-compacta mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>CURP</th>
                            <th>Nombre(s)</th>
                            <th>Apellidos</th>
                            <th>Correo electrónico</th>
                            <th>Fecha de nacimiento</th>
                            <th>Promedio</th>
                            <th>Carrera</th>
                            <th>Turno</th>
                            <th>Género</th>
                            <th>Beca</th>
                            <th>Reglamento</th>
                            <th>Fecha de registro</th>
                            <?php if (esAdmin()): ?>
                                <th>Acciones</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aspirantes as $aspirante): ?>
                        <tr>
                            <th scope="row"><?= (int) $aspirante['id_aspirante'] ?></th>
                            <td><code><?= escapar((string) $aspirante['curp']) ?></code></td>
                            <td><?= escapar((string) $aspirante['nombres']) ?></td>
                            <td><?= escapar((string) $aspirante['apellidos']) ?></td>
                            <td><?= escapar((string) $aspirante['correo']) ?></td>
                            <td><?= escapar(date('d/m/Y', strtotime((string) $aspirante['fecha_nacimiento']))) ?></td>
                            <td><?= number_format((float) $aspirante['promedio_prepa'], 1) ?></td>
                            <td><?= escapar((string) $aspirante['carrera']) ?></td>
                            <td><?= escapar((string) $aspirante['turno']) ?></td>
                            <td><?= escapar((string) $aspirante['genero']) ?></td>
                            <td><?= (int) $aspirante['solicita_beca'] === 1 ? 'Sí' : 'No' ?></td>
                            <td><?= (int) $aspirante['acepta_reglamento'] === 1 ? 'Aceptado' : 'Pendiente' ?></td>
                            <td><?= escapar(date('d/m/Y H:i', strtotime((string) $aspirante['fecha_registro']))) ?></td>
                            <?php if (esAdmin()): ?>
                                <td>
                                    <a class="btn btn-outline-info btn-sm py-0 px-2" href="gestionar.php?<?= escapar(http_build_query([
                                        'id'         => (int) $aspirante['id_aspirante'],
                                        'q'          => $q,
                                        'por_pagina' => $porPagina,
                                        'pagina'     => $pagina,
                                    ])) ?>">
                                        Gestionar
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($porPagina !== 'todos' && $totalPaginas > 1): ?>
                <?php
                $inicio = max(1, $pagina - 2);
                $fin = min($totalPaginas, $pagina + 2);
                ?>
                <nav aria-label="Paginación de aspirantes" class="mt-3">
                    <ul class="pagination pagination-sm mb-0 flex-wrap">
                        <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= escapar(urlPagina($q, $porPagina, max(1, $pagina - 1))) ?>">Anterior</a>
                        </li>
                        <?php if ($inicio > 1): ?>
                            <li class="page-item"><a class="page-link" href="<?= escapar(urlPagina($q, $porPagina, 1)) ?>">1</a></li>
                            <?php if ($inicio > 2): ?>
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php for ($i = $inicio; $i <= $fin; $i++): ?>
                            <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                                <a class="page-link" href="<?= escapar(urlPagina($q, $porPagina, $i)) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <?php if ($fin < $totalPaginas): ?>
                            <?php if ($fin < $totalPaginas - 1): ?>
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            <?php endif; ?>
                            <li class="page-item"><a class="page-link" href="<?= escapar(urlPagina($q, $porPagina, $totalPaginas)) ?>"><?= $totalPaginas ?></a></li>
                        <?php endif; ?>
                        <li class="page-item <?= $pagina >= $totalPaginas ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= escapar(urlPagina($q, $porPagina, min($totalPaginas, $pagina + 1))) ?>">Siguiente</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (esAdmin()): ?>
        <div class="d-flex gap-2 mt-3">
            <a href="insert.php" class="btn btn-primary">+ Nuevo trámite de ingreso</a>
        </div>
    <?php endif; ?>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
