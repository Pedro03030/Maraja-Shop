<?php
require_once 'includes/config.php';
$pageTitle = 'Adopciones';
include 'includes/header.php';

$conn = getConexion();
$animales = $conn->query("SELECT * FROM animales ORDER BY estado_adopcion, nombre");
?>

<h1 class="page-title">❤️ Animales en adopción</h1>

<div class="row g-3">
<?php while($a=$animales->fetch_assoc()): ?>
<div class="col-6 col-md-4 col-lg-3">
    <div class="card-ms h-100 p-4 d-flex flex-column">
        <div style="font-size:3.5rem;text-align:center;margin-bottom:10px"><?= $a['especie']==='Perro'?'🐶':'🐱' ?></div>
        <div style="font-weight:700;font-size:1.1rem;text-align:center"><?= htmlspecialchars($a['nombre']) ?></div>
        <div style="color:#888;font-size:.85rem;text-align:center;margin-bottom:4px">
            <?= htmlspecialchars($a['especie']) ?><?= $a['raza']?' · '.htmlspecialchars($a['raza']):'' ?>
        </div>
        <div style="color:#aaa;font-size:.8rem;text-align:center;margin-bottom:8px"><?= $a['edad'] ?> año(s)</div>
        <?php if($a['descripcion']): ?>
        <div style="font-size:.82rem;color:#666;text-align:center;flex:1;margin-bottom:12px"><?= htmlspecialchars($a['descripcion']) ?></div>
        <?php endif; ?>
        <div style="text-align:center;margin-bottom:12px">
            <span class="badge-estado estado-<?= $a['estado_adopcion'] ?>"><?= ucfirst(str_replace('_',' ',$a['estado_adopcion'])) ?></span>
        </div>
        <?php if(estaLogueado() && $a['estado_adopcion']==='disponible'): ?>
        <a href="solicitar-turno.php?id=<?= $a['id_animal'] ?>" class="btn btn-verde btn-sm mt-auto">Solicitar turno</a>
        <?php elseif(!estaLogueado() && $a['estado_adopcion']==='disponible'): ?>
        <a href="login.php" class="btn btn-verde-outline btn-sm mt-auto">Ingresar para adoptar</a>
        <?php else: ?>
        <button class="btn btn-secondary btn-sm mt-auto" disabled>No disponible</button>
        <?php endif; ?>
        
        <?php if(esVendedor()): ?>
        <a href="historial-medico.php?id=<?= $a['id_animal'] ?>" class="btn btn-verde-outline btn-sm mt-1" style="font-size:.78rem">Ver historial médico</a>
        <?php endif; ?>
    </div>
</div>
<?php endwhile; ?>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>