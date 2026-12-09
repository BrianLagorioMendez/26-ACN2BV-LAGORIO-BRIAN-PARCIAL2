<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    $_SESSION['flash_mensaje'] = "Debes iniciar sesión para acceder a esta sección.";
    $_SESSION['flash_tipo'] = "error";
    header("Location: login.php");
    exit();
}

// Revalidar en base de datos que la cuenta exista y no haya sido baneada
$sql_auth = "SELECT id, nombre, email, rol, baneado FROM usuarios WHERE id = ?";
$stmt_auth = mysqli_prepare($conexion, $sql_auth);
mysqli_stmt_bind_param($stmt_auth, "i", $_SESSION['usuario_id']);
mysqli_stmt_execute($stmt_auth);
$res_auth = mysqli_stmt_get_result($stmt_auth);
$usuario_actual = mysqli_fetch_assoc($res_auth);
mysqli_stmt_close($stmt_auth);

if (!$usuario_actual || (int)$usuario_actual['baneado'] === 1) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['flash_mensaje'] = "Tu cuenta ha sido suspendida o ya no está disponible.";
    $_SESSION['flash_tipo'] = "error";
    header("Location: login.php");
    exit();
}

// Mantener sincronizados los datos de sesión con la BD
$_SESSION['usuario_nombre'] = $usuario_actual['nombre'];
$_SESSION['usuario_email'] = $usuario_actual['email'];
$_SESSION['usuario_rol'] = $usuario_actual['rol'];