<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/sesion.php';

// Limpiar únicamente las variables del usuario; la sesión sigue activa
// para poder mostrar el mensaje flash en login.php.
unset($_SESSION['usuario_id'], $_SESSION['usuario_rol']);
$_SESSION['usuario_demo'] = 'Invitado';
session_regenerate_id(true);

guardarMensajeFlash('info', 'Cerraste sesión correctamente.');
redirigir('login.php');
