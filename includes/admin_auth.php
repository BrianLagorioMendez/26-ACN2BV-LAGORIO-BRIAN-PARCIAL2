<?php
require_once __DIR__ . '/auth.php';

if (($_SESSION['usuario_rol'] ?? 'user') !== 'admin') {
    $_SESSION['flash_mensaje'] = "Acceso denegado: se requieren permisos de Administrador.";
    $_SESSION['flash_tipo'] = "error";
    header("Location: index.php");
    exit();
}