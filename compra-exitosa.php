<?php
require_once 'includes/config.php';
redirigirSiNoLogueado();
$pageTitle = 'Compra exitosa';

if (!isset($_SESSION['ultima_venta'])) {
    header("Location: productos.php"); exit();
}

$conn = getConexion();
$id_venta = intval($_SESSION['ultima_venta']);

// Traer datos de la venta
$sv = $conn->prepare("SELECT v.*, u.nombre AS unom FROM ventas v JOIN usuarios u ON v.id_usuario=u.id_usuario WHERE v.id_venta=? AND v.id_usuario=?");
$sv->bind_param("ii", $id_venta, $_SESSION['id_usuario']); $sv->execute();
$venta = $sv->get_result()->fetch_assoc(); $sv->close();

if (!$venta) { header("Location: productos.php"); exit(); }

// Traer detalles
$sd = $conn->query("SELECT dv.*, p.nombre FROM detalle_ventas dv JOIN productos p ON dv.id_producto=p.id_producto WHERE dv.id_venta=$id_venta");

$pago = json_decode($venta['metodo_pago'] ?? '{}', true);

$nombres_metodos = [
    'efectivo'        => '🪙 Efectivo',
    'transferencia'   => '🏦 Transferencia',
    'tarjeta_debito'  => '💳 Débito',
    'tarjeta_credito' => '💳 Crédito',
    'mercadopago'     => '📱 Mercado Pago',
];

unset($_SESSION['ultima_venta']);
include 'includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-6">

<div class="card-ms p-5 text-center mb-4">
    <div style="font-size:4rem;margin-bottom:16px">✅</div>
    <h2 style="font-family:'Playfair Display',serif">¡Pedido confirmado!</h2>
    <p class="text-muted">El equipo de Maraja Shop se contactará pronto para coordinar el envío.</p>
    <div style="background:#F0FDF4;border-radius:10px;padding:12px;display:inline-block;margin-top:8px">
        <span style="color:#166534;font-weight:600">Pedido #<?= str_pad($id_venta, 5, '0', STR_PAD_LEFT) ?></span>
    </div>
</div>

<div class="card-ms mb-4">
    <div class="card-header">📦 Detalle del pedido</div>
    <div class="p-4">
        <table class="table mb-0">
        <thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php while($d = $sd->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($d['nombre']) ?></td>
            <td><?= $d['cantidad'] ?></td>
            <td>$<?= number_format($d['precio_unit'],2,',','.') ?></td>
            <td>$<?= number_format($d['precio_unit']*$d['cantidad'],2,',','.') ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
        <tfoot>
        <tr><td colspan="3" class="text-end fw-bold">Total</td>
            <td class="fw-bold" style="color:var(--verde)">$<?= number_format($venta['total'],2,',','.') ?></td></tr>
        </tfoot>
        </table>
    </div>
</div>

<div class="card-ms mb-4">
    <div class="card-header">👤 Datos de envío</div>
    <div class="p-4" style="font-size:.9rem">
        <div class="row g-2">
            <div class="col-6"><span class="text-muted">Nombre:</span> <?= htmlspecialchars($venta['nombre_envio']) ?></div>
            <div class="col-6"><span class="text-muted">Email:</span> <?= htmlspecialchars($venta['email_envio']) ?></div>
            <div class="col-6"><span class="text-muted">Teléfono:</span> <?= htmlspecialchars($venta['telefono']) ?></div>
            <div class="col-6"><span class="text-muted">Ciudad:</span> <?= htmlspecialchars($venta['ciudad']) ?></div>
            <div class="col-12"><span class="text-muted">Dirección:</span> <?= htmlspecialchars($venta['direccion']) ?></div>
            <?php if($venta['notas']): ?>
            <div class="col-12"><span class="text-muted">Notas:</span> <?= htmlspecialchars($venta['notas']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card-ms mb-4">
    <div class="card-header">💳 Método de pago</div>
    <div class="p-4" style="font-size:.95rem">
        <?php if($pago): ?>
        <div class="d-flex justify-content-between mb-2">
            <span><?= $nombres_metodos[$pago['metodo1']] ?? $pago['metodo1'] ?></span>
            <strong>$<?= number_format($pago['monto1'],2,',','.') ?></strong>
        </div>
        <?php if(isset($pago['metodo2'])): ?>
        <div class="d-flex justify-content-between">
            <span><?= $nombres_metodos[$pago['metodo2']] ?? $pago['metodo2'] ?></span>
            <strong>$<?= number_format($pago['monto2'],2,',','.') ?></strong>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <span class="text-muted">—</span>
        <?php endif; ?>
    </div>
</div>

<div class="text-center">
    <a href="productos.php" class="btn btn-verde px-5">Seguir comprando</a>
</div>

</div>
</div>

<?php $conn->close(); include 'includes/footer.php'; ?>
