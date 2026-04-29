<?php
require_once 'includes/config.php';
redirigirSiNoAdmin();
$pageTitle = 'Administrar Animales';

$conn = getConexion();
$action = $_GET['action'] ?? '';
$id     = intval($_GET['id'] ?? 0);
$error  = '';

if ($action === 'delete' && $id) {
    $s = $conn->prepare("DELETE FROM animales WHERE id_animal=?");
    $s->bind_param("i", $id); $s->execute(); $s->close();
    header("Location: admin-animales.php?msg=eliminado"); exit();
}

$editando = null;
if ($action === 'edit' && $id) {
    $s = $conn->prepare("SELECT * FROM animales WHERE id_animal=?");
    $s->bind_param("i", $id); $s->execute();
    $editando = $s->get_result()->fetch_assoc();
    $s->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre  = trim($_POST['nombre'] ?? '');
    $especie = trim($_POST['especie'] ?? '');
    $raza    = trim($_POST['raza'] ?? '');
    $edad    = intval($_POST['edad'] ?? 0);
    $desc    = trim($_POST['descripcion'] ?? '');
    $estado  = $_POST['estado_adopcion'] ?? 'disponible';
    $edit_id = intval($_POST['edit_id'] ?? 0);

    if (!$nombre || !$especie) {
        $error = 'Nombre y especie son obligatorios.';
    } else {
        if ($edit_id) {
            $s = $conn->prepare("UPDATE animales SET nombre=?,especie=?,raza=?,edad=?,descripcion=?,estado_adopcion=? WHERE id_animal=?");
            $s->bind_param("sssissi", $nombre, $especie, $raza, $edad, $desc, $estado, $edit_id);
        } else {
            $s = $conn->prepare("INSERT INTO animales (nombre,especie,raza,edad,descripcion,estado_adopcion) VALUES (?,?,?,?,?,?)");
            $s->bind_param("sssiss", $nombre, $especie, $raza, $edad, $desc, $estado);
        }
        if ($s->execute()) {
            header("Location: admin-animales.php?msg=" . ($edit_id ? 'editado' : 'creado'));
            exit();
        } else {
            $error = 'Error al guardar.';
        }
        $s->close();
    }
}

$animales = $conn->query("SELECT * FROM animales ORDER BY nombre");
$msg = $_GET['msg'] ?? '';
include 'includes/header.php';
?>

<h1 class="page-title">🐾 Administrar Animales</h1>

<?php if ($msg): ?><div class="alert alert-success">✓ Animal <?= htmlspecialchars($msg) ?> con éxito.</div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="row g-4">
<div class="col-md-4">
<div class="card-ms">
    <div class="card-header"><?= $editando ? '✏️ Editar animal' : '➕ Registrar animal' ?></div>
    <div class="p-4">
    <form method="POST">
        <input type="hidden" name="edit_id" value="<?= $editando ? $editando['id_animal'] : 0 ?>">
        <div class="mb-3">
            <label class="form-label">Nombre *</label>
            <input type="text" name="nombre" class="form-control" required
                   value="<?= htmlspecialchars($editando ? $editando['nombre'] : '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Especie *</label>
            <select name="especie" class="form-select" required>
                <?php foreach (['Perro','Gato','Conejo','Pájaro','Otro'] as $e): ?>
                <option value="<?= $e ?>" <?= ($editando && $editando['especie']===$e)?'selected':'' ?>><?= $e ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Raza</label>
            <input type="text" name="raza" class="form-control"
                   value="<?= htmlspecialchars($editando ? ($editando['raza'] ?? '') : '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Edad (años)</label>
            <input type="number" name="edad" min="0" class="form-control"
                   value="<?= $editando ? $editando['edad'] : 0 ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Estado</label>
            <select name="estado_adopcion" class="form-select">
                <option value="disponible" <?= ($editando && $editando['estado_adopcion']==='disponible')?'selected':'' ?>>Disponible</option>
                <option value="en_proceso" <?= ($editando && $editando['estado_adopcion']==='en_proceso')?'selected':'' ?>>En proceso</option>
                <option value="adoptado"   <?= ($editando && $editando['estado_adopcion']==='adoptado')  ?'selected':'' ?>>Adoptado</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Descripción</label>
            <textarea name="descripcion" class="form-control" rows="2"><?= htmlspecialchars($editando ? ($editando['descripcion'] ?? '') : '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-verde w-100"><?= $editando ? 'Guardar cambios' : 'Registrar animal' ?></button>
        <?php if ($editando): ?>
        <a href="admin-animales.php" class="btn btn-verde-outline w-100 mt-2">Cancelar</a>
        <?php endif; ?>
    </form>
    </div>
</div>
</div>

<div class="col-md-8">
<div class="card-ms">
    <div class="card-header">🐾 Animales registrados</div>
    <table class="table mb-0">
    <thead><tr><th>Nombre</th><th>Especie</th><th>Edad</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php while ($a = $animales->fetch_assoc()): ?>
    <tr>
        <td><strong><?= htmlspecialchars($a['nombre']) ?></strong></td>
        <td><?= htmlspecialchars($a['especie']) ?><?= $a['raza'] ? ' · '.$a['raza'] : '' ?></td>
        <td><?= $a['edad'] ?> año(s)</td>
        <td><span class="badge-estado estado-<?= $a['estado_adopcion'] ?>"><?= ucfirst(str_replace('_',' ',$a['estado_adopcion'])) ?></span></td>
        <td>
            <a href="historial-medico.php?id=<?= $a['id_animal'] ?>" class="btn btn-sm btn-verde-outline me-1">Historial</a>
            <a href="?action=edit&id=<?= $a['id_animal'] ?>" class="btn btn-sm btn-verde-outline me-1">Editar</a>
            <a href="?action=delete&id=<?= $a['id_animal'] ?>" class="btn btn-sm btn-danger"
               onclick="return confirm('¿Eliminar este animal?')">Eliminar</a>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
    </table>
</div>
</div>
</div>

<?php $conn->close(); include 'includes/footer.php'; ?>