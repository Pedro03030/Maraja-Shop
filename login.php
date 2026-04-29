<?php
require_once 'includes/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = trim($_POST['email'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if (empty($email) || empty($contrasena)) {
        $error = 'Por favor completá todos los campos.';
    } else {
        $conn = getConexion();
        $stmt = $conn->prepare("SELECT id_usuario, nombre, email, contrasena, tipo_usuario FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $usuario = $result->fetch_assoc();
            if (password_verify($contrasena, $usuario['contrasena'])) {
                $_SESSION['id_usuario']   = $usuario['id_usuario'];
                $_SESSION['nombre']       = $usuario['nombre'];
                $_SESSION['email']        = $usuario['email'];
                $_SESSION['tipo_usuario'] = $usuario['tipo_usuario'];
                header("Location: index.php");
                exit();
            } else {
                $error = 'Contraseña incorrecta.';
            }
        } else {
            $error = 'No existe una cuenta con ese email.';
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maraja Shop - Ingresar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --verde:#2D6A4F; --verde-claro:#52B788; --crema:#F8F4EF; --oscuro:#1A1A1A; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'DM Sans',sans-serif; background:var(--crema); min-height:100vh; display:flex; }
        .panel-izq {
            width:55%; background:var(--verde);
            display:flex; flex-direction:column; justify-content:center; align-items:center;
            padding:60px; position:relative; overflow:hidden;
        }
        .panel-izq::before { content:''; position:absolute; width:400px; height:400px; border-radius:50%; background:rgba(82,183,136,.18); top:-100px; right:-100px; }
        .panel-izq::after  { content:''; position:absolute; width:250px; height:250px; border-radius:50%; background:rgba(82,183,136,.12); bottom:40px; left:-60px; }
        .brand { font-family:'Playfair Display',serif; font-size:3.5rem; font-weight:900; color:#fff; letter-spacing:-1px; line-height:1; z-index:1; }
        .brand span { color:var(--verde-claro); }
        .tagline { color:rgba(255,255,255,.75); font-size:1.1rem; margin-top:16px; z-index:1; font-weight:300; }
        .pawprints { font-size:5rem; margin-bottom:24px; z-index:1; animation:float 3s ease-in-out infinite; }
        @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-10px)} }
        .panel-der { width:45%; display:flex; justify-content:center; align-items:center; padding:60px 50px; }
        .login-card { width:100%; max-width:420px; }
        .login-card h2 { font-family:'Playfair Display',serif; font-size:2rem; color:var(--oscuro); margin-bottom:8px; }
        .login-card p.sub { color:#888; font-size:.95rem; margin-bottom:36px; }
        .form-label { font-weight:500; font-size:.9rem; color:var(--oscuro); }
        .form-control { border:2px solid #E5E0D8; border-radius:10px; padding:12px 16px; font-size:.95rem; transition:border-color .2s; background:#fff; }
        .form-control:focus { border-color:var(--verde-claro); box-shadow:0 0 0 3px rgba(82,183,136,.15); }
        .btn-login { background:var(--verde); color:#fff; border:none; border-radius:10px; padding:14px; font-size:1rem; font-weight:500; width:100%; transition:background .2s,transform .1s; }
        .btn-login:hover { background:#235a40; transform:translateY(-1px); }
        .divider { text-align:center; color:#bbb; margin:20px 0; font-size:.85rem; }
        .btn-register { background:transparent; border:2px solid var(--verde); color:var(--verde); border-radius:10px; padding:12px; width:100%; font-weight:500; transition:.2s; text-decoration:none; display:block; text-align:center; }
        .btn-register:hover { background:var(--verde); color:#fff; }
        .alert-custom { background:#FFF5F5; border:1.5px solid #FECACA; color:#B91C1C; border-radius:10px; padding:12px 16px; font-size:.9rem; margin-bottom:20px; }
        .creds-demo { background:#f0f7f4; border-radius:10px; padding:14px 16px; margin-top:28px; font-size:.82rem; color:#555; border:1px dashed var(--verde-claro); }
        .creds-demo strong { color:var(--verde); }
        @media(max-width:768px){ .panel-izq{display:none} .panel-der{width:100%} }
    </style>
</head>
<body>

<div class="panel-izq">
    <div class="pawprints">🐾</div>
    <div class="brand">Maraja<br><span>Shop</span></div>
    <p class="tagline">Productos para mascotas &amp; adopciones</p>
</div>

<div class="panel-der">
    <div class="login-card">
        <div class="text-center mb-4">
            <img src="logo.png" alt="Maraja Shop"
                 style="width:100px;height:100px;object-fit:contain;border-radius:50%;background:#fff;padding:8px;box-shadow:0 4px 24px rgba(45,106,79,.15)">
        </div>
        <h2>Bienvenido de vuelta</h2>
        <p class="sub">Ingresá a tu cuenta para continuar</p>

        <?php if ($error): ?>
            <div class="alert-custom">⚠ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="tu@email.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label">Contraseña</label>
                <input type="password" name="contrasena" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-login">Ingresar <i class="bi bi-arrow-right ms-1"></i></button>
        </form>

        <div class="divider">— o —</div>
        <a href="register.php" class="btn-register">Crear cuenta nueva</a>

        <div class="creds-demo">
            <strong>Cuentas demo (contraseña: password)</strong><br>
            🔴 carlos@example.com — Administrador — admin <br>
            🟡 ana@example.com — Vendedor — abcdef <br>
            🟢 pedro@example.com — Usuario — 123456
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>