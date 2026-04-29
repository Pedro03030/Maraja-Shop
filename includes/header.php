<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maraja Shop - <?= $pageTitle ?? 'Inicio' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --verde:#2D6A4F; --verde-claro:#52B788; --crema:#F8F4EF;
            --tierra:#B7791F; --oscuro:#1A1A1A;
        }
        body { font-family:'DM Sans',sans-serif; background:var(--crema); min-height:100vh; }
        .navbar { background:var(--verde) !important; padding:14px 0; box-shadow:0 2px 20px rgba(0,0,0,.15); }
        .navbar-brand { font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:900; color:#fff !important; }
        .navbar-brand span { color:var(--verde-claro); }
        .nav-link { color:rgba(255,255,255,.85) !important; font-weight:400; font-size:.93rem; padding:6px 14px !important; border-radius:7px; transition:.15s; }
        .nav-link:hover, .nav-link.active { background:rgba(255,255,255,.15); color:#fff !important; }
        .badge-rol { font-size:.7rem; padding:3px 8px; border-radius:20px; }
        .badge-admin   { background:#FEF3C7; color:#92400E; }
        .badge-vendedor{ background:#DBEAFE; color:#1E40AF; }
        .badge-usuario { background:#D1FAE5; color:#065F46; }
        .main-content { padding: 32px 0 60px; }
        .card-ms {
            background:#fff;
            border:none;
            border-radius:16px;
            box-shadow:0 2px 16px rgba(0,0,0,.06);
            overflow:hidden;
        }
        .card-ms .card-header {
            background:var(--verde);
            color:#fff;
            font-weight:600;
            font-size:1.05rem;
            padding:16px 22px;
            border:none;
        }
        .btn-verde  { background:var(--verde); color:#fff; border:none; border-radius:8px; }
        .btn-verde:hover { background:#235a40; color:#fff; }
        .btn-verde-outline { border:2px solid var(--verde); color:var(--verde); background:transparent; border-radius:8px; }
        .btn-verde-outline:hover { background:var(--verde); color:#fff; }
        .table th { background:#F8F4EF; font-weight:600; font-size:.88rem; color:#555; border:none; }
        .table td { vertical-align:middle; border-color:#F0ECE6; }
        .badge-estado { padding:5px 12px; border-radius:20px; font-size:.8rem; font-weight:500; }
        .estado-pendiente  { background:#FEF3C7; color:#92400E; }
        .estado-aprobado   { background:#D1FAE5; color:#065F46; }
        .estado-rechazado  { background:#FEE2E2; color:#991B1B; }
        .estado-disponible { background:#D1FAE5; color:#065F46; }
        .estado-en_proceso { background:#DBEAFE; color:#1E40AF; }
        .estado-adoptado   { background:#F3F4F6; color:#374151; }
        .estado-completada { background:#D1FAE5; color:#065F46; }
        .estado-cancelada  { background:#FEE2E2; color:#991B1B; }
        .page-title { font-family:'Playfair Display',serif; font-size:1.8rem; color:var(--oscuro); margin-bottom:24px; }
        .alert { border-radius:10px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
      <img src="logo.png" alt="Maraja" style="height:52px;width:52px;object-fit:contain;border-radius:50%;background:#fff;padding:4px;box-shadow:0 0 0 2px rgba(255,255,255,0.4)">
      Maraja<span>Shop</span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span style="color:#fff"><i class="bi bi-list fs-4"></i></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto ms-3 gap-1">
        <li class="nav-item"><a class="nav-link <?= ($pageTitle??'')==='Inicio'?'active':'' ?>" href="index.php"><i class="bi bi-house me-1"></i>Inicio</a></li>
        <li class="nav-item"><a class="nav-link <?= ($pageTitle??'')==='Productos'?'active':'' ?>" href="productos.php"><i class="bi bi-bag me-1"></i>Productos</a></li>
        <li class="nav-item"><a class="nav-link <?= ($pageTitle??'')==='Adopciones'?'active':'' ?>" href="animales.php"><i class="bi bi-heart me-1"></i>Adoptar</a></li>
        <?php if(estaLogueado()): ?>
        <li class="nav-item"><a class="nav-link" href="mis-turnos.php"><i class="bi bi-calendar me-1"></i>Mis Turnos</a></li>
        <?php endif; ?>
        <?php if(isset($_SESSION['tipo_usuario']) && ($_SESSION['tipo_usuario']==='vendedor' || $_SESSION['tipo_usuario']==='admin')): ?>
        <li class="nav-item"><a class="nav-link" href="gestionar-turnos.php"><i class="bi bi-calendar-check me-1"></i>Turnos</a></li>
        <li class="nav-item"><a class="nav-link" href="stock.php"><i class="bi bi-box-seam me-1"></i>Stock</a></li>
        <?php endif; ?>
        <?php if(isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario']==='admin'): ?>
        <li class="nav-item"><a class="nav-link" href="admin-productos.php"><i class="bi bi-plus-circle me-1"></i>Agregar productos</a></li>
        <li class="nav-item"><a class="nav-link" href="admin-animales.php"><i class="bi bi-paw me-1"></i>Animales</a></li>
        <li class="nav-item"><a class="nav-link" href="admin-usuarios.php"><i class="bi bi-people me-1"></i>Usuarios</a></li>
        <?php endif; ?>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <?php if(estaLogueado()): ?>
          <?php $cantCarrito = array_sum($_SESSION['carrito'] ?? []); ?>
          <a href="carrito.php" class="btn btn-sm btn-outline-light rounded-pill position-relative" style="padding:6px 14px">
            <i class="bi bi-cart3"></i>
            <?php if($cantCarrito > 0): ?>
            <span style="position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff;border-radius:50%;font-size:.65rem;width:18px;height:18px;display:flex;align-items:center;justify-content:center;font-weight:700"><?= $cantCarrito ?></span>
            <?php endif; ?>
          </a>
          <span class="badge-rol badge-<?= $_SESSION['tipo_usuario'] ?>  "><?= ucfirst($_SESSION['tipo_usuario']) ?></span>
          <span class="text-white-50 small"><?= htmlspecialchars($_SESSION['nombre']) ?></span>
          <a href="logout.php" class="btn btn-sm btn-outline-light rounded-pill ms-1">Salir</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-sm btn-light rounded-pill">Ingresar</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<div class="main-content">
<div class="container">