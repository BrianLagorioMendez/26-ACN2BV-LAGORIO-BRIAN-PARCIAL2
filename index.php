<?php
require_once 'includes/conexion.php';

$busqueda = trim($_GET['buscar'] ?? '');
$tematica_filtro = (int)($_GET['tematica'] ?? 0);
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 5;
$offset = ($pagina - 1) * $por_pagina;

$es_admin = (($_SESSION['usuario_rol'] ?? 'user') === 'admin');

// Obtener temáticas activas para el selector de filtro
$sql_tem = "SELECT id, nombre FROM tematicas WHERE activa = 1 ORDER BY nombre ASC";
$res_tem = mysqli_query($conexion, $sql_tem);

// Construir filtros dinámicos con Prepared Statements
$condiciones = ["p.eliminado = 0"];
$tipos = "";
$parametros = [];

if (!empty($busqueda)) {
    $condiciones[] = "(p.titulo LIKE ? OR p.contenido LIKE ?)";
    $tipos .= "ss";
    $termino = "%" . $busqueda . "%";
    $parametros[] = $termino;
    $parametros[] = $termino;
}

if ($tematica_filtro > 0) {
    $condiciones[] = "p.tematica_id = ?";
    $tipos .= "i";
    $parametros[] = $tematica_filtro;
}

$where_sql = "WHERE " . implode(" AND ", $condiciones);

// Contar total de resultados para paginación
$sql_total = "SELECT COUNT(*) AS total FROM publicaciones p $where_sql";
$stmt_total = mysqli_prepare($conexion, $sql_total);
if (!empty($parametros)) {
    mysqli_stmt_bind_param($stmt_total, $tipos, ...$parametros);
}
mysqli_stmt_execute($stmt_total);
$res_total = mysqli_stmt_get_result($stmt_total);
$total_registros = (int)(mysqli_fetch_assoc($res_total)['total'] ?? 0);
mysqli_stmt_close($stmt_total);

$total_paginas = max(1, (int)ceil($total_registros / $por_pagina));
if ($pagina > $total_paginas) {
    $pagina = $total_paginas;
    $offset = ($pagina - 1) * $por_pagina;
}

// Consultar publicaciones paginadas
$sql = "SELECT p.*, u.nombre AS autor, t.nombre AS tematica_nombre,
        (SELECT COUNT(*) FROM comentarios c WHERE c.publicacion_id = p.id AND c.eliminado = 0) AS cant_comentarios
        FROM publicaciones p
        JOIN usuarios u ON p.usuario_id = u.id
        JOIN tematicas t ON p.tematica_id = t.id
        $where_sql
        ORDER BY p.fecha_creacion DESC
        LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conexion, $sql);
$tipos_pag = $tipos . "ii";
$params_pag = array_merge($parametros, [$por_pagina, $offset]);
mysqli_stmt_bind_param($stmt, $tipos_pag, ...$params_pag);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

require_once 'includes/header.php';
require_once 'includes/nav.php';
?>

<div class="muro-header">
    <h2>Teorías y Publicaciones del Tiempo</h2>
    <p>Explora las teorías de los viajeros o comparte tus descubrimientos.</p>
</div>

<form action="index.php" method="GET" class="form-filtro">
    <input type="text" name="buscar" placeholder="Buscar por título o palabras clave..." value="<?php echo e($busqueda); ?>">
    <select name="tematica">
        <option value="0">Todas las Temáticas</option>
        <?php while ($tem = mysqli_fetch_assoc($res_tem)): ?>
            <option value="<?php echo (int)$tem['id']; ?>" <?php echo $tematica_filtro === (int)$tem['id'] ? 'selected' : ''; ?>>
                <?php echo e($tem['nombre']); ?>
            </option>
        <?php endwhile; ?>
    </select>
    <button type="submit" class="btn">Filtrar</button>
    <?php if (!empty($busqueda) || $tematica_filtro > 0): ?>
        <a href="index.php" class="btn btn-secundario">Limpiar</a>
    <?php endif; ?>
</form>

<div class="foro-grid">
    <?php if (mysqli_num_rows($resultado) > 0): ?>
        <?php while ($pub = mysqli_fetch_assoc($resultado)): ?>
            <?php
                $es_dueno = isset($_SESSION['usuario_id']) && (int)$_SESSION['usuario_id'] === (int)$pub['usuario_id'];
            ?>
            <article class="post-card">
                <div class="post-meta">
                    <span class="badge-cat"><?php echo e($pub['tematica_nombre']); ?></span>
                    <span class="post-fecha"><?php echo date('d/m/Y H:i', strtotime($pub['fecha_creacion'])); ?></span>
                </div>
                <h3 class="post-titulo">
                    <a href="ver_post.php?id=<?php echo (int)$pub['id']; ?>"><?php echo e($pub['titulo']); ?></a>
                </h3>
                <?php if (!empty($pub['imagen_url'])): ?>
                    <img src="<?php echo e($pub['imagen_url']); ?>" alt="Imagen adjunta" class="post-thumb">
                <?php endif; ?>
                <p class="post-contenido"><?php echo e(mb_strimwidth($pub['contenido'], 0, 180, "...")); ?></p>

                <div class="post-footer">
                    <span>Autor: <strong><?php echo e($pub['autor']); ?></strong> | Comentarios: (<?php echo (int)$pub['cant_comentarios']; ?>)</span>
                    <div>
                        <a href="ver_post.php?id=<?php echo (int)$pub['id']; ?>" class="btn-link">Ver Discusión</a>
                        <?php if ($es_dueno || $es_admin): ?>
                            | <a href="editar_publicacion.php?id=<?php echo (int)$pub['id']; ?>" class="btn-editar">Editar</a>
                            | <form action="eliminar_publicacion.php" method="POST" class="form-inline" onsubmit="return confirm('¿Seguro que deseas eliminar esta publicación?');">
                                <input type="hidden" name="id" value="<?php echo (int)$pub['id']; ?>">
                                <button type="submit" class="btn-link-eliminar">Eliminar</button>
                              </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="tarjeta"><p>No se encontraron publicaciones en este ciclo.</p></div>
    <?php endif; ?>
</div>

<?php if ($total_paginas > 1): ?>
    <div class="paginacion">
        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
            <?php
                $query_pag = http_build_query([
                    'buscar' => $busqueda,
                    'tematica' => $tematica_filtro,
                    'pagina' => $i
                ]);
            ?>
            <?php if ($i === $pagina): ?>
                <span class="activa"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="index.php?<?php echo e($query_pag); ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php
mysqli_stmt_close($stmt);
require_once 'includes/footer.php';
?>