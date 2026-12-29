<!-- filepath: c:\xampp\htdocs\gestion-envios/legado\logout.php -->
<?php
session_start();
session_destroy(); // Destruye todas las variables de sesión
header("Location: login.php"); // Redirige al formulario de login
exit();
?>