<?php
require_once 'includes/conexion.php';
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_mensaje'] = "Método no permitido.";
    $_SESSION['flash_tipo'] = "error";
    header("Location: index.php");
    exit();
}

$id_comentario = (int)($_POST['id'] ?? 0);
$post_id = (int)($_POST['post_id'] ?? 0);
$es_admin = (($_SESSION['usuario_rol'] ?? 'user') === 'admin');
$usuario_id = (int)$_SESSION['usuario_id'];

if ($id_comentario > 0) {
    if ($es_admin) {
        $sql = "UPDATE comentarios SET eliminado = 1 WHERE id = ? AND eliminado = 0";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id_comentario);
    } else {
        $sql = "UPDATE comentarios SET eliminado = 1 WHERE id = ? AND usuario_id = ? AND eliminado = 0";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $id_comentario, $usuario_id);
    }

    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION['flash_mensaje'] = "Comentario eliminado correctamente.";
        $_SESSION['flash_tipo'] = "exito";
    } else {
        $_SESSION['flash_mensaje'] = "No tienes permisos para eliminar este comentario.";
        $_SESSION['flash_tipo'] = "error";
    }
    mysqli_stmt_close($stmt);
}

header("Location: ver_post.php?id=" . $post_id);
exit();