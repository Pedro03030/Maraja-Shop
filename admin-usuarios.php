<?php
require_once 'includes/config.php';
redirigirSiNoAdmin();
$pageTitle = 'Administrar Usuarios';

$conn = getConexion();
$error = '';

// Cambiar rol
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_usuario'])) {
    $uid  = intval($_POST['id_usuario']);
    $tipo = $_POST['tipo_usuario'] ?? 'usuario';
    if (in_array($tipo, ['usuario','vendedor','admin']) && $uid != $_SESSION['id_usuario']) {
        $s = $conn->prepare("UPDATE usuarios SET tipo_usuario=? WHERE id_usuario=?");
        $s->bind_param("si", $tipo, $uid); $s->execute(); $s->close();
    }
    header("Location: admin-usuarios.php?msg=ok"); exit();
}

// Eliminar usuario
$action = $_GET['action'] ?? '';
$id     = intval($_GET['id'] ?? 0);
if ($action === 'delete' && $id && $id !== $_SESSION['id_usuario']) {
    $s = $conn->prepare("DELETE FROM usuarios WHERE id_usuario=?");
    $s->bind_param("i", $id); $s->execute(); $s->close();
    header("Location: admin-usuarios.php?msg=eliminado"); exit();
}

$usuarios = $conn->query("SELECT * FROM usuarios ORDER BY tipo_usuario, nombre");
$msg = $_GET['msg'] ?? '';
include 'includes/header.php';
?>

<h1 class="page-title">👥 Administrar Usuarios</h1>

<?php if ($msg === 'ok'): ?><div class="alert alert-success">✓ Usuario actualizado.</div><?php endif; ?>
<?php if ($msg === 'eliminado'): ?><div class="alert alert-warning">Usuario eliminado.</div><?php endif; ?>

<div class="card-ms">
<table class="table mb-0">
<thead><tr><th>Nombre</th><th>Email</th><th>Rol actual</th><th>Cambiar rol</th><th>Acciones</th></tr></thead>
<tbody>
<?php while ($u = $usuarios->fetch_assoc()): ?>
<tr>
    <td><strong><?= htmlspecialchars($u['nombre']) ?></strong><?= $u['id_usuario']===$_SESSION['id_usuario'] ? ' <span style="font-size:.75rem;color:#aaa">(vos)</span>' : '' ?></td>
    <td style="font-size:.88rem;color:#666"><?= htmlspecialchars($u['email']) ?></td>
    <td><span class="badge-rol badge-<?= $u['tipo_usuario'] ?>"><?= ucfirst($u['tipo_usuario']) ?></span></td>
    <td>
        <?php if ($u['id_usuario'] !== $_SESSION['id_usuario']): ?>
        <div class="d-flex gap-2 align-items-center">
            <select id="rol_<?= $u['id_usuario'] ?>" class="form-select form-select-sm" style="width:130px">
                <?php foreach (['usuario','vendedor','admin'] as $rol): ?>
                <option value="<?= $rol ?>" <?= $u['tipo_usuario']===$rol?'selected':'' ?>><?= ucfirst($rol) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-verde btn-sm"
                onclick="cambiarRol(<?= $u['id_usuario'] ?>, document.getElementById('rol_<?= $u['id_usuario'] ?>').value)">✓</button>
        </div>
        <?php else: ?>
        <span class="text-muted" style="font-size:.85rem">—</span>
        <?php endif; ?>
    </td>
    <td>
        <?php if ($u['id_usuario'] !== $_SESSION['id_usuario']): ?>
        <a href="?action=delete&id=<?= $u['id_usuario'] ?>" class="btn btn-sm btn-danger"
           onclick="return confirm('¿Eliminar al usuario <?= htmlspecialchars(addslashes($u['nombre'])) ?>?')">Eliminar</a>
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>

<!-- Formulario oculto para cambiar rol -->
<form id="formRol" method="POST" style="display:none">
    <input type="hidden" name="id_usuario" id="form_id_usuario">
    <input type="hidden" name="tipo_usuario" id="form_tipo_usuario">
</form>
<script>
function cambiarRol(uid, tipo) {
    document.getElementById('form_id_usuario').value = uid;
    document.getElementById('form_tipo_usuario').value = tipo;
    document.getElementById('formRol').submit();
}
</script>

<?php $conn->close(); include 'includes/footer.php'; ?>