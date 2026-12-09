<?php
require_once 'includes/conexion.php';

$errores = [];
$enviado = false;
$nombre = $_SESSION['usuario_nombre'] ?? '';
$email = $_SESSION['usuario_email'] ?? '';
$asunto = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $asunto = trim($_POST['asunto'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    if (empty($nombre) || empty($email) || empty($asunto) || empty($mensaje)) {
        $errores[] = "Todos los campos del formulario son obligatorios.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El formato del correo electrónico no es válido.";
    } elseif (strlen($mensaje) < 10) {
        $errores[] = "El mensaje debe contener al menos 10 caracteres.";
    }

    if (empty($errores)) {
        $enviado = true;
    }
}

require_once 'includes/header.php';
require_once 'includes/nav.php';
?>

<div class="muro-header">
    <h2>Contacto con los Guardianes de Winden</h2>
    <p>¿Tenés sugerencias de nuevas temáticas, reportes o consultas sobre el foro? Escribinos.</p>
</div>

<?php if (!empty($errores)): ?>
    <div class="alerta alerta-error">
        <ul><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<?php if ($enviado): ?>
    <div class="alerta alerta-exito">
        <strong>¡Mensaje enviado con éxito!</strong> Hemos recibido tu consulta.
    </div>
    <div class="tarjeta" style="margin-bottom: 20px;">
        <h3>Resumen de tu envío</h3>
        <p><strong>Remitente:</strong> <?php echo e($nombre); ?> (<?php echo e($email); ?>)</p>
        <p><strong>Asunto:</strong> <?php echo e($asunto); ?></p>
        <p><strong>Mensaje:</strong><br><?php echo nl2br(e($mensaje)); ?></p>
        <br>
        <a href="contacto.php" class="btn">Enviar otra consulta</a>
        <a href="index.php" class="btn btn-secundario">Volver al Foro</a>
    </div>
<?php else: ?>
    <form action="contacto.php" method="POST" class="formulario">
        <div class="campo">
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" value="<?php echo e($nombre); ?>" required>
        </div>
        <div class="campo">
            <label for="email">Correo Electrónico:</label>
            <input type="email" id="email" name="email" value="<?php echo e($email); ?>" required>
        </div>
        <div class="campo">
            <label for="asunto">Asunto:</label>
            <input type="text" id="asunto" name="asunto" value="<?php echo e($asunto); ?>" required>
        </div>
        <div class="campo">
            <label for="mensaje">Mensaje:</label>
            <textarea id="mensaje" name="mensaje" rows="6" required><?php echo e($mensaje); ?></textarea>
        </div>
        <button type="submit" class="btn">Enviar Mensaje</button>
    </form>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>