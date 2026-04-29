<?php
require_once 'includes/config.php';
redirigirSiNoLogueado();
$pageTitle = 'Checkout';

$conn = getConexion();

// Verificar que el carrito no esté vacío
if (empty($_SESSION['carrito'])) {
    header("Location: carrito.php"); exit();
}

// Cargar productos del carrito
$items = [];
$total = 0;
$ids = implode(',', array_map('intval', array_keys($_SESSION['carrito'])));
$prods = $conn->query("SELECT * FROM productos WHERE id_producto IN ($ids) AND activo=1");
while ($p = $prods->fetch_assoc()) {
    $qty = $_SESSION['carrito'][$p['id_producto']];
    $subtotal = $p['precio'] * $qty;
    $items[] = array_merge($p, ['qty' => $qty, 'subtotal' => $subtotal]);
    $total += $subtotal;
}

if (empty($items)) {
    header("Location: carrito.php"); exit();
}

// Datos del usuario logueado
$uStmt = $conn->prepare("SELECT * FROM usuarios WHERE id_usuario=?");
$uStmt->bind_param("i", $_SESSION['id_usuario']); $uStmt->execute();
$usuario = $uStmt->get_result()->fetch_assoc(); $uStmt->close();

$error = '';

// PROCESAR COMPRA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_envio  = trim($_POST['nombre_envio'] ?? '');
    $email_envio   = trim($_POST['email_envio'] ?? '');
    $telefono      = trim($_POST['telefono'] ?? '');
    $direccion     = trim($_POST['direccion'] ?? '');
    $ciudad        = trim($_POST['ciudad'] ?? '');
    $notas         = trim($_POST['notas'] ?? '');
    $metodo1       = $_POST['metodo_pago1'] ?? '';
    $monto1        = floatval(str_replace(',', '.', $_POST['monto1'] ?? $total));
    $metodo2       = $_POST['metodo_pago2'] ?? '';
    $monto2        = floatval(str_replace(',', '.', $_POST['monto2'] ?? 0));
    $dos_metodos   = isset($_POST['dos_metodos']);

    $metodos_validos = ['efectivo','transferencia','tarjeta_debito','tarjeta_credito','mercadopago'];

    if (!$nombre_envio || !$email_envio || !$telefono || !$direccion || !$ciudad) {
        $error = 'Completá todos los datos de contacto y envío.';
    } elseif (!in_array($metodo1, $metodos_validos)) {
        $error = 'Seleccioná un método de pago válido.';
    } elseif ($dos_metodos && (!in_array($metodo2, $metodos_validos) || $metodo2 === $metodo1)) {
        $error = 'El segundo método de pago debe ser diferente al primero y válido.';
    } elseif ($dos_metodos && ($monto1 + $monto2 != $total)) {
        $error = 'La suma de los dos métodos de pago debe ser igual al total ($' . number_format($total,2,',','.') . ').';
    } else {
        // Verificar stock nuevamente
        $stock_ok = true;
        foreach ($items as $item) {
            $ck = $conn->prepare("SELECT stock FROM productos WHERE id_producto=?");
            $ck->bind_param("i", $item['id_producto']); $ck->execute();
            $sk = $ck->get_result()->fetch_assoc(); $ck->close();
            if (!$sk || $sk['stock'] < $item['qty']) {
                $error = "Sin stock suficiente para \"{$item['nombre']}\".";
                $stock_ok = false; break;
            }
        }

        if ($stock_ok) {
            $conn->begin_transaction();
            try {
                $fecha = date('Y-m-d');
                $uid = $_SESSION['id_usuario'];

                // Info de pago como JSON
                $pago_info = ['metodo1' => $metodo1, 'monto1' => $dos_metodos ? $monto1 : $total];
                if ($dos_metodos) {
                    $pago_info['metodo2'] = $metodo2;
                    $pago_info['monto2']  = $monto2;
                }
                $pago_json = json_encode($pago_info);

                // Insertar venta
                $sv = $conn->prepare("INSERT INTO ventas (id_usuario, fecha, total, nombre_envio, email_envio, telefono, direccion, ciudad, notas, metodo_pago) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $sv->bind_param("isdsssssss", $uid, $fecha, $total, $nombre_envio, $email_envio, $telefono, $direccion, $ciudad, $notas, $pago_json);
                $sv->execute();
                $id_venta = $conn->insert_id;
                $sv->close();

                // Detalles y actualizar stock
                foreach ($items as $item) {
                    $sd = $conn->prepare("INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unit) VALUES (?,?,?,?)");
                    $sd->bind_param("iiid", $id_venta, $item['id_producto'], $item['qty'], $item['precio']);
                    $sd->execute(); $sd->close();

                    $nu = $item['stock'] - $item['qty'];
                    $su = $conn->prepare("UPDATE productos SET stock=? WHERE id_producto=?");
                    $su->bind_param("ii", $nu, $item['id_producto']);
                    $su->execute(); $su->close();
                }

                $conn->commit();
                $_SESSION['carrito'] = [];
                $_SESSION['ultima_venta'] = $id_venta;
                header("Location: compra-exitosa.php"); exit();

            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Error al procesar la compra. Intentá de nuevo.';
            }
        }
    }
}

include 'includes/header.php';
?>

<h1 class="page-title">💳 Checkout</h1>

<?php if($error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" id="formCheckout">
<div class="row g-4">

<!-- COLUMNA IZQUIERDA: datos + pago -->
<div class="col-lg-7">

    <!-- Datos personales -->
    <div class="card-ms mb-4">
        <div class="card-header">👤 Datos de contacto</div>
        <div class="p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nombre completo *</label>
                    <input type="text" name="nombre_envio" class="form-control"
                        value="<?= htmlspecialchars($_POST['nombre_envio'] ?? $usuario['nombre'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email_envio" class="form-control"
                        value="<?= htmlspecialchars($_POST['email_envio'] ?? $usuario['email'] ?? '') ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Teléfono *</label>
                    <input type="tel" name="telefono" class="form-control" placeholder="Ej: 11-1234-5678"
                        value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>" required>
                </div>
            </div>
        </div>
    </div>

    <!-- Dirección de envío -->
    <div class="card-ms mb-4">
        <div class="card-header">📦 Dirección de envío</div>
        <div class="p-4">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Dirección *</label>
                    <input type="text" name="direccion" class="form-control" placeholder="Calle, número, piso/depto"
                        value="<?= htmlspecialchars($_POST['direccion'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Ciudad / Localidad *</label>
                    <input type="text" name="ciudad" class="form-control"
                        value="<?= htmlspecialchars($_POST['ciudad'] ?? '') ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Notas para el envío</label>
                    <textarea name="notas" class="form-control" rows="2"
                        placeholder="Instrucciones adicionales, referencias..."><?= htmlspecialchars($_POST['notas'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Métodos de pago -->
    <div class="card-ms mb-4">
        <div class="card-header">💳 Método de pago</div>
        <div class="p-4">

            <?php
            $metodos = [
                'efectivo'        => ['🪙', 'Efectivo'],
                'transferencia'   => ['🏦', 'Transferencia bancaria'],
                'tarjeta_debito'  => ['💳', 'Tarjeta de débito'],
                'tarjeta_credito' => ['💳', 'Tarjeta de crédito'],
                'mercadopago'     => ['📱', 'Mercado Pago'],
            ];
            $sel1 = $_POST['metodo_pago1'] ?? '';
            $sel2 = $_POST['metodo_pago2'] ?? '';
            $doble = isset($_POST['dos_metodos']);
            ?>

            <p class="text-muted mb-3" style="font-size:.9rem">Seleccioná cómo querés pagar. Podés combinar dos métodos.</p>

            <!-- Método 1 -->
            <label class="form-label fw-500">Método principal *</label>
            <div class="row g-2 mb-3" id="metodos1">
                <?php foreach($metodos as $val => [$ico, $label]): ?>
                <div class="col-6 col-md-4">
                    <label class="metodo-card <?= $sel1===$val?'activo':'' ?>" style="cursor:pointer;display:block;border:2px solid <?= $sel1===$val?'var(--verde)':'#E5E0D8' ?>;border-radius:10px;padding:12px;text-align:center;transition:.15s" onclick="selMetodo(this,'metodo_pago1')">
                        <input type="radio" name="metodo_pago1" value="<?= $val ?>" <?= $sel1===$val?'checked':'' ?> style="display:none">
                        <div style="font-size:1.5rem"><?= $ico ?></div>
                        <div style="font-size:.78rem;font-weight:500;margin-top:4px"><?= $label ?></div>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Toggle dos métodos -->
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="dos_metodos" id="chkDos" <?= $doble?'checked':'' ?> onchange="toggleSegundo(this)">
                <label class="form-check-label" for="chkDos" style="font-size:.9rem">
                    Pagar con dos métodos diferentes
                </label>
            </div>

            <!-- Monto método 1 (visible cuando hay dos métodos) -->
            <div id="montos" style="display:<?= $doble?'block':'none' ?>">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:.9rem">Monto con método 1 *</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="monto1" id="monto1" class="form-control"
                                step="0.01" min="0.01"
                                value="<?= $_POST['monto1'] ?? '' ?>"
                                onchange="calcMonto2()"
                                placeholder="0,00">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:.9rem">Monto con método 2</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="monto2" id="monto2" class="form-control"
                                step="0.01" min="0.01" readonly
                                value="<?= $_POST['monto2'] ?? '' ?>"
                                style="background:#F8F4EF">
                        </div>
                        <small class="text-muted">Se calcula automáticamente</small>
                    </div>
                </div>

                <!-- Método 2 -->
                <label class="form-label fw-500">Segundo método *</label>
                <div class="row g-2" id="metodos2">
                    <?php foreach($metodos as $val => [$ico, $label]): ?>
                    <div class="col-6 col-md-4">
                        <label class="metodo-card2 <?= $sel2===$val?'activo':'' ?>" style="cursor:pointer;display:block;border:2px solid <?= $sel2===$val?'var(--verde)':'#E5E0D8' ?>;border-radius:10px;padding:12px;text-align:center;transition:.15s" onclick="selMetodo(this,'metodo_pago2')">
                            <input type="radio" name="metodo_pago2" value="<?= $val ?>" <?= $sel2===$val?'checked':'' ?> style="display:none">
                            <div style="font-size:1.5rem"><?= $ico ?></div>
                            <div style="font-size:.78rem;font-weight:500;margin-top:4px"><?= $label ?></div>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>

</div>

<!-- COLUMNA DERECHA: resumen -->
<div class="col-lg-5">
<div class="card-ms" style="position:sticky;top:20px">
    <div class="card-header">🧾 Resumen del pedido</div>
    <div class="p-4">
        <?php foreach($items as $item): ?>
        <div class="d-flex justify-content-between align-items-start mb-3 pb-3" style="border-bottom:1px solid #F0ECE6">
            <div>
                <div style="font-weight:500;font-size:.9rem"><?= htmlspecialchars($item['nombre']) ?></div>
                <div style="font-size:.8rem;color:#888">x<?= $item['qty'] ?> — $<?= number_format($item['precio'],2,',','.') ?> c/u</div>
            </div>
            <div style="font-weight:700;color:var(--verde);white-space:nowrap">$<?= number_format($item['subtotal'],2,',','.') ?></div>
        </div>
        <?php endforeach; ?>

        <div class="d-flex justify-content-between mb-1" style="font-size:.9rem;color:#666">
            <span>Subtotal</span><span>$<?= number_format($total,2,',','.') ?></span>
        </div>
        <div class="d-flex justify-content-between mb-1" style="font-size:.9rem;color:#666">
            <span>Envío</span><span>A coordinar</span>
        </div>
        <hr>
        <div class="d-flex justify-content-between mb-4">
            <strong style="font-size:1.1rem">Total</strong>
            <strong style="color:var(--verde);font-size:1.3rem">$<?= number_format($total,2,',','.') ?></strong>
        </div>

        <button type="submit" class="btn btn-verde w-100 py-3" style="font-size:1rem">
            ✓ Confirmar pedido
        </button>
        <a href="carrito.php" class="btn btn-verde-outline w-100 mt-2">← Volver al carrito</a>

        <div class="mt-3 p-3" style="background:#F8F4EF;border-radius:10px;font-size:.8rem;color:#666">
            🔒 Tu información es segura. El pedido quedará pendiente de confirmación por el equipo.
        </div>
    </div>
</div>
</div>

</div>
</form>

<script>
const totalGlobal = <?= $total ?>;

function selMetodo(label, name) {
    // Deseleccionar todos del grupo
    const grupo = name === 'metodo_pago1' ? document.querySelectorAll('#metodos1 label') : document.querySelectorAll('#metodos2 label');
    grupo.forEach(l => {
        l.style.borderColor = '#E5E0D8';
        l.querySelector('input').checked = false;
    });
    // Seleccionar el clickeado
    label.style.borderColor = 'var(--verde)';
    label.querySelector('input').checked = true;
}

function toggleSegundo(chk) {
    document.getElementById('montos').style.display = chk.checked ? 'block' : 'none';
    if (!chk.checked) {
        document.getElementById('monto1').value = '';
        document.getElementById('monto2').value = '';
    }
}

function calcMonto2() {
    const m1 = parseFloat(document.getElementById('monto1').value) || 0;
    const m2 = Math.max(0, totalGlobal - m1);
    document.getElementById('monto2').value = m2.toFixed(2);
}
</script>

<?php $conn->close(); include 'includes/footer.php'; ?>
