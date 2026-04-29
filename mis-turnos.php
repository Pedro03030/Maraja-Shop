<?php
require_once 'includes/config.php';
redirigirSiNoLogueado();
$pageTitle = 'Mis Turnos';
include 'includes/header.php';

$conn = getConexion();
$uid = $_SESSION['id_usuario'];

$stmt = $conn->prepare("
    SELECT t.*, a.nombre AS animal_nombre, a.especie
    FROM turnos t
    JOIN animales a ON t.id_animal = a.id_animal
    WHERE t.id_usuario = ?
    ORDER BY t.fecha_turno DESC
");
$stmt->bind_param("i", $uid);
$stmt->execute();
$turnos = $stmt->get_result();
?>

<h1 class="page-title">📅 Mis Turnos</h1>

<?php if($turnos->num_rows === 0): ?>
<div class="text-muted">No tenés turnos solicitados. <a href="animales.php" style="color:var(--verde)">¡Adoptá un animal!</a></div>
<?php else: ?>
<div class="card-ms">
<table class="table mb-0">
<thead>
    <tr><th>Animal</th><th>Especie</th><th>Fecha</th><th>Hora</th><th>Estado</th><th>Observación</th></tr>
</thead>
<tbody>
<?php while($t=$turnos->fetch_assoc()): ?>
<tr>
    <td><strong><?= htmlspecialchars($t['animal_nombre']) ?></strong></td>
    <td><?= htmlspecialchars($t['especie']) ?></td>
    <td><?= date('d/m/Y', strtotime($t['fecha_turno'])) ?></td>
    <td><?= $t['hora_turno'] ? substr($t['hora_turno'],0,5) : '—' ?></td>
    <td><span class="badge-estado estado-<?= $t['estado'] ?>"><?= ucfirst($t['estado']) ?></span></td>
    <td style="font-size:.85rem;color:#888"><?= htmlspecialchars($t['observacion']??'—') ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
<?php endif; ?>

<?php
$stmt->close();
$conn->close();
include 'includes/footer.php';
?>