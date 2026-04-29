<?php
require_once 'includes/config.php';
$pageTitle = 'Productos';
include 'includes/header.php';

$conn = getConexion();
$categoria = $_GET['categoria'] ?? '';
$buscar    = $_GET['buscar'] ?? '';

$sql = "SELECT * FROM productos WHERE activo=1";
$params = []; $types = '';
if ($categoria) { $sql .= " AND categoria=?"; $types .= 's'; $params[] = $categoria; }
if ($buscar)    { $sql .= " AND (nombre LIKE ? OR descripcion LIKE ?)"; $types .= 'ss'; $params[] = "%$buscar%"; $params[] = "%$buscar%"; }
$sql .= " ORDER BY nombre";

$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$prods = $stmt->get_result();

$cats = $conn->query("SELECT DISTINCT categoria FROM productos WHERE activo=1 AND categoria IS NOT NULL ORDER BY categoria");

$msg = $_GET['msg'] ?? '';
?>

<h1 class="page-title">🛒 Productos</h1>

<?php if($msg==='ok'): ?>
<div class="alert alert-success">✓ Compra realizada con éxito.</div>
<?php elseif($msg==='sin_stock'): ?>
<div class="alert alert-warning">⚠ Sin stock suficiente.</div>
<?php endif; ?>

<!-- Filtros -->
<form method="GET" class="row g-2 mb-4">
    <div class="col-md-5">
        <input type="text" name="buscar" class="form-control" placeholder="Buscar producto..." value="<?= htmlspecialchars($buscar) ?>">
    </div>
    <div class="col-md-3">
        <select name="categoria" class="form-select">
            <option value="">Todas las categorías</option>
            <?php while($c=$cats->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($c['categoria']) ?>" <?= $categoria===$c['categoria']?'selected':'' ?>>
                <?= htmlspecialchars($c['categoria']) ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-verde w-100">Buscar</button>
    </div>
    <?php if($buscar||$categoria): ?>
    <div class="col-md-2">
        <a href="productos.php" class="btn btn-verde-outline w-100">Limpiar</a>
    </div>
    <?php endif; ?>
</form>

<div class="row g-3">
<?php if($prods->num_rows === 0): ?>
<div class="col-12"><p class="text-muted">No se encontraron productos.</p></div>
<?php endif; ?>
<?php while($p=$prods->fetch_assoc()): ?>
<div class="col-6 col-md-4 col-lg-3">
    <div class="card-ms h-100 p-4 d-flex flex-column">
        <div style="font-size:2.8rem;text-align:center;margin-bottom:10px">🐾</div>
        <div style="font-weight:600;font-size:.95rem;line-height:1.3;margin-bottom:6px"><?= htmlspecialchars($p['nombre']) ?></div>
        <?php if($p['descripcion']): ?>
        <div style="font-size:.8rem;color:#888;margin-bottom:8px;flex:1"><?= htmlspecialchars($p['descripcion']) ?></div>
        <?php endif; ?>
        <?php if($p['categoria']): ?>
        <span style="background:#E7F5EE;color:var(--verde);font-size:.75rem;padding:3px 10px;border-radius:20px;display:inline-block;margin-bottom:10px"><?= htmlspecialchars($p['categoria']) ?></span>
        <?php endif; ?>
        <div style="color:var(--verde);font-weight:700;font-size:1.2rem;margin-bottom:4px">$<?= number_format($p['precio'],2,',','.') ?></div>
        <div style="font-size:.8rem;color:<?= $p['stock']>0?'#888':'#ef4444' ?>;margin-bottom:12px">
            <?= $p['stock']>0 ? "Stock: {$p['stock']}" : 'Sin stock' ?>
        </div>
        <?php if(estaLogueado() && $p['stock']>0): ?>
        <form method="POST" action="carrito.php" class="mt-auto">
            <input type="hidden" name="accion" value="agregar">
            <input type="hidden" name="id_producto" value="<?= $p['id_producto'] ?>">
            <input type="hidden" name="cantidad" value="1">
            <button type="submit" class="btn btn-verde btn-sm w-100">🛒 Agregar al carrito</button>
        </form>
        <?php elseif(!estaLogueado()): ?>
        <a href="login.php" class="btn btn-verde-outline btn-sm mt-auto">Ingresar para comprar</a>
        <?php else: ?>
        <button class="btn btn-secondary btn-sm mt-auto" disabled>Sin stock</button>
        <?php endif; ?>
    </div>
</div>
<?php endwhile; ?>
</div>

<?php
$stmt->close();
$conn->close();
include 'includes/footer.php';
?>