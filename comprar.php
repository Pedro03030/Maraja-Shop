<?php
require_once 'includes/config.php';
redirigirSiNoLogueado();
$pageTitle = 'Comprar';

$conn = getConexion();
$id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM productos WHERE id_producto=? AND activo=1");
$stmt->bind_param("i", $id);
$stmt->execute();
$prod = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$prod) { header("Location: productos.php"); exit(); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cantidad = intval($_POST['cantidad'] ?? 1);
    if ($cantidad < 1) { $error = 'Cantidad inválida.'; }
    elseif ($cantidad > $prod['stock']) { $error = 'No hay suficiente stock.'; }
    else {
        $conn->begin_transaction();
        try {
            $total = $prod['precio'] * $cantidad;
            $fecha = date('Y-m-d');
            $uid = $_SESSION['id_usuario'];

            $sv = $conn->prepare("INSERT INTO ventas (id_usuario, fecha, total) VALUES (?,?,?)");
            $sv->bind_param("isd", $uid, $fecha, $total);
            $sv->execute();
            $id_venta = $conn->insert_id;
            $sv->close();

            $sd = $conn->prepare("INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unit) VALUES (?,?,?,?)");
            $sd->bind_param("iiid", $id_venta, $id, $cantidad, $prod['precio']);
            $sd->execute();
            $sd->close();

            $nu = $prod['stock'] - $cantidad;
            $su = $conn->prepare("UPDATE productos SET stock=? WHERE id_producto=?");
            $su->bind_param("ii", $nu, $id);
            $su->execute();
            $su->close();

            $conn->commit();
            header("Location: productos.php?msg=ok");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Error al procesar la compra.';
        }
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-md-6 col-lg-5">
<div class="card-ms p-5">
    <a href="productos.php" style="color:var(--verde);text-decoration:none;font-size:.9rem">← Volver</a>
    <div style="font-size:4rem;text-align:center;margin:20px 0">🐾</div>
    <h2 style="font-family:'Playfair Display',serif;text-align:center"><?= htmlspecialchars($prod['nombre']) ?></h2>
    <p class="text-muted text-center"><?= htmlspecialchars($prod['descripcion']??'') ?></p>
    <div style="text-align:center;font-size:2rem;font-weight:700;color:var(--verde);margin:16px 0">
        $<?= number_format($prod['precio'],2,',','.') ?>
    </div>
    <div class="text-center text-muted mb-4">Stock disponible: <?= $prod['stock'] ?></div>

    <?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST">
        <div class="mb-4">
            <label class="form-label fw-500">Cantidad</label>
            <input type="number" name="cantidad" class="form-control" value="1" min="1" max="<?= $prod['stock'] ?>">
        </div>
        <button type="submit" class="btn btn-verde w-100 py-3">Confirmar compra</button>
    </form>
</div>
</div>
</div>

<?php $conn->close(); include 'includes/footer.php'; ?>