<?php
require_once 'includes/config.php';
redirigirSiNoVendedor();
$pageTitle = 'Gestionar Turnos';

$conn = getConexion();

// Cambiar estado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_turno = intval($_POST['id_turno'] ?? 0);
    $estado   = $_POST['estado'] ?? '';
    $obs      = trim($_POST['observacion'] ?? '');
    if (in_array($estado, ['aprobado','rechazado','pendiente'])) {
        $stmt = $conn->prepare("UPDATE turnos SET estado=?, observacion=? WHERE id_turno=?");
        $stmt->bind_param("ssi", $estado, $obs, $id_turno);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: gestionar-turnos.php?msg=ok");
    exit();
}

$filtro = $_GET['filtro'] ?? 'todos';
$sql = "SELECT t.*, u.nombre AS usuario_nombre, a.nombre AS animal_nombre
        FROM turnos t
        JOIN usuarios u ON t.id_usuario = u.id_usuario
        JOIN animales a ON t.id_animal = a.id_animal";
if ($filtro !== 'todos') $sql .= " WHERE t.estado='$filtro'";
$sql .= " ORDER BY t.fecha_turno DESC";
$turnos = $conn->query($sql);

include 'includes/header.php';
?>

<h1 class="page-title">📅 Gestionar Turnos</h1>

<?php if(($_GET['msg']??'')==='ok'): ?>
<div class="alert alert-success">✓ Turno actualizado.</div>
<?php endif; ?>

<!-- Filtro -->
<div class="mb-4 d-flex gap-2">
    <?php foreach(['todos'=>'Todos','pendiente'=>'Pendientes','aprobado'=>'Aprobados','rechazado'=>'Rechazados'] as $k=>$v): ?>
    <a href="?filtro=<?= $k ?>" class="btn btn-sm <?= $filtro===$k?'btn-verde':'btn-verde-outline' ?>"><?= $v ?></a>
    <?php endforeach; ?>
</div>

<div class="card-ms">
<table class="table mb-0">
<thead>
    <tr><th>Usuario</th><th>Animal</th><th>Fecha</th><th>Hora</th><th>Estado actual</th><th>Actualizar</th></tr>
</thead>
<tbody>
<?php if($turnos->num_rows===0): ?>
<tr><td colspan="6" class="text-muted py-4 text-center">No hay turnos.</td></tr>
<?php endif; ?>
<?php while($t=$turnos->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($t['usuario_nombre']) ?></td>
    <td><?= htmlspecialchars($t['animal_nombre']) ?></td>
    <td><?= date('d/m/Y', strtotime($t['fecha_turno'])) ?></td>
    <td><?= $t['hora_turno'] ? substr($t['hora_turno'],0,5) : '—' ?></td>
    <td><span class="badge-estado estado-<?= $t['estado'] ?>"><?= ucfirst($t['estado']) ?></span></td>
    <td>
        <div class="d-flex gap-1 align-items-center">
            <select id="estado_<?= $t['id_turno'] ?>" class="form-select form-select-sm" style="width:130px">
                <option value="pendiente" <?= $t['estado']==='pendiente'?'selected':'' ?>>Pendiente</option>
                <option value="aprobado"  <?= $t['estado']==='aprobado' ?'selected':'' ?>>Aprobado</option>
                <option value="rechazado" <?= $t['estado']==='rechazado'?'selected':'' ?>>Rechazado</option>
            </select>
            <input type="text" id="obs_<?= $t['id_turno'] ?>" class="form-control form-control-sm" placeholder="Obs..." value="<?= htmlspecialchars($t['observacion']??'') ?>" style="width:130px">
            <button type="button" class="btn btn-verde btn-sm"
                onclick="actualizarTurno(<?= $t['id_turno'] ?>)">✓</button>
        </div>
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

<!-- Formulario oculto para actualizar turno -->
<form id="formTurno" method="POST" style="display:none">
    <input type="hidden" name="id_turno" id="form_id_turno">
    <input type="hidden" name="estado" id="form_estado">
    <input type="hidden" name="observacion" id="form_observacion">
</form>
<script>
function actualizarTurno(id) {
    document.getElementById('form_id_turno').value = id;
    document.getElementById('form_estado').value = document.getElementById('estado_' + id).value;
    document.getElementById('form_observacion').value = document.getElementById('obs_' + id).value;
    document.getElementById('formTurno').submit();
}
</script>