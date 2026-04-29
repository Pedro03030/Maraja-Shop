<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maraja Shop - Registrarse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root { --verde:#2D6A4F; --verde-claro:#52B788; --crema:#F8F4EF; }
        body { font-family:'DM Sans',sans-serif; background:var(--crema); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:40px 20px; }
        .card-reg { background:#fff; border-radius:20px; padding:48px 44px; width:100%; max-width:500px; box-shadow:0 8px 40px rgba(0,0,0,.08); }
        h2 { font-family:'Playfair Display',serif; font-size:1.9rem; color:#1A1A1A; }
        .form-control { border:2px solid #E5E0D8; border-radius:10px; padding:12px 16px; }
        .form-control:focus { border-color:var(--verde-claro); box-shadow:0 0 0 3px rgba(82,183,136,.15); }
        .btn-reg { background:var(--verde); color:#fff; border:none; border-radius:10px; padding:14px; width:100%; font-size:1rem; font-weight:500; }
        .btn-reg:hover { background:#235a40; }
        .alert-ok { background:#F0FDF4; border:1.5px solid #86EFAC; color:#166534; border-radius:10px; padding:12px 16px; }
        .alert-err { background:#FFF5F5; border:1.5px solid #FECACA; color:#B91C1C; border-radius:10px; padding:12px 16px; }
        .back-link { color:var(--verde); text-decoration:none; font-size:.9rem; }
    </style>
</head>
<body>
<?php
require_once 'includes/config.php';
$error = ''; $ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pass   = $_POST['contrasena'] ?? '';
    $pass2  = $_POST['contrasena2'] ?? '';

    if (empty($nombre) || empty($email) || empty($pass)) {
        $error = 'Todos los campos son obligatorios.';
    } elseif ($pass !== $pass2) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (strlen($pass) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } else {
        $conn = getConexion();
        $check = $conn->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Ya existe una cuenta con ese email.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, contrasena, tipo_usuario) VALUES (?,?,?,'usuario')");
            $stmt->bind_param("sss", $nombre, $email, $hash);
            if ($stmt->execute()) {
                $ok = 'Cuenta creada con éxito. <a href="login.php">Iniciá sesión</a>.';
            } else {
                $error = 'Error al crear la cuenta.';
            }
            $stmt->close();
        }
        $check->close();
        $conn->close();
    }
}
?>
<div class="card-reg">
    <div class="text-center mb-3">
        <img src="logo.png" alt="Maraja Shop"
             style="width:100px;height:100px;object-fit:contain;border-radius:50%;background:#fff;padding:8px;box-shadow:0 4px 24px rgba(45,106,79,.15)">
    </div>
    <h2 class="mt-1 mb-1">Crear cuenta</h2>
    <p class="text-muted mb-4" style="font-size:.9rem">Registrate para comprar y adoptar</p>

    <?php if($error): ?><div class="alert-err mb-3">⚠ <?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if($ok):    ?><div class="alert-ok mb-3">✓ <?= $ok ?></div><?php endif; ?>

    <?php if(!$ok): ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label fw-500">Nombre completo</label>
            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre']??'') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label fw-500">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email']??'') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label fw-500">Contraseña</label>
            <input type="password" name="contrasena" class="form-control" required>
        </div>
        <div class="mb-4">
            <label class="form-label fw-500">Confirmar contraseña</label>
            <input type="password" name="contrasena2" class="form-control" required>
        </div>
        <button type="submit" class="btn-reg">Crear cuenta</button>
    </form>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>