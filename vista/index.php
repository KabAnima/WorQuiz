<?php
/**
 * Punto de entrada principal de WORQUIZ.
 * Redirige al Dashboard si hay sesión activa, o al Login en caso contrario.
 */
require_once __DIR__ . '/config/auth.php';

if (!empty($_SESSION['usuario_id'])) {
    header("Location: " . ruta_inicio_por_rol());
} else {
    header("Location: login.php");
}
exit;
?>
