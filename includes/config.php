<?php
// Iniciar sesión PRIMERO, antes de cualquier otra cosa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuración de conexión a la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'maraja_shop');

function getConexion() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

function estaLogueado() {
    return isset($_SESSION['id_usuario']);
}

function esAdmin() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin';
}

function esVendedor() {
    return isset($_SESSION['tipo_usuario']) && 
           ($_SESSION['tipo_usuario'] === 'vendedor' || $_SESSION['tipo_usuario'] === 'admin');
}

function redirigirSiNoLogueado() {
    if (!estaLogueado()) {
        header("Location: /login.php");
        exit();
    }
}

function redirigirSiNoAdmin() {
    redirigirSiNoLogueado();
    if (!esAdmin()) {
        header("Location: /index.php?error=acceso_denegado");
        exit();
    }
}

function redirigirSiNoVendedor() {
    redirigirSiNoLogueado();
    if (!esVendedor()) {
        header("Location: /index.php?error=acceso_denegado");
        exit();
    }
}
?>