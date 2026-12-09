<?php
require_once 'includes/conexion.php';

$id_post = (int)($_GET['id'] ?? 0);
$es_admin = (($_SESSION['usuario_rol'] ?? 'user') === 'admin');

$sql = "SELECT p.*, u.nombre AS autor, t.nombre AS tematica_nombre
        FROM publicaciones p
        JOIN usuarios u ON p.usuario_id = u.id
        JOIN tematicas t ON p.tematica_id = t.id
        WHERE p.id = ? AND p.eliminado = 0";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_post);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$post = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

$errores = [];
if ($post && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['usuario_id'])) {
    $comentario = trim($_POST['comentario'] ?? '');

    if (empty($comentario)) {
        $errores[] = "El comentario no puede estar vacío.";
    } else {
        $usuario_id = (int)$_SESSION['usuario_id'];
        $sql_com = "INSERT INTO comentarios (publicacion_id, usuario_id, comentario, eliminado) VALUES (?, ?, ?, 0)";
        $stmt_com = mysqli_prepare($conexion, $sql_com);
        mysqli_stmt_bind_param($stmt_com, "iis", $id_post, $usuario_id, $comentario);

        if (mysqli_stmt_execute($stmt_com)) {
            mysqli_stmt_close($stmt_com);
            $_SESSION['flash_mensaje'] = "Comentario publicado.";
            $_SESSION['flash_tipo'] = "exito";
            header("Location: ver_post.php?id=" . $id_post);
            exit();
        } else {
            $errores[] = "Error al guardar el comentario.";
        }
        mysqli_stmt_close($stmt_com);
    }
}

require_once 'includes/header.php';
require_once 'includes/nav.php';

if (!$post) {
    echo "<div class='tarjeta'><p>La publicación no existe o fue eliminada del ciclo.</p><br><a href='index.php' class='btn'>Volver al Foro</a></div>";
    require_once 'includes/footer.php';
    exit();
}

$es_dueno = isset($_SESSION['usuario_id']) && (int)$_SESSION['usuario_id'] === (int)$post['usuario_id'];

$sql_c = "SELECT c.*, u.nombre AS autor
          FROM comentarios c
          JOIN usuarios u ON c.usuario_id = u.id
          WHERE c.publicacion_id = ? AND c.eliminado = 0
          ORDER BY c.fecha_creacion ASC";
$stmt_c = mysqli_prepare($conexion, $sql_c);
mysqli_stmt_bind_param($stmt_c, "i", $id_post);
mysqli_stmt_execute($stmt_c);
$comentarios = mysqli_stmt_get_result($stmt_c);
?>

<article class="post-detalle">
    <div class="post-meta">
        <span class="badge-cat"><?php echo e($post['tematica_nombre']); ?></span>
        <span><?php echo date('d/m/Y H:i', strtotime($post['fecha_creacion'])); ?></span>
    </div>
    <h2><?php echo e($post['titulo']); ?></h2>
    <p class="post-autor">Publicado por: <strong><?php echo e($post['autor']); ?></strong></p>

    <?php if (!empty($post['imagen_url'])): ?>
        <img src="<?php echo e($post['imagen_url']); ?>" alt="Imagen adjunta" class="post-imagen">
    <?php endif; ?>

    <div class="post-cuerpo">
        <p><?php echo nl2br(e($post['contenido'])); ?></p>
    </div>

    <?php if ($es_dueno || $es_admin): ?>
        <div class="post-acciones">
            <a href="editar_publicacion.php?id=<?php echo (int)$post['id']; ?>" class="btn">Editar</a>
            <form action="eliminar_publicacion.php" method="POST" class="form-inline" onsubmit="return confirm('¿Seguro que deseas eliminar esta publicación?');">
                <input type="hidden" name="id" value="<?php echo (int)$post['id']; ?>">
                <button type="submit" class="btn btn-peligro">Eliminar Publicación</button>
            </form>
        </div>
    <?php endif; ?>
</article>

<section class="seccion-comentarios">
    <h3>Comentarios</h3>

    <?php if (!empty($errores)): ?>
        <div class="alerta alerta-error">
            <ul><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['usuario_id'])): ?>
        <form action="ver_post.php?id=<?php echo $id_post; ?>" method="POST" class="form-comentario">
            <div class="campo">
                <textarea name="comentario" rows="3" placeholder="Escribe tu comentario..." required></textarea>
            </div>
            <button type="submit" class="btn">Comentar</button>
        </form>
    <?php else: ?>
        <p style="margin-bottom: 15px;"><em>Debes <a href="login.php">iniciar sesión</a> para comentar.</em></p>
    <?php endif; ?>

    <div class="lista-comentarios">
        <?php if (mysqli_num_rows($comentarios) > 0): ?>
            <?php while ($com = mysqli_fetch_assoc($comentarios)): ?>
                <?php
                    $es_dueno_com = isset($_SESSION['usuario_id']) && (int)$_SESSION['usuario_id'] === (int)$com['usuario_id'];
                ?>
                <div class="comentario-card">
                    <div class="com-header">
                        <strong><?php echo e($com['autor']); ?></strong>
                        <span><?php echo date('d/m/Y H:i', strtotime($com['fecha_creacion'])); ?></span>
                    </div>
                    <p><?php echo nl2br(e($com['comentario'])); ?></p>
                    <?php if ($es_dueno_com || $es_admin): ?>
                        <form action="eliminar_comentario.php" method="POST" class="form-inline" onsubmit="return confirm('¿Eliminar este comentario?');">
                            <input type="hidden" name="id" value="<?php echo (int)$com['id']; ?>">
                            <input type="hidden" name="post_id" value="<?php echo $id_post; ?>">
                            <button type="submit" class="btn-link-eliminar" style="margin-top:8px;">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No hay comentarios aún en este post.</p>
        <?php endif; ?>
    </div>
</section>

<?php
mysqli_stmt_close($stmt_c);
require_once 'includes/footer.php';
?>