<?php
require_once 'includes/conexion.php';
require_once 'includes/auth.php';

$errores = [];
$exito = '';
$usuario_id = (int)$_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'editar_datos') {
        $nuevo_nombre = trim($_POST['nombre'] ?? '');
        $nuevo_email = trim($_POST['email'] ?? '');

        if (empty($nuevo_nombre) || empty($nuevo_email)) {
            $errores[] = "El nombre y el correo electrónico son obligatorios.";
        } elseif (strlen($nuevo_nombre) < 3) {
            $errores[] = "El nombre de usuario debe tener al menos 3 caracteres.";
        } elseif (!filter_var($nuevo_email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = "El correo electrónico ingresado no es válido.";
        } else {
            $sql_dup = "SELECT id FROM usuarios WHERE (email = ? OR nombre = ?) AND id != ?";
            $stmt_dup = mysqli_prepare($conexion, $sql_dup);
            mysqli_stmt_bind_param($stmt_dup, "ssi", $nuevo_email, $nuevo_nombre, $usuario_id);
            mysqli_stmt_execute($stmt_dup);
            mysqli_stmt_store_result($stmt_dup);

            if (mysqli_stmt_num_rows($stmt_dup) > 0) {
                $errores[] = "Ese nombre de usuario o correo ya está siendo utilizado por otra cuenta.";
            }
            mysqli_stmt_close($stmt_dup);
        }

        if (empty($errores)) {
            $sql_upd = "UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?";
            $stmt_upd = mysqli_prepare($conexion, $sql_upd);
            mysqli_stmt_bind_param($stmt_upd, "ssi", $nuevo_nombre, $nuevo_email, $usuario_id);

            if (mysqli_stmt_execute($stmt_upd)) {
                $_SESSION['usuario_nombre'] = $nuevo_nombre;
                $_SESSION['usuario_email'] = $nuevo_email;
                $exito = "Datos personales actualizados correctamente.";
            } else {
                $errores[] = "Error al actualizar los datos personales.";
            }
            mysqli_stmt_close($stmt_upd);
        }
    } elseif ($accion === 'cambiar_password') {
        $pass_actual = $_POST['pass_actual'] ?? '';
        $pass_nueva = $_POST['pass_nueva'] ?? '';
        $pass_confirmar = $_POST['pass_confirmar'] ?? '';

        if (empty($pass_actual) || empty($pass_nueva) || empty($pass_confirmar)) {
            $errores[] = "Completá todos los campos para cambiar la contraseña.";
        } elseif (strlen($pass_nueva) < 6) {
            $errores[] = "La nueva contraseña debe tener al menos 6 caracteres.";
        } elseif ($pass_nueva !== $pass_confirmar) {
            $errores[] = "La nueva contraseña y su confirmación no coinciden.";
        } else {
            $sql_pass = "SELECT password FROM usuarios WHERE id = ?";
            $stmt_pass = mysqli_prepare($conexion, $sql_pass);
            mysqli_stmt_bind_param($stmt_pass, "i", $usuario_id);
            mysqli_stmt_execute($stmt_pass);
            $res_pass = mysqli_stmt_get_result($stmt_pass);
            $fila_pass = mysqli_fetch_assoc($res_pass);
            mysqli_stmt_close($stmt_pass);

            if (!$fila_pass || !password_verify($pass_actual, $fila_pass['password'])) {
                $errores[] = "La contraseña actual ingresada es incorrecta.";
            } else {
                $nuevo_hash = password_hash($pass_nueva, PASSWORD_DEFAULT);
                $sql_upd_p = "UPDATE usuarios SET password = ? WHERE id = ?";
                $stmt_upd_p = mysqli_prepare($conexion, $sql_upd_p);
                mysqli_stmt_bind_param($stmt_upd_p, "si", $nuevo_hash, $usuario_id);

                if (mysqli_stmt_execute($stmt_upd_p)) {
                    $exito = "Contraseña actualizada con éxito.";
                } else {
                    $errores[] = "No se pudo actualizar la contraseña.";
                }
                mysqli_stmt_close($stmt_upd_p);
            }
        }
    }
}

$sql_count = "SELECT COUNT(*) as total FROM publicaciones WHERE usuario_id = ? AND eliminado = 0";
$stmt_count = mysqli_prepare($conexion, $sql_count);
mysqli_stmt_bind_param($stmt_count, "i", $usuario_id);
mysqli_stmt_execute($stmt_count);
$res_count = mysqli_stmt_get_result($stmt_count);
$total_posts = mysqli_fetch_assoc($res_count)['total'] ?? 0;
mysqli_stmt_close($stmt_count);

$rol_texto = (($_SESSION['usuario_rol'] ?? 'user') === 'admin') ? 'Administrador' : 'Usuario';

require_once 'includes/header.php';
require_once 'includes/nav.php';
?>

<h2>Mi Perfil</h2>

<?php if (!empty($errores)): ?>
    <div class="alerta alerta-error">
        <ul><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<?php if (!empty($exito)): ?>
    <div class="alerta alerta-exito"><?php echo e($exito); ?></div>
<?php endif; ?>

<div class="tarjeta" style="margin-bottom: 25px;">
    <h3>Resumen de Cuenta</h3>
    <p><strong>Identificador Único:</strong> #<?php echo e($usuario_id); ?></p>
    <p><strong>Rol:</strong> <?php echo e($rol_texto); ?></p>
    <p><strong>Teorías activas publicadas:</strong> <?php echo (int)$total_posts; ?></p>
    <br>
    <a href="crear_publicacion.php" class="btn">+ Publicar Teoría</a>
</div>

<div class="grid-dos-col">
    <form action="perfil.php" method="POST" class="formulario">
        <h3>Editar Datos Personales</h3>
        <input type="hidden" name="accion" value="editar_datos">
        <div class="campo">
            <label for="nombre">Nombre de Usuario:</label>
            <input type="text" id="nombre" name="nombre" value="<?php echo e($_SESSION['usuario_nombre']); ?>" required>
        </div>
        <div class="campo">
            <label for="email">Correo Electrónico:</label>
            <input type="email" id="email" name="email" value="<?php echo e($_SESSION['usuario_email']); ?>" required>
        </div>
        <button type="submit" class="btn">Guardar Datos</button>
    </form>

    <form action="perfil.php" method="POST" class="formulario">
        <h3>Cambiar Contraseña</h3>
        <input type="hidden" name="accion" value="cambiar_password">
        <div class="campo">
            <label for="pass_actual">Contraseña Actual:</label>
            <input type="password" id="pass_actual" name="pass_actual" required>
        </div>
        <div class="campo">
            <label for="pass_nueva">Nueva Contraseña:</label>
            <input type="password" id="pass_nueva" name="pass_nueva" required>
        </div>
        <div class="campo">
            <label for="pass_confirmar">Confirmar Nueva Contraseña:</label>
            <input type="password" id="pass_confirmar" name="pass_confirmar" required>
        </div>
        <button type="submit" class="btn">Actualizar Contraseña</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>