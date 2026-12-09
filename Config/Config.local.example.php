<?php
// Copiar este archivo como Config/Config.local.php y completar los datos.
// Config.local.php esta en .gitignore: nunca se sube al repositorio.

// Base de datos (XAMPP por defecto)
define("DB_HOST", "localhost");
define("DB_NAME", "pethero_2022");
define("DB_USER", "root");
define("DB_PASS", "");

// Mail (Gmail): usar una "contrasena de aplicacion", no la clave de la cuenta
define("M_HOST", "smtp.gmail.com");
define("M_USER", "tu_cuenta@gmail.com");
define("M_PASS", "tu_contrasena_de_aplicacion");
define("M_PORT", "465");
?>
