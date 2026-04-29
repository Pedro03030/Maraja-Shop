<?php
require_once 'includes/config.php';
redirigirSiNoAdmin();
$pageTitle = 'Administrar Productos';

$conn = getConexion();

$action = $_GET['action'] ?? '';
$id     = intval($_GET['id'] ?? 0);
$error  = '';

if ($action === 'delete' && $id) {
    $s = $conn->prepare("UPDATE productos SET activo=0 WHERE id_producto=?");
    $s->bind_param("i", $id); $s->execute(); $s->close();
    header("Location: admin-productos.php?msg=eliminado"); exit();
}

$editando = null;
if ($action === 'edit' && $id) {
    $s = $conn->prepare("SELECT * FROM productos WHERE id_producto=?");
    $s->bind_param("i", $id); $s->execute();
    $editando = $s->get_result()->fetch_assoc();
    $s->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre  = trim($_POST['nombre'] ?? '');
    $precio  = floatval($_POST['precio'] ?? 0);
    $stock   = intval($_POST['stock'] ?? 0);
    $desc    = trim($_POST['descripcion'] ?? '');
    $cat     = trim($_POST['categoria'] ?? '');
    $edit_id = intval($_POST['edit_id'] ?? 0);

    if (!$nombre || $precio <= 0) {
        $error = 'Nombre y precio son obligatorios.';
    } else {
        if ($edit_id) {
            $s = $conn->prepare("UPDATE productos SET nombre=?,precio=?,stock=?,descripcion=?,categoria=? WHERE id_producto=?");
            $s->bind_param("sdissi", $nombre, $precio, $stock, $desc, $cat, $edit_id);
        } else {
            $s = $conn->prepare("INSERT INTO productos (nombre,precio,stock,descripcion,categoria) VALUES (?,?,?,?,?)");
            $s->bind_param("sdiss", $nombre, $precio, $stock, $desc, $cat);
        }
        if ($s->execute()) {
            header("Location: admin-productos.php?msg=" . ($edit_id ? 'editado' : 'creado'));
            exit();
        } else {
            $error = 'Error al guardar.';
        }
        $s->close();
    }
}

$prods = $conn->query("SELECT * FROM productos WHERE activo=1 ORDER BY nombre");
$msg = $_GET['msg'] ?? '';
include 'includes/header.php';
?>

<h1 class="page-title">🛒 Administrar Productos</h1>

<?php if ($msg): ?>
<div class="alert alert-success">✓ Producto <?= htmlspecialchars($msg) ?> con éxito.</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row g-4">
<div class="col-md-4">
<div class="card-ms">
    <div class="card-header"><?= $editando ? '✏️ Editar producto' : '➕ Agregar producto' ?></div>
    <div class="p-4">
    <form method="POST">
        <input type="hidden" name="edit_id" value="<?= $editando ? $editando['id_producto'] : 0 ?>">
        <div class="mb-3">
            <label class="form-label">Nombre *</label>
            <input type="text" name="nombre" class="form-control" required
                   value="<?= htmlspecialchars($editando ? $editando['nombre'] : ($_POST['nombre'] ?? '')) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Precio *</label>
            <input type="number" name="precio" step="0.01" min="0" class="form-control" required
                   value="<?= $editando ? $editando['precio'] : ($_POST['precio'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Stock inicial</label>
            <input type="number" name="stock" min="0" class="form-control"
                   value="<?= $editando ? $editando['stock'] : ($_POST['stock'] ?? 0) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Categoría</label>
            <input type="text" name="categoria" class="form-control"
                   value="<?= htmlspecialchars($editando ? ($editando['categoria'] ?? '') : ($_POST['categoria'] ?? '')) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Descripción</label>
            <textarea name="descripcion" class="form-control" rows="2"><?= htmlspecialchars($editando ? ($editando['descripcion'] ?? '') : ($_POST['descripcion'] ?? '')) ?></textarea>
        </div>
        <button type="submit" class="btn btn-verde w-100"><?= $editando ? 'Guardar cambios' : 'Agregar producto' ?></button>
        <?php if ($editando): ?>
        <a href="admin-productos.php" class="btn btn-verde-outline w-100 mt-2">Cancelar</a>
        <?php endif; ?>
    </form>
    </div>
</div>
</div>

<div class="col-md-8">
<div class="card-ms">
    <div class="card-header">📋 Productos activos</div>
    <table class="table mb-0">
    <thead><tr><th>Nombre</th><th>Precio</th><th>Stock</th><th>Categoría</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php while ($p = $prods->fetch_assoc()): ?>
    <tr>
        <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
        <td>$<?= number_format($p['precio'], 2, ',', '.') ?></td>
        <td style="color:<?= $p['stock'] <= 5 ? '#ef4444' : '#22c55e' ?>;font-weight:600"><?= $p['stock'] ?></td>
        <td style="font-size:.85rem;color:#888"><?= htmlspecialchars($p['categoria'] ?? '—') ?></td>
        <td>
            <a href="?action=edit&id=<?= $p['id_producto'] ?>" class="btn btn-sm btn-verde-outline me-1">Editar</a>
            <a href="?action=delete&id=<?= $p['id_producto'] ?>" class="btn btn-sm btn-danger"
               onclick="return confirm('¿Eliminar este producto?')">Eliminar</a>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
    </table>
</div>
</div>
</div>

<?php $conn->close(); include 'includes/footer.php'; ?>