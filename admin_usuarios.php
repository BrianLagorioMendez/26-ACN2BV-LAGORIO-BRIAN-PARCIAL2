<?php
require_once 'includes/conexion.php';
require_once 'includes/admin_auth.php';

$admin_actual_id = (int)$_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $target_id = (int)($_POST['usuario_id'] ?? 0);

    if ($target_id <= 0) {
        $_SESSION['flash_mensaje'] = "Usuario inválido.";
        $_SESSION['flash_tipo'] = "error";
    } elseif ($target_id === $admin_actual_id) {
        // Protección obligatoria en backend contra autobaneo y autodegradación
        $_SESSION['flash_mensaje'] = "Por seguridad, no podés modificar tu propio rol ni suspender tu propia cuenta.";
        $_SESSION['flash_tipo'] = "error";
    } else {
        if ($accion === 'hacer_admin') {
            $sql = "UPDATE usuarios SET rol = 'admin' WHERE id = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "i", $target_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['flash_mensaje'] = "El usuario fue promovido a Administrador.";
            $_SESSION['flash_tipo'] = "exito";
        } elseif ($accion === 'quitar_admin') {
            $sql = "UPDATE usuarios SET rol = 'user' WHERE id = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "i", $target_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['flash_mensaje'] = "El rol del usuario volvió a Usuario estándar.";
            $_SESSION['flash_tipo'] = "info";
        } elseif ($accion === 'banear') {
            $sql = "UPDATE usuarios SET baneado = 1 WHERE id = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "i", $target_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['flash_mensaje'] = "Usuario suspendido (borrado lógico aplicado).";
            $_SESSION['flash_tipo'] = "exito";
        } elseif ($accion === 'reactivar') {
            $sql = "UPDATE usuarios SET baneado = 0 WHERE id = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "i", $target_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['flash_mensaje'] = "Cuenta reactivada correctamente.";
            $_SESSION['flash_tipo'] = "exito";
        }
    }

    header("Location: admin_usuarios.php");
    exit();
}

$sql_lista = "SELECT id, nombre, email, rol, baneado, fecha_registro FROM usuarios ORDER BY id ASC";
$res_lista = mysqli_query($conexion, $sql_lista);

require_once 'includes/header.php';
require_once 'includes/nav.php';
?>

<div class="muro-header">
    <h2>Panel de Administración - Gestión de Usuarios</h2>
    <p>Administrá roles, permisos y estado de acceso de los viajeros registrados.</p>
</div>

<div class="tabla-responsive">
    <table class="tabla-admin">
        <thead>
            <tr>
                <th>ID</th>
                <th>Usuario</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Registro</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($u = mysqli_fetch_assoc($res_lista)): ?>
                <?php
                    $uid = (int)$u['id'];
                    $es_yo = ($uid === $admin_actual_id);
                    $esta_baneado = ((int)$u['baneado'] === 1);
                ?>
                <tr>
                    <td>#<?php echo $uid; ?></td>
                    <td><strong><?php echo e($u['nombre']); ?></strong> <?php echo $es_yo ? '(Vos)' : ''; ?></td>
                    <td><?php echo e($u['email']); ?></td>
                    <td>
                        <?php if ($u['rol'] === 'admin'): ?>
                            <span class="badge-estado badge-admin">Admin</span>
                        <?php else: ?>
                            <span class="badge-estado badge-user">Usuario</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($esta_baneado): ?>
                            <span class="badge-estado badge-baneado">Baneado</span>
                        <?php else: ?>
                            <span class="badge-estado badge-activo">Activo</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('d/m/Y', strtotime($u['fecha_registro'])); ?></td>
                    <td>
                        <?php if ($es_yo): ?>
                            <em>Cuenta actual protegida</em>
                        <?php else: ?>
                            <?php if ($u['rol'] === 'user'): ?>
                                <form action="admin_usuarios.php" method="POST" class="form-inline">
                                    <input type="hidden" name="usuario_id" value="<?php echo $uid; ?>">
                                    <input type="hidden" name="accion" value="hacer_admin">
                                    <button type="submit" class="btn btn-sm">Hacer Admin</button>
                                </form>
                            <?php else: ?>
                                <form action="admin_usuarios.php" method="POST" class="form-inline">
                                    <input type="hidden" name="usuario_id" value="<?php echo $uid; ?>">
                                    <input type="hidden" name="accion" value="quitar_admin">
                                    <button type="submit" class="btn btn-secundario btn-sm">Pasar a User</button>
                                </form>
                            <?php endif; ?>

                            <?php if (!$esta_baneado): ?>
                                <form action="admin_usuarios.php" method="POST" class="form-inline" onsubmit="return confirm('¿Suspender esta cuenta?');">
                                    <input type="hidden" name="usuario_id" value="<?php echo $uid; ?>">
                                    <input type="hidden" name="accion" value="banear">
                                    <button type="submit" class="btn btn-peligro btn-sm">Banear</button>
                                </form>
                            <?php else: ?>
                                <form action="admin_usuarios.php" method="POST" class="form-inline">
                                    <input type="hidden" name="usuario_id" value="<?php echo $uid; ?>">
                                    <input type="hidden" name="accion" value="reactivar">
                                    <button type="submit" class="btn btn-sm">Reactivar</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>