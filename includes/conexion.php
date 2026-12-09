<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host_actual = $_SERVER['HTTP_HOST'] ?? 'localhost';
$es_local = (
    $host_actual === 'localhost' ||
    $host_actual === '127.0.0.1' ||
    strpos($host_actual, 'localhost:') === 0
);

if ($es_local) {
    // Configuración Local (XAMPP)
    $db_host = "localhost";
    $db_user = "root";
    $db_pass = "";
    $db_name = "parcial_dark";
} else {
    // Configuración Producción (InfinityFree)
    $archivo_prod = __DIR__ . '/config.prod.php';
    if (file_exists($archivo_prod)) {
        require_once $archivo_prod;
    } else {
        $db_host = "sqlXXX.infinityfree.com";
        $db_user = "if0_XXXXXXXX";
        $db_pass = "";
        $db_name = "if0_XXXXXXXX_parcial_dark";
    }
}

mysqli_report(MYSQLI_REPORT_OFF);
$conexion = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conexion) {
    die("Error de conexión con la base de datos. Intente nuevamente más tarde.");
}

mysqli_set_charset($conexion, "utf8mb4");

if (!function_exists('e')) {
    function e($str): string
    {
        return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
    }
}