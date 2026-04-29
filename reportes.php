<?php
require_once 'includes/config.php';
redirigirSiNoVendedor();
$pageTitle = 'Reportes';

$conn = getConexion();

// Ventas por mes
$ventas_mes = $conn->query("
    SELECT DATE_FORMAT(fecha,'%Y-%m') AS mes, COUNT(*) AS cantidad, SUM(total) AS total
    FROM ventas WHERE estado='completada'
    GROUP BY DATE_FORMAT(fecha,'%Y-%m')
    ORDER BY mes DESC LIMIT 6
");

// Productos más vendidos
$top_prods = $conn->query("
    SELECT p.nombre, SUM(d.cantidad) AS unidades, SUM(d.cantidad*d.precio_unit) AS total
    FROM detalle_ventas d
    JOIN productos p ON d.id_producto = p.id_producto
    GROUP BY d.id_producto ORDER BY unidades DESC LIMIT 5
");

// Turnos por estado
$turnos_stats = $conn->query("SELECT estado, COUNT(*) c FROM turnos GROUP BY estado");

// Últimas ventas
$ultimas_ventas = $conn->query("
    SELECT v.*, u.nombre AS usuario
    FROM ventas v
    JOIN usuarios u ON v.id_usuario = u.id_usuario
    ORDER BY v.fecha DESC LIMIT 10
");

include 'includes/header.php';
?>

<h1 class="page-title">📊 Reportes</h1>

<div class="row g-4">

<!-- Ventas por mes -->
<div class="col-md-6">
<div class="card-ms">
    <div class="card-header">💰 Ventas por mes</div>
    <div class="p-3">
    <table class="table mb-0">
    <thead><tr><th>Mes</th><th>Cantidad</th><th>Total</th></tr></thead>
    <tbody>
    <?php while($v=$ventas_mes->fetch_assoc()): ?>
    <tr>
        <td><?= $v['mes'] ?></td>
        <td><?= $v['cantidad'] ?></td>
        <td style="color:var(--verde);font-weight:600">$<?= number_format($v['total'],2,',','.') ?></td>
    </tr>
    <?php endwhile; ?>
    </tbody>
    </table>
    </div>
</div>
</div>

<!-- Top productos -->
<div class="col-md-6">
<div class="card-ms">
    <div class="card-header">🏆 Productos más vendidos</div>
    <div class="p-3">
    <table class="table mb-0">
    <thead><tr><th>Producto</th><th>Unidades</th><th>Total</th></tr></thead>
    <tbody>
    <?php while($p=$top_prods->fetch_assoc()): ?>
    <tr>
        <td style="font-size:.9rem"><?= htmlspecialchars($p['nombre']) ?></td>
        <td><?= $p['unidades'] ?></td>
        <td style="color:var(--verde);font-weight:600">$<?= number_format($p['total'],2,',','.') ?></td>
    </tr>
    <?php endwhile; ?>
    </tbody>
    </table>
    </div>
</div>
</div>

<!-- Turnos por estado -->
<div class="col-md-4">
<div class="card-ms">
    <div class="card-header">📅 Estado de turnos</div>
    <div class="p-4">
    <?php while($t=$turnos_stats->fetch_assoc()): ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="badge-estado estado-<?= $t['estado'] ?>"><?= ucfirst($t['estado']) ?></span>
        <span style="font-weight:700;font-size:1.3rem"><?= $t['c'] ?></span>
    </div>
    <?php endwhile; ?>
    </div>
</div>
</div>

<!-- Últimas ventas -->
<div class="col-md-8">
<div class="card-ms">
    <div class="card-header">🧾 Últimas ventas</div>
    <div>
    <table class="table mb-0">
    <thead><tr><th>#</th><th>Usuario</th><th>Fecha</th><th>Total</th><th>Estado</th></tr></thead>
    <tbody>
    <?php while($v=$ultimas_ventas->fetch_assoc()): ?>
    <tr>
        <td style="color:#aaa">#<?= $v['id_venta'] ?></td>
        <td><?= htmlspecialchars($v['usuario']) ?></td>
        <td><?= date('d/m/Y', strtotime($v['fecha'])) ?></td>
        <td style="color:var(--verde);font-weight:600">$<?= number_format($v['total'],2,',','.') ?></td>
        <td><span class="badge-estado estado-<?= $v['estado'] ?>"><?= ucfirst($v['estado']) ?></span></td>
    </tr>
    <?php endwhile; ?>
    </tbody>
    </table>
    </div>
</div>
</div>

</div>

<?php
$conn->close();
include 'includes/footer.php';
?>