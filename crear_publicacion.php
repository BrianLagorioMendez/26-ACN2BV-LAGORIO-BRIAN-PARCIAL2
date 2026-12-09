<?php
require_once 'includes/conexion.php';
require_once 'includes/auth.php';

$errores = [];
$titulo = '';
$tematica_id = 0;
$contenido = '';
$imagen_url = '';

// Cargar temáticas activas
$sql_tem = "SELECT id, nombre FROM tematicas WHERE activa = 1 ORDER BY nombre ASC";
$res_tem = mysqli_query($conexion, $sql_tem);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $tematica_id = (int)($_POST['tematica_id'] ?? 0);
    $contenido = trim($_POST['contenido'] ?? '');
    $imagen_url = trim($_POST['imagen_url'] ?? '');

    if (empty($titulo) || $tematica_id <= 0 || empty($contenido)) {
        $errores[] = "Título, temática y contenido son obligatorios.";
    }

    if (!empty($imagen_url) && !filter_var($imagen_url, FILTER_VALIDATE_URL)) {
        $errores[] = "La URL de la imagen adjunta no es válida.";
    }

    // Verificar que la temática exista y esté activa
    if (empty($errores)) {
        $sql_chk_t = "SELECT id FROM tematicas WHERE id = ? AND activa = 1";
        $stmt_chk_t = mysqli_prepare($conexion, $sql_chk_t);
        mysqli_stmt_bind_param($stmt_chk_t, "i", $tematica_id);
        mysqli_stmt_execute($stmt_chk_t);
        mysqli_stmt_store_result($stmt_chk_t);
        if (mysqli_stmt_num_rows($stmt_chk_t) === 0) {
            $errores[] = "La temática seleccionada no es válida.";
        }
        mysqli_stmt_close($stmt_chk_t);
    }

    if (empty($errores)) {
        $img_param = !empty($imagen_url) ? $imagen_url : null;
        $usuario_id = (int)$_SESSION['usuario_id'];

        $sql = "INSERT INTO publicaciones (usuario_id, tematica_id, titulo, contenido, imagen_url, eliminado) VALUES (?, ?, ?, ?, ?, 0)";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "iisss", $usuario_id, $tematica_id, $titulo, $contenido, $img_param);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            $_SESSION['flash_mensaje'] = "¡Publicación creada con éxito!";
            $_SESSION['flash_tipo'] = "exito";
            header("Location: index.php");
            exit();
        } else {
            $errores[] = "Error al guardar la publicación.";
        }
        mysqli_stmt_close($stmt);
    }
}

require_once 'includes/header.php';
require_once 'includes/nav.php';
?>

<h2>Publicar Nueva Teoría</h2>

<?php if (!empty($errores)): ?>
    <div class="alerta alerta-error">
        <ul><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form action="crear_publicacion.php" method="POST" class="formulario">
    <div class="campo">
        <label for="titulo">Título de la Teoría:</label>
        <input type="text" id="titulo" name="titulo" value="<?php echo e($titulo); ?>" required>
    </div>

    <div class="campo">
        <label for="tematica_id">Temática:</label>
        <select id="tematica_id" name="tematica_id" required>
            <option value="">Seleccione una temática</option>
            <?php while ($tem = mysqli_fetch_assoc($res_tem)): ?>
                <option value="<?php echo (int)$tem['id']; ?>" <?php echo $tematica_id === (int)$tem['id'] ? 'selected' : ''; ?>>
                    <?php echo e($tem['nombre']); ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="campo">
        <label for="archivo_imagen">Adjuntar Imagen vía API (Opcional):</label>
        <input type="file" id="archivo_imagen" accept="image/*">
        <small id="estado_subida" style="display:block; margin-top:5px;"></small>
        <input type="hidden" id="imagen_url" name="imagen_url" value="<?php echo e($imagen_url); ?>">
    </div>

    <div class="campo">
        <label for="contenido">Contenido:</label>
        <textarea id="contenido" name="contenido" rows="6" required><?php echo e($contenido); ?></textarea>
    </div>

    <button type="submit" id="btn_publicar" class="btn">Publicar</button>
    <a href="index.php" class="btn btn-secundario">Cancelar</a>
</form>

<script>
const IMGBB_API_KEY = "TU_API_KEY_IMGBB_AQUI";
const inputArchivo = document.getElementById('archivo_imagen');
const inputUrl = document.getElementById('imagen_url');
const estadoSubida = document.getElementById('estado_subida');
const btnPublicar = document.getElementById('btn_publicar');

inputArchivo.addEventListener('change', async function () {
    const archivo = this.files[0];
    if (!archivo) return;

    if (archivo.size > 5 * 1024 * 1024) {
        estadoSubida.textContent = "La imagen supera los 5 MB permitidos.";
        this.value = "";
        return;
    }

    if (IMGBB_API_KEY === "TU_API_KEY_IMGBB_AQUI" || IMGBB_API_KEY === "") {
        estadoSubida.textContent = "Configurá tu API Key gratuita de ImgBB en crear_publicacion.php para subir archivos.";
        return;
    }

    btnPublicar.disabled = true;
    estadoSubida.textContent = "Subiendo imagen al servidor externo...";

    const formData = new FormData();
    formData.append("image", archivo);

    try {
        const respuesta = await fetch(`https://api.imgbb.com/1/upload?key=${IMGBB_API_KEY}`, {
            method: "POST",
            body: formData
        });
        const datos = await respuesta.json();

        if (datos.success) {
            inputUrl.value = datos.data.url;
            estadoSubida.textContent = "Imagen subida correctamente y lista para publicar.";
        } else {
            estadoSubida.textContent = "No se pudo subir la imagen a ImgBB.";
        }
    } catch (error) {
        estadoSubida.textContent = "Error de red al conectar con el servicio de imágenes.";
    } finally {
        btnPublicar.disabled = false;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>