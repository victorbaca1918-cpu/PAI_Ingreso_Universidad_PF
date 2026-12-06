<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/sesion.php';
require_once __DIR__ . '/../src/conexion.php';

if (estaAutenticado()) {
    redirigir('index.php');
}

$roles = ['visualizador' => 'Visualizador (solo consulta)', 'admin' => 'Admin (CRUD completo)'];
$errores = [];
$datos = ['nombre' => '', 'correo' => '', 'rol' => 'visualizador'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['nombre'] = trim((string) ($_POST['nombre'] ?? ''));
    $datos['correo'] = strtolower(trim((string) ($_POST['correo'] ?? '')));
    $datos['rol'] = (string) ($_POST['rol'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirmacion = (string) ($_POST['password_confirmacion'] ?? '');

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'La sesión del formulario expiró o no es válida. Intenta de nuevo.';
    }
    if (longitudUtf8($datos['nombre']) < 2 || longitudUtf8($datos['nombre']) > 100) {
        $errores[] = 'El nombre debe tener entre 2 y 100 caracteres.';
    }
    if (filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) === false || longitudUtf8($datos['correo']) > 150) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if (longitudUtf8($password) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }
    if ($password !== $confirmacion) {
        $errores[] = 'La confirmación de la contraseña no coincide.';
    }
    if (!array_key_exists($datos['rol'], $roles)) {
        $errores[] = 'Selecciona un rol válido.';
    }

    if (!$errores) {
        try {
            $pdo = obtenerConexion();
            $sentencia = $pdo->prepare(
                'INSERT INTO usuarios (nombre, correo, password_hash, rol)
                 VALUES (:nombre, :correo, :password_hash, :rol)'
            );
            $sentencia->execute([
                ':nombre'        => $datos['nombre'],
                ':correo'        => $datos['correo'],
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':rol'           => $datos['rol'],
            ]);
            guardarMensajeFlash('success', 'Cuenta creada correctamente. Ya puedes iniciar sesión.');
            redirigir('login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe una cuenta con ese correo electrónico.';
            } else {
                $codigoError = date('Ymd-His');
                error_log("[$codigoError] Error en registro.php: " . $e->getMessage());
                $errores[] = 'No fue posible crear la cuenta. Código: ' . $codigoError;
            }
        } catch (Throwable $e) {
            $codigoError = date('Ymd-His');
            error_log("[$codigoError] Error en registro.php: " . $e->getMessage());
            $errores[] = 'No fue posible crear la cuenta. Código: ' . $codigoError;
        }
    }
}

$mensaje = obtenerMensajeFlash();
?>
<!doctype html>
<html lang="es" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Crear cuenta</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { background-color: #000000 !important; }
</style>
</head>
<body class="bg-black text-light">
<main class="container my-5" style="max-width: 520px;">

    <h1 class="fw-bold mb-1">Crear cuenta</h1>
    <p class="text-secondary mb-4">Elige el rol de práctica con el que quieres entrar al sistema.</p>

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

    <form method="post" action="registro.php" class="card bg-dark border-secondary p-4">
        <?= campoCsrf() ?>
        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre completo</label>
            <input type="text" id="nombre" name="nombre" maxlength="100" required
                   class="form-control bg-black text-light border-secondary"
                   value="<?= escapar($datos['nombre']) ?>">
        </div>
        <div class="mb-3">
            <label for="correo" class="form-label">Correo electrónico</label>
            <input type="email" id="correo" name="correo" maxlength="150" required
                   class="form-control bg-black text-light border-secondary"
                   value="<?= escapar($datos['correo']) ?>">
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Contraseña (mínimo 8 caracteres)</label>
            <input type="password" id="password" name="password" minlength="8" required
                   class="form-control bg-black text-light border-secondary">
        </div>
        <div class="mb-3">
            <label for="password_confirmacion" class="form-label">Confirmar contraseña</label>
            <input type="password" id="password_confirmacion" name="password_confirmacion" minlength="8" required
                   class="form-control bg-black text-light border-secondary">
        </div>
        <div class="mb-4">
            <label for="rol" class="form-label">Rol</label>
            <select id="rol" name="rol" class="form-select bg-black text-light border-secondary" required>
                <?php foreach ($roles as $valor => $etiqueta): ?>
                    <option value="<?= escapar($valor) ?>" <?= $datos['rol'] === $valor ? 'selected' : '' ?>>
                        <?= escapar($etiqueta) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">Registrarme</button>
            <a href="login.php" class="btn btn-outline-secondary">Ya tengo cuenta</a>
        </div>
    </form>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>