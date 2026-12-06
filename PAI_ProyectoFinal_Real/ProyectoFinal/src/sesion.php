<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        error_log('No se pudo iniciar la sesión PHP. Revisar session.save_path.');
        http_response_code(503);
        exit('No fue posible iniciar la sesión. Intenta más tarde.');
    }
}

if (!isset($_SESSION['usuario_demo']) || $_SESSION['usuario_demo'] === '') {
    $_SESSION['usuario_demo'] = 'Invitado';
}

const OPCIONES_POR_PAGINA = ['1', '2', '5', '10', '20', '30', 'todos'];

function escapar(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function redirigir(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function generarTokenCsrf(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . escapar(generarTokenCsrf()) . '">';
}

function validarCsrf(?string $token): bool
{
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals((string) $_SESSION['csrf_token'], $token);
}

function guardarMensajeFlash(string $tipo, string $texto): void
{
    $tiposPermitidos = ['success', 'warning', 'danger', 'info'];
    if (!in_array($tipo, $tiposPermitidos, true)) {
        $tipo = 'info';
    }

    $_SESSION['mensaje_flash'] = [
        'tipo'  => $tipo,
        'texto' => $texto,
    ];
}

function obtenerMensajeFlash(): ?array
{
    if (!isset($_SESSION['mensaje_flash']) || !is_array($_SESSION['mensaje_flash'])) {
        return null;
    }

    $mensaje = $_SESSION['mensaje_flash'];
    unset($_SESSION['mensaje_flash']);

    return $mensaje;
}

function htmlMensajeFlash(?array $mensaje): string
{
    if ($mensaje === null || !isset($mensaje['texto']) || $mensaje['texto'] === '') {
        return '';
    }

    $tiposPermitidos = ['success', 'warning', 'danger', 'info'];
    $tipo = in_array($mensaje['tipo'] ?? '', $tiposPermitidos, true)
        ? (string) $mensaje['tipo']
        : 'info';

    return sprintf(
        '<div class="alert alert-%1$s border-start border-5 border-%1$s alert-dismissible fade show" role="alert">'
        . '%2$s'
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>'
        . '</div>',
        $tipo,
        escapar((string) $mensaje['texto'])
    );
}

function iniciarSesionUsuario(array $usuario): void
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('No se pudo regenerar la sesión.');
    }
    $_SESSION['usuario_id']   = (int) $usuario['id_usuario'];
    $_SESSION['usuario_rol']  = (string) $usuario['rol'];
    $_SESSION['usuario_demo'] = (string) $usuario['nombre'];
    $_SESSION['csrf_token']   = bin2hex(random_bytes(32));
}

function estaAutenticado(): bool
{
    return isset($_SESSION['usuario_id']) && (int) $_SESSION['usuario_id'] > 0;
}

function esAdmin(): bool
{
    return estaAutenticado() && (($_SESSION['usuario_rol'] ?? '') === 'admin');
}

function requerirLogin(): void
{
    if (!estaAutenticado()) {
        guardarMensajeFlash('warning', 'Debes iniciar sesión para acceder al sistema.');
        redirigir('login.php');
    }
}

function requerirAdmin(): void
{
    requerirLogin();

    if (!esAdmin()) {
        guardarMensajeFlash('danger', 'No tienes permisos de administrador para realizar esta acción.');
        redirigir('index.php');
    }
}

function contextoListado(array $origen): array
{
    $q = subcadenaUtf8(trim((string) ($origen['q'] ?? '')), 0, 50);

    $porPagina = (string) ($origen['por_pagina'] ?? '10');
    if (!in_array($porPagina, OPCIONES_POR_PAGINA, true)) {
        $porPagina = '10';
    }

    $pagina = filter_var($origen['pagina'] ?? 1, FILTER_VALIDATE_INT);
    if ($pagina === false || $pagina < 1) {
        $pagina = 1;
    }

    return [
        'q'          => $q,
        'por_pagina' => $porPagina,
        'pagina'     => $pagina,
    ];
}

function urlListado(array $ctx): string
{
    $parametros = [];

    $q = (string) ($ctx['q'] ?? '');
    $porPagina = (string) ($ctx['por_pagina'] ?? '10');
    $pagina = max(1, (int) ($ctx['pagina'] ?? 1));

    if ($q !== '') {
        $parametros['q'] = $q;
    }
    if (in_array($porPagina, OPCIONES_POR_PAGINA, true) && ($porPagina !== '10' || $pagina > 1 || $q !== '')) {
        $parametros['por_pagina'] = $porPagina;
    }
    if ($pagina > 1) {
        $parametros['pagina'] = $pagina;
    }

    return $parametros === [] ? 'index.php' : 'index.php?' . http_build_query($parametros);
}

function longitudUtf8(string $texto): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($texto, 'UTF-8');
    }
    $cantidad = preg_match_all('/./us', $texto);
    return $cantidad === false ? strlen($texto) : $cantidad;
}

function subcadenaUtf8(string $texto, int $inicio, int $longitud): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($texto, $inicio, $longitud, 'UTF-8');
    }
    $partes = preg_split('//u', $texto, -1, PREG_SPLIT_NO_EMPTY);
    return $partes === false ? '' : implode('', array_slice($partes, $inicio, $longitud));
}
