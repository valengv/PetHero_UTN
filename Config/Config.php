<?php

namespace Config;

define("ROOT", dirname(__DIR__) . "/");

// URL base del proyecto: se calcula sola a partir de donde esta index.php,
// asi funciona en cualquier carpeta de htdocs sin editar nada.
$scriptDir = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? ""));
define("FRONT_ROOT", rtrim($scriptDir, "/") . "/");

define("VIEWS_PATH", "views/");
define("CSS_PATH", FRONT_ROOT . VIEWS_PATH . "css/");
define("JS_PATH", FRONT_ROOT . VIEWS_PATH . "js/");
define("IMG_PATH", FRONT_ROOT . VIEWS_PATH . "img/");

// Carpeta (en disco) y URL donde se guardan las imagenes/videos subidos
define("UPLOADS_DIR", ROOT . "uploads/");
define("UPLOADS_URL", FRONT_ROOT . "uploads/");

// Datos sensibles (base de datos y mail): se leen de Config/Config.local.php,
// que NO se sube a git. Ver Config/Config.local.example.php
if (file_exists(__DIR__ . "/Config.local.php"))
{
    require_once __DIR__ . "/Config.local.php";
}

// Valores por defecto (XAMPP) si Config.local.php no los define
defined("DB_HOST") or define("DB_HOST", "localhost");
defined("DB_NAME") or define("DB_NAME", "pethero_2022");
defined("DB_USER") or define("DB_USER", "root");
defined("DB_PASS") or define("DB_PASS", "");

defined("M_HOST") or define("M_HOST", "smtp.gmail.com");
defined("M_USER") or define("M_USER", "");
defined("M_PASS") or define("M_PASS", "");
defined("M_PORT") or define("M_PORT", "465");
?>
