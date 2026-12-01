<?php
/**
 * Archivo de conexión a la base de datos MySQL usando MySQLi (programación estructurada).
 * Configurado para XAMPP local: host localhost, usuario root, sin contraseña, base worquiz_db.
 */

$servidor = "localhost";
$usuario = "root";
$contrasena = "";
$base_datos = "worquiz_db";

// Activamos el reporte de errores de MySQLi para capturar excepciones de forma controlada
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Crear la conexión mediante MySQLi orientado a objetos
    $conexion = new mysqli($servidor, $usuario, $contrasena, $base_datos);

    // Establecer el conjunto de caracteres a utf8mb4 para soportar tildes, ñ y caracteres especiales
    $conexion->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    // Detener la ejecución mostrando un mensaje claro si falla la conexión
    die("Error de conexión con la base de datos WORQUIZ: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
?>
