<?php
/**
 * Funciones auxiliares de autenticación y seguridad de sesión.
 * Protege las vistas internas verificando que exista una sesión activa en $_SESSION.
 */

// Iniciar la sesión nativa de PHP si aún no ha sido iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Normaliza el rol del usuario a uno de los 3 valores canónicos:
 * 'estudiante', 'docente' o 'investigador'.
 */
function normalizar_rol_usuario(?string $rol): string
{
    $r = mb_strtolower(trim((string)$rol), 'UTF-8');
    if (str_contains($r, 'docente') || str_contains($r, 'instructor') || str_contains($r, 'tutor')) {
        return 'docente';
    }
    if (str_contains($r, 'investigador') || str_contains($r, 'posgrado')) {
        return 'investigador';
    }
    return 'estudiante';
}

/**
 * Devuelve el rol normalizado del usuario autenticado en $_SESSION['rol'].
 */
function obtener_rol_usuario(): string
{
    return normalizar_rol_usuario($_SESSION['rol'] ?? 'estudiante');
}

/**
 * Devuelve la etiqueta legible completa para mostrar en insignias y popovers.
 */
function etiqueta_rol_usuario(?string $rol = null): string
{
    $canon = normalizar_rol_usuario($rol ?? ($_SESSION['rol'] ?? 'estudiante'));
    switch ($canon) {
        case 'docente':
            return 'Docente / Instructor';
        case 'investigador':
            return 'Investigador / Posgrado';
        default:
            return 'Estudiante / Aprendiz';
    }
}

/**
 * Devuelve la ruta de inicio correspondiente al rol del usuario.
 */
function ruta_inicio_por_rol(?string $rol = null): string
{
    $canon = normalizar_rol_usuario($rol ?? ($_SESSION['rol'] ?? 'estudiante'));
    switch ($canon) {
        case 'docente':
            return 'dashboard_docente.php';
        case 'investigador':
            return 'dashboard_investigador.php';
        default:
            return 'dashboard_analitica.php';
    }
}

/**
 * Verifica si el usuario ha iniciado sesión.
 * Si no existe $_SESSION['usuario_id'], redirige automáticamente a login.php.
 */
function verificar_sesion(): void
{
    if (empty($_SESSION['usuario_id'])) {
        header("Location: login.php?error=sesion");
        exit;
    }
}

/**
 * Protege una vista para que solo sea accesible por ciertos roles.
 * Si el usuario tiene otro rol, redirige a su portal correspondiente.
 */
function requerir_rol(array $roles_permitidos): void
{
    verificar_sesion();
    $rol_actual = obtener_rol_usuario();
    if (!in_array($rol_actual, $roles_permitidos, true)) {
        header("Location: " . ruta_inicio_por_rol($rol_actual));
        exit;
    }
}

/**
 * Escapa cadenas de texto para imprimir de forma segura en HTML (prevención XSS).
 */
function e(?string $texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}
?>
