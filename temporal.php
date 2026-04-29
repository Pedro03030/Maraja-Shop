<?php
// Contraseñas que querés usar:
$passAdmin = 'admin123';
$passVendedor = 'vendedor123';
$passUsuario = 'usuario123';

// Generar hash
echo "Admin: " . password_hash($passAdmin, PASSWORD_DEFAULT) . PHP_EOL;
echo "Vendedor: " . password_hash($passVendedor, PASSWORD_DEFAULT) . PHP_EOL;
echo "Usuario: " . password_hash($passUsuario, PASSWORD_DEFAULT) . PHP_EOL;
?>