<?php
require_once 'includes/config.php';
$pageTitle = 'Inicio';
include 'includes/header.php';

$conn = getConexion();

// Stats
$stats = [];
$stats['productos'] = $conn->query("SELECT COUNT(*) c FROM productos WHERE activo=1")->fetch_assoc()['c'];
$stats['animales']  = $conn->query("SELECT COUNT(*) c FROM animales WHERE estado_adopcion='disponible'")->fetch_assoc()['c'];
$stats['turnos']    = $conn->query("SELECT COUNT(*) c FROM turnos WHERE estado='pendiente'")->fetch_assoc()['c'];
$stats['ventas']    = $conn->query("SELECT COUNT(*) c FROM ventas WHERE fecha=CURDATE()")->fetch_assoc()['c'];

// Últimos productos
$prods = $conn->query("SELECT * FROM productos WHERE activo=1 ORDER BY fecha_carga DESC LIMIT 6");

// Animales disponibles
$animales = $conn->query("SELECT * FROM animales WHERE estado_adopcion='disponible' LIMIT 4");
?>

<?php if (estaLogueado()): ?>
<p class="text-muted mb-4">Buenos días, <strong><?= htmlspecialchars($_SESSION['nombre']) ?></strong> 👋</p>

<!-- Stats -->

<?php else: ?>
<!-- Hero para no logueados -->
<div class="text-center py-5 mb-5">
    <img src="logo.png" alt="Maraja Shop"
         style="width:180px;height:180px;object-fit:contain;border-radius:50%;background:#fff;padding:12px;box-shadow:0 8px 40px rgba(45,106,79,.18);margin-bottom:28px">
    <h1 style="font-family:'Playfair Display',serif;font-size:2.8rem;color:var(--verde)">Bienvenido a Maraja Shop</h1>
    <p class="text-muted mt-2 mb-4" style="font-size:1.1rem">Productos para mascotas y gestión de adopciones</p>
    <a href="login.php" class="btn btn-verde px-4 py-2 me-2">Ingresar</a>
    <a href="register.php" class="btn btn-verde-outline px-4 py-2">Registrarse</a>
</div>
<?php endif; ?>

<!-- Productos destacados -->
<h2 class="page-title">🛒 Productos disponibles</h2>
<div class="row g-3 mb-5">
<?php while($p = $prods->fetch_assoc()): ?>
<div class="col-6 col-md-4 col-lg-2">
    <div class="card-ms h-100 p-3 text-center">
        <div style="font-size:2.5rem;margin-bottom:8px">🐾</div>
        <div style="font-weight:600;font-size:.9rem;line-height:1.3;margin-bottom:6px"><?= htmlspecialchars($p['nombre']) ?></div>
        <div style="color:var(--verde);font-weight:700;font-size:1.1rem">$<?= number_format($p['precio'],2,',','.') ?></div>
        <div style="font-size:.78rem;color:#aaa;margin-bottom:10px">Stock: <?= $p['stock'] ?></div>
        <?php if(estaLogueado()): ?>
        <a href="comprar.php?id=<?= $p['id_producto'] ?>" class="btn btn-verde btn-sm w-100">Comprar</a>
        <?php endif; ?>
    </div>
</div>
<?php endwhile; ?>
</div>
<div class="text-center mb-5">
    <a href="productos.php" class="btn btn-verde-outline px-4">Ver todos los productos →</a>
</div>

<!-- Animales en adopción -->
<h2 class="page-title">❤️ Animales en adopción</h2>
<div class="row g-3">
<?php while($a = $animales->fetch_assoc()): ?>
<div class="col-6 col-md-3">
    <div class="card-ms h-100 p-4 text-center">
        <div style="font-size:3rem;margin-bottom:10px"><?= $a['especie']==='Perro'?'🐶':'🐱' ?></div>
        <div style="font-weight:700;font-size:1.05rem"><?= htmlspecialchars($a['nombre']) ?></div>
        <div style="color:#888;font-size:.85rem;margin-bottom:4px"><?= htmlspecialchars($a['especie']) ?><?= $a['raza'] ? ' · '.$a['raza'] : '' ?></div>
        <div style="color:#aaa;font-size:.8rem;margin-bottom:12px"><?= $a['edad'] ?> año(s)</div>
        <span class="badge-estado estado-<?= $a['estado_adopcion'] ?>"><?= ucfirst(str_replace('_',' ',$a['estado_adopcion'])) ?></span>
        <?php if(estaLogueado()): ?>
        <br><a href="solicitar-turno.php?id=<?= $a['id_animal'] ?>" class="btn btn-verde btn-sm mt-2 w-100">Solicitar turno</a>
        <?php endif; ?>
    </div>
</div>
<?php endwhile; ?>
</div>
<div class="text-center mt-4">
    <a href="animales.php" class="btn btn-verde-outline px-4">Ver todos los animales →</a>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>