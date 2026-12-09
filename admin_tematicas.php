<?php
require_once 'includes/conexion.php';
require_once 'includes/admin_auth.php';

$errores = [];
$editar_tematica = null;

if (isset($_GET['editar'])) {
    $id_edit = (int)$_GET['editar'];
    $sql_e = "SELECT * FROM tematicas WHERE id = ?";
    $stmt_e = mysqli_prepare($conexion, $sql_e);
    mysqli_stmt_bind_param($stmt_e, "i", $id_edit);
    mysqli_stmt_execute($stmt_e);
    $res_e = mysqli_stmt_get_result($stmt_e);
    $editar_tematica = mysqli_fetch_assoc($res_e);
    mysqli_stmt_close($stmt_e);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if (empty($nombre)) {
            $errores[] = "El nombre de la temática es obligatorio.";
        } else {
            $sql_chk = "SELECT id FROM tematicas WHERE nombre = ?";
            $stmt_chk = mysqli_prepare($conexion, $sql_chk);
            mysqli_stmt_bind_param($stmt_chk, "s", $nombre);
            mysqli_stmt_execute($stmt_chk);
            mysqli_stmt_store_result($stmt_chk);
            if (mysqli_stmt_num_rows($stmt_chk) > 0) {
                $errores[] = "Ya existe una temática con ese nombre.";
            }
            mysqli_stmt_close($stmt_chk);
        }

        if (empty($errores)) {
            $sql_ins = "INSERT INTO tematicas (nombre, descripcion, activa) VALUES (?, ?, 1)";
            $stmt_ins = mysqli_prepare($conexion, $sql_ins);
            mysqli_stmt_bind_param($stmt_ins, "ss", $nombre, $descripcion);
            mysqli_stmt_execute($stmt_ins);
            mysqli_stmt_close($stmt_ins);

            $_SESSION['flash_mensaje'] = "Temática creada correctamente.";
            $_SESSION['flash_tipo'] = "exito";
            header("Location: admin_tematicas.php");
            exit();
        }
    } elseif ($accion === 'actualizar') {
        $id_tem = (int)($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if ($id_tem <= 0 || empty($nombre)) {
            $errores[] = "Datos inválidos para actualizar la temática.";
        } else {
            $sql_dup = "SELECT id FROM tematicas WHERE nombre = ? AND id != ?";
            $stmt_dup = mysqli_prepare($conexion, $sql_dup);
            mysqli_stmt_bind_param($stmt_dup, "si", $nombre, $id_tem);
            mysqli_stmt_execute($stmt_dup);
            mysqli_stmt_store_result($stmt_dup);
            if (mysqli_stmt_num_rows($stmt_dup) > 0) {
                $errores[] = "Ya existe otra temática con ese nombre.";
            }
            mysqli_stmt_close($stmt_dup);
        }

        if (empty($errores)) {
            $sql_upd = "UPDATE tematicas SET nombre = ?, descripcion = ? WHERE id = ?";
            $stmt_upd = mysqli_prepare($conexion, $sql_upd);
            mysqli_stmt_bind_param($stmt_upd, "ssi", $nombre, $descripcion, $id_tem);
            mysqli_stmt_execute($stmt_upd);
            mysqli_stmt_close($stmt_upd);

            $_SESSION['flash_mensaje'] = "Temática actualizada.";
            $_SESSION['flash_tipo'] = "exito";
            header("Location: admin_tematicas.php");
            exit();
        }
    } elseif ($accion === 'cambiar_estado') {
        $id_tem = (int)($_POST['id'] ?? 0);
        $nuevo_estado = ((int)($_POST['activa'] ?? 0) === 1) ? 1 : 0;

        if ($id_tem > 0) {
            $sql_st = "UPDATE tematicas SET activa = ? WHERE id = ?";
            $stmt_st = mysqli_prepare($conexion, $sql_st);
            mysqli_stmt_bind_param($stmt_st, "ii", $nuevo_estado, $id_tem);
            mysqli_stmt_execute($stmt_st);
            mysqli_stmt_close($stmt_st);

            $_SESSION['flash_mensaje'] = $nuevo_estado === 1 ? "Temática activada." : "Temática desactivada.";
            $_SESSION['flash_tipo'] = "info";
        }
        header("Location: admin_tematicas.php");
        exit();
    }
}

$sql_todas = "SELECT t.*, (SELECT COUNT(*) FROM publicaciones p WHERE p.tematica_id = t.id AND p.eliminado = 0) AS total_posts
              FROM tematicas t ORDER BY t.id ASC";
$res_todas = mysqli_query($conexion, $sql_todas);

require_once 'includes/header.php';
require_once 'includes/nav.php';
?>

<div class="muro-header">
    <h2>Panel de Administración - Gestión de Temáticas</h2>
    <p>Creá, editá o desactivá categorías del foro.</p>
</div>

<?php if (!empty($errores)): ?>
    <div class="alerta alerta-error">
        <ul><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form action="admin_tematicas.php" method="POST" class="formulario" style="margin-bottom: 25px;">
    <h3><?php echo $editar_tematica ? 'Editar Temática #' . (int)$editar_tematica['id'] : 'Nueva Temática'; ?></h3>
    <input type="hidden" name="accion" value="<?php echo $editar_tematica ? 'actualizar' : 'crear'; ?>">
    <?php if ($editar_tematica): ?>
        <input type="hidden" name="id" value="<?php echo (int)$editar_tematica['id']; ?>">
    <?php endif; ?>

    <div class="campo">
        <label for="nombre">Nombre de la Temática:</label>
        <input type="text" id="nombre" name="nombre" value="<?php echo e($editar_tematica['nombre'] ?? ''); ?>" required>
    </div>
    <div class="campo">
        <label for="descripcion">Descripción:</label>
        <input type="text" id="descripcion" name="descripcion" value="<?php echo e($editar_tematica['descripcion'] ?? ''); ?>">
    </div>

    <button type="submit" class="btn"><?php echo $editar_tematica ? 'Guardar Cambios' : 'Crear Temática'; ?></button>
    <?php if ($editar_tematica): ?>
        <a href="admin_tematicas.php" class="btn btn-secundario">Cancelar</a>
    <?php endif; ?>
</form>

<div class="tabla-responsive">
    <table class="tabla-admin">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Posts Activos</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($t = mysqli_fetch_assoc($res_todas)): ?>
                <?php $tid = (int)$t['id']; $activa = ((int)$t['activa'] === 1); ?>
                <tr>
                    <td>#<?php echo $tid; ?></td>
                    <td><strong><?php echo e($t['nombre']); ?></strong></td>
                    <td><?php echo e($t['descripcion']); ?></td>
                    <td><?php echo (int)$t['total_posts']; ?></td>
                    <td>
                        <?php if ($activa): ?>
                            <span class="badge-estado badge-activo">Activa</span>
                        <?php else: ?>
                            <span class="badge-estado badge-baneado">Inactiva</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="admin_tematicas.php?editar=<?php echo $tid; ?>" class="btn btn-secundario btn-sm">Editar</a>
                        <form action="admin_tematicas.php" method="POST" class="form-inline">
                            <input type="hidden" name="accion" value="cambiar_estado">
                            <input type="hidden" name="id" value="<?php echo $tid; ?>">
                            <input type="hidden" name="activa" value="<?php echo $activa ? 0 : 1; ?>">
                            <button type="submit" class="btn <?php echo $activa ? 'btn-peligro' : ''; ?> btn-sm">
                                <?php echo $activa ? 'Desactivar' : 'Activar'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>