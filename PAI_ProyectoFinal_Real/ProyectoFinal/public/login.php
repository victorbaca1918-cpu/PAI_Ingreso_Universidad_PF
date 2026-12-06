<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/sesion.php';
require_once __DIR__ . '/../src/conexion.php';

if (estaAutenticado()) {
    redirigir('index.php');
}

$errores = [];
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim((string) ($_POST['correo'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'La sesión del formulario expiró o no es válida. Intenta de nuevo.';
    }
    if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if ($password === '') {
        $errores[] = 'Ingresa tu contraseña.';
    }

    if (!$errores) {
        try {
            $pdo = obtenerConexion();
            $sentencia = $pdo->prepare(
                'SELECT id_usuario, nombre, correo, password_hash, rol
                 FROM usuarios
                 WHERE correo = :correo'
            );
            $sentencia->execute([':correo' => strtolower($correo)]);
            $usuario = $sentencia->fetch();

            $hash = $usuario ? (string) $usuario['password_hash'] : password_hash('relleno', PASSWORD_DEFAULT);
            $valido = password_verify($password, $hash);

            if ($usuario && $valido) {
                iniciarSesionUsuario($usuario);
                guardarMensajeFlash('success', '¡Bienvenido, ' . $usuario['nombre'] . '!');
                redirigir('index.php');
            }
            $errores[] = 'Correo o contraseña incorrectos.';
        } catch (Throwable $e) {
            $codigoError = date('Ymd-His');
            error_log("[$codigoError] Error en login.php: " . $e->getMessage());
            $errores[] = 'No fue posible iniciar sesión. Código: ' . $codigoError;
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
<title>Iniciar sesión</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { background-color: #000000 !important; }
</style>
</head>
<body class="bg-black text-light">
<main class="container my-5" style="max-width: 460px;">

    <h1 class="fw-bold mb-1">Iniciar sesión</h1>
    <p class="text-secondary mb-4">Aspirantes de Admisión Universitaria</p>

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

    <form method="post" action="login.php" class="card bg-dark border-secondary p-4">
        <?= campoCsrf() ?>
        <div class="mb-3">
            <label for="correo" class="form-label">Correo electrónico</label>
            <input type="email" id="correo" name="correo" maxlength="150" required
                   class="form-control bg-black text-light border-secondary"
                   value="<?= escapar($correo) ?>">
        </div>
        <div class="mb-4">
            <label for="password" class="form-label">Contraseña</label>
            <input type="password" id="password" name="password" required
                   class="form-control bg-black text-light border-secondary">
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">Entrar</button>
            <a href="registro.php" class="btn btn-outline-info">Crear cuenta</a>
        </div>
    </form>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>