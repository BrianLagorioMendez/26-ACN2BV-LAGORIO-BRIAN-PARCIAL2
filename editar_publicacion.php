<?php
require_once 'includes/conexion.php';
require_once 'includes/auth.php';

$id_post = (int)($_GET['id'] ?? 0);
$es_admin = (($_SESSION['usuario_rol'] ?? 'user') === 'admin');
$usuario_id = (int)$_SESSION['usuario_id'];
$errores = [];

if ($es_admin) {
    $sql = "SELECT * FROM publicaciones WHERE id = ? AND eliminado = 0";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_post);
} else {
    $sql = "SELECT * FROM publicaciones WHERE id = ? AND usuario_id = ? AND eliminado = 0";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $id_post, $usuario_id);
}

mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$post = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$post) {
    $_SESSION['flash_mensaje'] = "Publicación no encontrada o no tienes permisos para editarla.";
    $_SESSION['flash_tipo'] = "error";
    header("Location: index.php");
    exit();
}

// Cargar temáticas activas (o la temática actual del post)
$sql_tem = "SELECT id, nombre FROM tematicas WHERE activa = 1 OR id = ? ORDER BY nombre ASC";
$stmt_tem = mysqli_prepare($conexion, $sql_tem);
$tem_actual_id = (int)$post['tematica_id'];
mysqli_stmt_bind_param($stmt_tem, "i", $tem_actual_id);
mysqli_stmt_execute($stmt_tem);
$res_tem = mysqli_stmt_get_result($stmt_tem);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $tematica_id = (int)($_POST['tematica_id'] ?? 0);
    $contenido = trim($_POST['contenido'] ?? '');

    if (empty($titulo) || $tematica_id <= 0 || empty($contenido)) {
        $errores[] = "Todos los campos son obligatorios.";
    } else {
        if ($es_admin) {
            $sql_upd = "UPDATE publicaciones SET titulo = ?, tematica_id = ?, contenido = ? WHERE id = ? AND eliminado = 0";
            $stmt_upd = mysqli_prepare($conexion, $sql_upd);
            mysqli_stmt_bind_param($stmt_upd, "sisi", $titulo, $tematica_id, $contenido, $id_post);
        } else {
            $sql_upd = "UPDATE publicaciones SET titulo = ?, tematica_id = ?, contenido = ? WHERE id = ? AND usuario_id = ? AND eliminado = 0";
            $stmt_upd = mysqli_prepare($conexion, $sql_upd);
            mysqli_stmt_bind_param($stmt_upd, "sisii", $titulo, $tematica_id, $contenido, $id_post, $usuario_id);
        }

        if (mysqli_stmt_execute($stmt_upd)) {
            mysqli_stmt_close($stmt_upd);
            $_SESSION['flash_mensaje'] = "Publicación actualizada correctamente.";
            $_SESSION['flash_tipo'] = "exito";
            header("Location: ver_post.php?id=" . $id_post);
            exit();
        } else {
            $errores[] = "Error al guardar los cambios.";
        }
        mysqli_stmt_close($stmt_upd);
    }

    $post['titulo'] = $titulo;
    $post['tematica_id'] = $tematica_id;
    $post['contenido'] = $contenido;
}

require_once 'includes/header.php';
require_once 'includes/nav.php';
?>

<h2>Editar Publicación</h2>

<?php if (!empty($errores)): ?>
    <div class="alerta alerta-error">
        <ul><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form action="editar_publicacion.php?id=<?php echo $id_post; ?>" method="POST" class="formulario">
    <div class="campo">
        <label for="titulo">Título:</label>
        <input type="text" id="titulo" name="titulo" value="<?php echo e($post['titulo']); ?>" required>
    </div>

    <div class="campo">
        <label for="tematica_id">Temática:</label>
        <select id="tematica_id" name="tematica_id" required>
            <?php while ($tem = mysqli_fetch_assoc($res_tem)): ?>
                <option value="<?php echo (int)$tem['id']; ?>" <?php echo (int)$post['tematica_id'] === (int)$tem['id'] ? 'selected' : ''; ?>>
                    <?php echo e($tem['nombre']); ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="campo">
        <label for="contenido">Contenido:</label>
        <textarea id="contenido" name="contenido" rows="8" required><?php echo e($post['contenido']); ?></textarea>
    </div>

    <button type="submit" class="btn">Guardar Cambios</button>
    <a href="ver_post.php?id=<?php echo $id_post; ?>" class="btn btn-secundario">Cancelar</a>
</form>

<?php
mysqli_stmt_close($stmt_tem);
require_once 'includes/footer.php';
?>