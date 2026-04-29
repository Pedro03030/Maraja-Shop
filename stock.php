<?php
require_once 'includes/config.php';
redirigirSiNoVendedor();
$pageTitle = 'Stock';

$conn = getConexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_prod = intval($_POST['id_producto'] ?? 0);
    $nuevo   = intval($_POST['stock'] ?? 0);
    if ($id_prod > 0 && $nuevo >= 0) {
        $stmt = $conn->prepare("UPDATE productos SET stock=? WHERE id_producto=?");
        $stmt->bind_param("ii", $nuevo, $id_prod);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: stock.php?msg=ok");
    exit();
}

$prods = $conn->query("SELECT * FROM productos WHERE activo=1 ORDER BY nombre");
include 'includes/header.php';
?>

<h1 class="page-title">📦 Control de Stock</h1>

<?php if(($_GET['msg']??'')==='ok'): ?>
<div class="alert alert-success">✓ Stock actualizado.</div>
<?php endif; ?>

<div class="card-ms">
<table class="table mb-0">
<thead>
    <tr><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock actual</th><th>Actualizar stock</th></tr>
</thead>
<tbody>
<?php while($p=$prods->fetch_assoc()): ?>
<tr>
    <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
    <td style="font-size:.85rem;color:#888"><?= htmlspecialchars($p['categoria']??'—') ?></td>
    <td>$<?= number_format($p['precio'],2,',','.') ?></td>
    <td>
        <span style="color:<?= $p['stock']<=5?'#ef4444':($p['stock']<=15?'#f59e0b':'#22c55e') ?>;font-weight:600">
            <?= $p['stock'] ?>
        </span>
        <?php if($p['stock']<=5): ?><span style="font-size:.75rem;color:#ef4444"> ⚠ bajo</span><?php endif; ?>
    </td>
    <td>
        <form method="POST" class="d-flex gap-2 align-items-center">
            <input type="hidden" name="id_producto" value="<?= $p['id_producto'] ?>">
            <input type="number" name="stock" class="form-control form-control-sm" value="<?= $p['stock'] ?>" min="0" style="width:90px">
            <button type="submit" class="btn btn-verde btn-sm">Guardar</button>
        </form>
    </td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>  