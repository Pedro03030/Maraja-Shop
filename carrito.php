<?php
require_once 'includes/config.php';
redirigirSiNoLogueado();
$pageTitle = 'Carrito';

$conn = getConexion();

// --- ACCIONES ---
$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

// Agregar producto al carrito (desde productos.php)
if ($accion === 'agregar' && isset($_POST['id_producto'])) {
    $idp = intval($_POST['id_producto']);
    $qty = max(1, intval($_POST['cantidad'] ?? 1));

    // Verificar stock
    $st = $conn->prepare("SELECT stock FROM productos WHERE id_producto=? AND activo=1");
    $st->bind_param("i", $idp); $st->execute();
    $row = $st->get_result()->fetch_assoc(); $st->close();

    if ($row && $row['stock'] >= $qty) {
        if (!isset($_SESSION['carrito'])) $_SESSION['carrito'] = [];
        if (isset($_SESSION['carrito'][$idp])) {
            $_SESSION['carrito'][$idp] = min($_SESSION['carrito'][$idp] + $qty, $row['stock']);
        } else {
            $_SESSION['carrito'][$idp] = $qty;
        }
    }
    header("Location: carrito.php?msg=agregado"); exit();
}

// Actualizar cantidad
if ($accion === 'actualizar' && isset($_POST['id_producto'])) {
    $idp = intval($_POST['id_producto']);
    $qty = intval($_POST['cantidad'] ?? 1);
    if ($qty <= 0) {
        unset($_SESSION['carrito'][$idp]);
    } else {
        $st = $conn->prepare("SELECT stock FROM productos WHERE id_producto=?");
        $st->bind_param("i", $idp); $st->execute();
        $row = $st->get_result()->fetch_assoc(); $st->close();
        $_SESSION['carrito'][$idp] = min($qty, $row['stock'] ?? 1);
    }
    header("Location: carrito.php"); exit();
}

// Eliminar item
if ($accion === 'eliminar' && isset($_GET['id'])) {
    unset($_SESSION['carrito'][intval($_GET['id'])]);
    header("Location: carrito.php"); exit();
}

// Vaciar carrito
if ($accion === 'vaciar') {
    $_SESSION['carrito'] = [];
    header("Location: carrito.php"); exit();
}

// --- CARGAR PRODUCTOS DEL CARRITO ---
$items = [];
$total = 0;
if (!empty($_SESSION['carrito'])) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['carrito'])));
    $prods = $conn->query("SELECT * FROM productos WHERE id_producto IN ($ids) AND activo=1");
    while ($p = $prods->fetch_assoc()) {
        $qty = $_SESSION['carrito'][$p['id_producto']];
        $subtotal = $p['precio'] * $qty;
        $items[] = array_merge($p, ['qty' => $qty, 'subtotal' => $subtotal]);
        $total += $subtotal;
    }
}

$msg = $_GET['msg'] ?? '';
include 'includes/header.php';
?>

<h1 class="page-title">🛒 Mi Carrito</h1>

<?php if($msg==='agregado'): ?>
<div class="alert alert-success">✓ Producto agregado al carrito.</div>
<?php endif; ?>

<?php if(empty($items)): ?>
<div class="card-ms p-5 text-center">
    <div style="font-size:4rem;margin-bottom:16px">🛒</div>
    <p class="text-muted mb-4">Tu carrito está vacío.</p>
    <a href="productos.php" class="btn btn-verde px-5">Ver productos</a>
</div>
<?php else: ?>

<div class="row g-4">
<div class="col-lg-8">
<div class="card-ms">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Productos (<?= count($items) ?>)</span>
        <a href="carrito.php?accion=vaciar" class="btn btn-sm btn-outline-light"
           onclick="return confirm('¿Vaciar el carrito?')">Vaciar</a>
    </div>
    <div class="p-3">
    <?php foreach($items as $item): ?>
    <div class="d-flex align-items-center gap-3 py-3" style="border-bottom:1px solid #F0ECE6">
        <div style="font-size:2.5rem;min-width:50px;text-align:center">🐾</div>
        <div style="flex:1;min-width:0">
            <div style="font-weight:600;font-size:.95rem"><?= htmlspecialchars($item['nombre']) ?></div>
            <?php if($item['categoria']): ?>
            <span style="background:#E7F5EE;color:var(--verde);font-size:.72rem;padding:2px 8px;border-radius:20px"><?= htmlspecialchars($item['categoria']) ?></span>
            <?php endif; ?>
            <div style="color:var(--verde);font-weight:700;margin-top:4px">$<?= number_format($item['precio'],2,',','.') ?> c/u</div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <form method="POST" class="d-flex align-items-center gap-1">
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="id_producto" value="<?= $item['id_producto'] ?>">
                <button type="button" class="btn btn-sm btn-verde-outline px-2 py-1"
                    onclick="this.closest('form').cantidad.value=Math.max(1,parseInt(this.closest('form').cantidad.value)-1);this.closest('form').submit()">−</button>
                <input type="number" name="cantidad" value="<?= $item['qty'] ?>" min="1" max="<?= $item['stock'] ?>"
                    style="width:50px;text-align:center;border:2px solid #E5E0D8;border-radius:8px;padding:4px"
                    onchange="this.closest('form').submit()">
                <button type="button" class="btn btn-sm btn-verde-outline px-2 py-1"
                    onclick="this.closest('form').cantidad.value=Math.min(<?= $item['stock'] ?>,parseInt(this.closest('form').cantidad.value)+1);this.closest('form').submit()">+</button>
            </form>
            <div style="font-weight:700;color:var(--verde);min-width:80px;text-align:right">$<?= number_format($item['subtotal'],2,',','.') ?></div>
            <a href="carrito.php?accion=eliminar&id=<?= $item['id_producto'] ?>" class="btn btn-sm btn-danger ms-1">✕</a>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
</div>
</div>

<div class="col-lg-4">
<div class="card-ms">
    <div class="card-header">Resumen</div>
    <div class="p-4">
        <?php foreach($items as $item): ?>
        <div class="d-flex justify-content-between mb-2" style="font-size:.88rem;color:#666">
            <span><?= htmlspecialchars($item['nombre']) ?> x<?= $item['qty'] ?></span>
            <span>$<?= number_format($item['subtotal'],2,',','.') ?></span>
        </div>
        <?php endforeach; ?>
        <hr>
        <div class="d-flex justify-content-between mb-4">
            <strong>Total</strong>
            <strong style="color:var(--verde);font-size:1.2rem">$<?= number_format($total,2,',','.') ?></strong>
        </div>
        <a href="checkout.php" class="btn btn-verde w-100 py-3" style="font-size:1rem">
            Continuar con el pago →
        </a>
        <a href="productos.php" class="btn btn-verde-outline w-100 mt-2">← Seguir comprando</a>
    </div>
</div>
</div>
</div>

<?php endif; ?>

<?php $conn->close(); include 'includes/footer.php'; ?>
