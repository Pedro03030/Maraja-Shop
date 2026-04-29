<?php
require_once 'includes/config.php';
redirigirSiNoVendedor();
$pageTitle = 'Historial Médico';

$conn = getConexion();
$id_animal = intval($_GET['id'] ?? 0);

$sa = $conn->prepare("SELECT * FROM animales WHERE id_animal=?");
$sa->bind_param("i", $id_animal); $sa->execute();
$animal = $sa->get_result()->fetch_assoc();
$sa->close();

if (!$animal) { header("Location: animales.php"); exit(); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $desc  = trim($_POST['descripcion'] ?? '');
    $tipo  = trim($_POST['tipo'] ?? '');
    $vet   = trim($_POST['veterinario'] ?? '');
    $fecha = $_POST['fecha'] ?? date('Y-m-d');

    if (!$desc || !$fecha) {
        $error = 'Descripción y fecha son obligatorias.';
    } else {
        $s = $conn->prepare("INSERT INTO historial_medico (id_animal,descripcion,tipo,veterinario,fecha) VALUES (?,?,?,?,?)");
        $s->bind_param("issss", $id_animal, $desc, $tipo, $vet, $fecha);
        if ($s->execute()) {
            header("Location: historial-medico.php?id=$id_animal&msg=ok");
            exit();
        }
        $s->close();
        $error = 'Error al guardar.';
    }
}

// Eliminar registro
if (($_GET['action'] ?? '') === 'delete' && isset($_GET['hid'])) {
    $hid = intval($_GET['hid']);
    $s = $conn->prepare("DELETE FROM historial_medico WHERE id_historial=? AND id_animal=?");
    $s->bind_param("ii", $hid, $id_animal); $s->execute(); $s->close();
    header("Location: historial-medico.php?id=$id_animal&msg=eliminado"); exit();
}

$historial = $conn->query("SELECT * FROM historial_medico WHERE id_animal=$id_animal ORDER BY fecha DESC");
$msg = $_GET['msg'] ?? '';
include 'includes/header.php';
?>

<div class="mb-3">
    <a href="admin-animales.php" style="color:var(--verde);text-decoration:none">← Volver a animales</a>
</div>

<h1 class="page-title">🏥 Historial médico — <?= htmlspecialchars($animal['nombre']) ?></h1>
<p class="text-muted mb-4"><?= htmlspecialchars($animal['especie']) ?><?= $animal['raza'] ? ' · '.$animal['raza'] : '' ?> · <?= $animal['edad'] ?> año(s)</p>

<?php if ($msg === 'ok'): ?><div class="alert alert-success">✓ Registro agregado.</div><?php endif; ?>
<?php if ($msg === 'eliminado'): ?><div class="alert alert-warning">Registro eliminado.</div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="row g-4">
<!-- Formulario -->
<div class="col-md-4">
<div class="card-ms">
    <div class="card-header">➕ Nuevo registro</div>
    <div class="p-4">
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Descripción *</label>
            <textarea name="descripcion" class="form-control" rows="3" required></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Tipo</label>
            <select name="tipo" class="form-select">
                <option value="">— Seleccionar —</option>
                <?php foreach (['Vacunación','Desparasitación','Control','Cirugía','Tratamiento','Otro'] as $t): ?>
                <option value="<?= $t ?>"><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Veterinario</label>
            <input type="text" name="veterinario" class="form-control">
        </div>
        <div class="mb-3">
            <label class="form-label">Fecha *</label>
            <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <button type="submit" class="btn btn-verde w-100">Guardar registro</button>
    </form>
    </div>
</div>
</div>

<!-- Historial -->
<div class="col-md-8">
<div class="card-ms">
    <div class="card-header">📋 Registros médicos</div>
    <?php if ($historial->num_rows === 0): ?>
    <div class="p-4 text-muted">Sin registros médicos aún.</div>
    <?php else: ?>
    <table class="table mb-0">
    <thead><tr><th>Fecha</th><th>Tipo</th><th>Descripción</th><th>Veterinario</th><th></th></tr></thead>
    <tbody>
    <?php while ($h = $historial->fetch_assoc()): ?>
    <tr>
        <td style="white-space:nowrap"><?= date('d/m/Y', strtotime($h['fecha'])) ?></td>
        <td><span style="background:#E7F5EE;color:var(--verde);font-size:.78rem;padding:3px 8px;border-radius:20px"><?= htmlspecialchars($h['tipo'] ?? '—') ?></span></td>
        <td style="font-size:.88rem"><?= htmlspecialchars($h['descripcion']) ?></td>
        <td style="font-size:.85rem;color:#888"><?= htmlspecialchars($h['veterinario'] ?? '—') ?></td>
        <td>
            <?php if (esAdmin()): ?>
            <a href="?id=<?= $id_animal ?>&action=delete&hid=<?= $h['id_historial'] ?>"
               onclick="return confirm('¿Eliminar este registro?')" class="btn btn-sm btn-danger">✕</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
    </table>
    <?php endif; ?>
</div>
</div>
</div>

<?php $conn->close(); include 'includes/footer.php'; ?>