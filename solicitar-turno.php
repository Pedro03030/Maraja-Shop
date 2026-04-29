<?php
require_once 'includes/config.php';
redirigirSiNoLogueado();
$pageTitle = 'Solicitar Turno';

$conn = getConexion();
$id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM animales WHERE id_animal=? AND estado_adopcion='disponible'");
$stmt->bind_param("i", $id);
$stmt->execute();
$animal = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$animal) { header("Location: animales.php"); exit(); }

$error = ''; $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha = $_POST['fecha_turno'] ?? '';
    $hora  = $_POST['hora_turno'] ?? '';
    if (!$fecha || !$hora) {
        $error = 'Completá todos los campos.';
    } elseif ($fecha < date('Y-m-d')) {
        $error = 'La fecha debe ser futura.';
    } else {
        $uid = $_SESSION['id_usuario'];
        $stmt = $conn->prepare("INSERT INTO turnos (id_usuario, id_animal, fecha_turno, hora_turno) VALUES (?,?,?,?)");
        $stmt->bind_param("iiss", $uid, $id, $fecha, $hora);
        if ($stmt->execute()) {
            $ok = 'Turno solicitado con éxito. El equipo lo confirmará pronto.';
        } else {
            $error = 'Error al solicitar el turno.';
        }
        $stmt->close();
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-md-6 col-lg-5">
<div class="card-ms p-5">
    <a href="animales.php" style="color:var(--verde);text-decoration:none;font-size:.9rem">← Volver</a>
    <div style="font-size:4rem;text-align:center;margin:20px 0"><?= $animal['especie']==='Perro'?'🐶':'🐱' ?></div>
    <h2 style="font-family:'Playfair Display',serif;text-align:center">Adoptar a <?= htmlspecialchars($animal['nombre']) ?></h2>
    <p class="text-muted text-center mb-4"><?= htmlspecialchars($animal['especie']) ?>, <?= $animal['edad'] ?> año(s)</p>

    <?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if($ok): ?><div class="alert alert-success"><?= htmlspecialchars($ok) ?></div><?php endif; ?>

    <?php if(!$ok): ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label fw-500">Fecha del turno</label>
            <input type="date" name="fecha_turno" class="form-control" min="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="mb-4">
            <label class="form-label fw-500">Hora preferida</label>
            <select name="hora_turno" class="form-select" required>
                <option value="">Seleccioná una hora</option>
                <?php
                $horas = ['09:00','10:00','11:00','12:00','14:00','15:00','16:00','17:00'];
                foreach($horas as $h): ?>
                <option value="<?= $h ?>"><?= $h ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-verde w-100 py-3">Solicitar turno ❤️</button>
    </form>
    <?php else: ?>
    <div class="text-center mt-3">
        <a href="mis-turnos.php" class="btn btn-verde px-4">Ver mis turnos</a>
    </div>
    <?php endif; ?>
</div>
</div>
</div>

<?php $conn->close(); include 'includes/footer.php'; ?>