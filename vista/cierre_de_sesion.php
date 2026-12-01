<?php
/**
 * Módulo de Cierre de Sesión (cierre_de_sesion.php).
 * Muestra el resumen de sesión al usuario autenticado y destruye la sesión nativa
 * $_SESSION al confirmar el cierre, redirigiendo a login.php.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

// Proteger la vista: solo usuarios autenticados pueden acceder
verificar_sesion();

// Si se confirma el cierre de sesión (POST desde el modal o GET ?confirmar=1)
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['confirmar'])) {
    // Vaciar todas las variables de sesión
    $_SESSION = [];

    // Eliminar la cookie de sesión si está configurada
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // Destruir completamente la sesión en el servidor
    session_destroy();

    // Redirigir al inicio de sesión
    header("Location: login.php?cerrado=1");
    exit;
}

$usuario_id = (int)$_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Usuario';

// Consultar datos reales para el resumen del modal
$sql_tareas = "SELECT COALESCE(SUM(CASE WHEN estado = 'completada' THEN duracion_minutos ELSE 0 END), 0) AS minutos_enfoque,
                      COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) AS tareas_pendientes
               FROM tareas_enfoque WHERE usuario_id = ?";
$stmt = $conexion->prepare($sql_tareas);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$res_tareas = $stmt->get_result()->fetch_assoc();
$stmt->close();

$minutos_enfoque = (int)($res_tareas['minutos_enfoque'] ?? 0);
$horas = intdiv($minutos_enfoque, 60);
$mins = $minutos_enfoque % 60;
$tiempo_formateado = $horas > 0 ? "{$horas}h {$mins}m" : "{$mins} min";
$tareas_pendientes = (int)($res_tareas['tareas_pendientes'] ?? 0);

$sql_quiz = "SELECT COALESCE(AVG(puntaje_porcentaje), 0) AS promedio FROM resultados_cuestionarios WHERE usuario_id = ?";
$stmt_q = $conexion->prepare($sql_quiz);
$stmt_q->bind_param("i", $usuario_id);
$stmt_q->execute();
$res_q = $stmt_q->get_result()->fetch_assoc();
$stmt_q->close();
$promedio_quiz = round((float)($res_q['promedio'] ?? 0));
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <meta content="web_standard" name="shell-type" />
  <title>WORQUIZ — Cierre de Sesión</title>
  <link href="https://fonts.googleapis.com" rel="preconnect" />
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect" />
  <link
    href="https://fonts.googleapis.com/css2?family=Chivo:wght@400;600;700&amp;family=Climate+Crisis&amp;family=Vollkorn:ital,wght@0,400;0,600;1,400&amp;display=swap"
    rel="stylesheet" />
  <link
    href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
    rel="stylesheet" />
  <style>
    @layer base {

      html,
      body {
        margin: 0;
        padding: 0;
      }

      body {
        overscroll-behavior: none;
      }

      main>:first-child {
        margin-top: 0 !important;
      }

      main>:last-child {
        margin-bottom: 0 !important;
      }
    }

    ::-webkit-scrollbar {
      display: none;
    }
  </style>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: {
            "on-tertiary-fixed": "#311300",
            "surface-tint": "#a1400c",
            "surface-variant": "#e4e2df",
            secondary: "#705951",
            "outline-variant": "#dec0b6",
            "inverse-on-surface": "#f2f0ed",
            "primary-fixed": "#ffdbcd",
            "on-tertiary": "#ffffff",
            "on-secondary-container": "#755d55",
            "surface-container-low": "#f5f3f0",
            "on-error": "#ffffff",
            tertiary: "#773802",
            "on-background": "#12131b",
            surface: "#fbf9f5",
            "inverse-surface": "#30312f",
            outline: "#8a7269",
            "tertiary-fixed": "#ffdbc7",
            primary: "#822f00",
            background: "#fbf9f5",
            "error-container": "#ffdad6",
            "on-primary": "#ffffff",
            "surface-dim": "#dbdad7",
            "surface-bright": "#fbf9f6",
            "on-error-container": "#93000a",
            "primary-container": "#a54310",
            "surface-container-lowest": "#ffffff",
            "surface-container-high": "#eae8e5",
            "tertiary-fixed-dim": "#ffb688",
            "on-primary-container": "#ffd4c4",
            "on-primary-fixed": "#360f00",
            error: "#ba1a1a",
            "primary-fixed-dim": "#ffb597",
            "on-secondary": "#ffffff",
            "on-tertiary-container": "#ffd5bd",
            "on-tertiary-fixed-variant": "#733600",
            "surface-container-highest": "#e4e2df",
            "secondary-container": "#f8d9ce",
            "on-surface-variant": "#64667a",
            "secondary-fixed": "#fbdcd1",
            "on-primary-fixed-variant": "#7d2d00",
            "on-secondary-fixed": "#281811",
            "surface-container": "#f8f6f2",
            "inverse-primary": "#ffb597",
            "secondary-fixed-dim": "#dec0b5",
            "on-secondary-fixed-variant": "#57423a",
            "on-surface": "#12131b",
            "tertiary-container": "#964f19"
          },
          borderRadius: {
            DEFAULT: "0.25rem",
            lg: "0.5rem",
            xl: "0.75rem",
            full: "9999px"
          },
          fontFamily: {
            headline: ["Chivo", "sans-serif"],
            display: ["Climate Crisis", "sans-serif"],
            body: ["Vollkorn", "serif"],
            label: ["Chivo", "sans-serif"]
          }
        }
      }
    }
  </script>
</head>

<body class="bg-[#fbf9f5] font-body text-[#12131b] antialiased min-h-screen flex flex-col justify-between">
  <?php $pagina_activa = 'cierre'; include __DIR__ . '/includes/header.php'; ?>

  <main class="w-full pt-20 bg-[#fbf9f5] flex-grow">
    <div class="flex flex-col w-full relative">
      <!-- Fondo subyacente de la aplicación en Modo Claro -->
      <div
        class="w-full max-w-7xl mx-auto px-6 lg:px-12 py-10 opacity-60 filter blur-[2.5px] pointer-events-none select-none transition-all duration-300">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
          <div>
            <div
              class="flex items-center gap-2 font-label text-xs uppercase tracking-widest text-[#a54310] font-semibold mb-2">
              <span>Panel Académico</span>
              <span class="text-[#78716c]">/</span>
              <span>Telemetría de Concentración</span>
            </div>
            <h1 class="font-headline font-bold text-3xl md:text-4xl text-[#12131b] tracking-tight">Estudio en Curso</h1>
          </div>
          <div class="flex items-center gap-3">
            <span class="px-4 py-2 rounded-lg bg-[#f3ede4] font-label text-xs text-[#57534e] font-semibold">Sesión de <?= e($nombre_usuario) ?></span>
            <span class="px-4 py-2 rounded-lg bg-[#a54310]/10 text-[#a54310] font-label text-xs font-bold">Estado:
              Óptimo</span>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
          <div class="bg-[#ffffff] p-6 rounded-2xl shadow-sm border border-[#e8e3dc]">
            <div class="flex items-center justify-between mb-4">
              <span class="font-label text-xs uppercase tracking-wider text-[#78716c]">Promedio Cuestionarios</span>
              <span class="material-symbols-outlined text-[#a54310] text-[20px]">psychology</span>
            </div>
            <div class="font-headline font-bold text-3xl text-[#12131b] mb-2"><?= $promedio_quiz ?>%</div>
            <div class="w-full bg-[#f3ede4] h-2 rounded-full overflow-hidden">
              <div class="bg-[#a54310] h-full" style="width: <?= $promedio_quiz ?>%"></div>
            </div>
          </div>
          <div class="bg-[#ffffff] p-6 rounded-2xl shadow-sm border border-[#e8e3dc]">
            <div class="flex items-center justify-between mb-4">
              <span class="font-label text-xs uppercase tracking-wider text-[#78716c]">Tiempo de Enfoque</span>
              <span class="material-symbols-outlined text-[#a54310] text-[20px]">timer</span>
            </div>
            <div class="font-headline font-bold text-3xl text-[#12131b] mb-2"><?= e($tiempo_formateado) ?></div>
            <p class="font-body text-xs text-[#78716c]">Datos sincronizados con MySQL</p>
          </div>
          <div class="bg-[#ffffff] p-6 rounded-2xl shadow-sm border border-[#e8e3dc]">
            <div class="flex items-center justify-between mb-4">
              <span class="font-label text-xs uppercase tracking-wider text-[#78716c]">Pendientes</span>
              <span class="material-symbols-outlined text-[#a54310] text-[20px]">verified</span>
            </div>
            <div class="font-headline font-bold text-3xl text-[#12131b] mb-2"><?= $tareas_pendientes ?></div>
            <p class="font-body text-xs text-[#78716c]">Tareas en cola de enfoque</p>
          </div>
        </div>
      </div>

      <!-- Capa Overlay Translúcida (Backdrop) -->
      <div
        class="fixed inset-0 top-20 z-40 bg-[#f0ede8]/75 backdrop-blur-md flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
        id="logout-overlay">
        <!-- Modal Flotante Central -->
        <div
          class="relative w-full max-w-xl bg-[#ffffff] rounded-2xl border border-[#e8e3dc] shadow-[0_20px_50px_rgba(28,25,23,0.12)] overflow-hidden my-auto">
          <div class="h-2 w-full bg-[#a54310]"></div>
          <div class="p-6 sm:p-8">
            <div class="flex items-start justify-between gap-4 mb-5">
              <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#fdf3ee] border border-[#f5d5c6]">
                <span class="material-symbols-outlined text-[15px] text-[#a54310]">lock</span>
                <span class="font-label text-[11px] font-bold tracking-wider text-[#a54310] uppercase">RF-M01-03 •
                  Control de Acceso</span>
              </div>
              <a class="text-[#78716c] hover:text-[#12131b] p-1 rounded-lg hover:bg-[#f3ede4] transition-colors"
                href="dashboard_analitica.php" title="Cancelar y volver">
                <span class="material-symbols-outlined text-[20px]">close</span>
              </a>
            </div>

            <div class="mb-6">
              <h2 class="font-headline font-bold text-2xl sm:text-3xl text-[#12131b] leading-snug tracking-tight mb-3">
                ¿Cerrar Sesión Activa, <?= e($nombre_usuario) ?>?
              </h2>
              <p class="font-body text-sm sm:text-base text-[#57534e] leading-relaxed">
                Tus tareas de enfoque, ajustes Pomodoro y puntajes de cuestionarios ya están guardados en MySQL. Al confirmar, se destruirá la sesión actual de forma segura.
              </p>
            </div>

            <!-- Resumen de Sesión por Finalizar -->
            <div class="bg-[#f8f6f2] border border-[#e8e3dc] rounded-xl p-5 mb-6">
              <div class="flex items-center justify-between mb-4">
                <span class="font-label text-[11px] font-bold uppercase tracking-widest text-[#78716c]">
                  Resumen de Sesión por Finalizar
                </span>
                <span
                  class="inline-flex items-center gap-1.5 font-label text-[10px] font-semibold text-[#a54310] bg-[#ffffff] px-2.5 py-0.5 rounded border border-[#e8e3dc]">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                  MySQL Sincronizado
                </span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-[#ffffff] p-3.5 rounded-lg border border-[#e8e3dc] flex flex-col justify-between">
                  <div class="flex items-center gap-1.5 text-[#78716c] mb-1">
                    <span class="material-symbols-outlined text-[16px] text-[#a54310]">timer</span>
                    <span class="font-label text-[11px] uppercase tracking-wide">Tiempo Enfoque</span>
                  </div>
                  <div class="font-headline font-bold text-lg sm:text-xl text-[#12131b]"><?= e($tiempo_formateado) ?></div>
                </div>
                <div class="bg-[#ffffff] p-3.5 rounded-lg border border-[#e8e3dc] flex flex-col justify-between">
                  <div class="flex items-center gap-1.5 text-[#78716c] mb-1">
                    <span class="material-symbols-outlined text-[16px] text-[#a54310]">insights</span>
                    <span class="font-label text-[11px] uppercase tracking-wide">Promedio Test</span>
                  </div>
                  <div class="font-headline font-bold text-lg sm:text-xl text-[#a54310]"><?= $promedio_quiz ?>%</div>
                </div>
                <div class="bg-[#ffffff] p-3.5 rounded-lg border border-[#e8e3dc] flex flex-col justify-between">
                  <div class="flex items-center gap-1.5 text-[#78716c] mb-1">
                    <span class="material-symbols-outlined text-[16px] text-[#a54310]">playlist_add_check</span>
                    <span class="font-label text-[11px] uppercase tracking-wide">Pendientes</span>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <span class="font-headline font-bold text-sm text-[#12131b]"><?= $tareas_pendientes ?></span>
                    <span class="px-1.5 py-0.5 rounded bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-[10px] font-bold">tareas</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Botones de Acción Principales -->
            <div class="flex flex-col-reverse sm:flex-row items-center gap-3 mb-6">
              <a class="w-full sm:w-1/2 py-3 px-4 rounded-xl font-label text-xs sm:text-sm font-semibold tracking-wider text-[#12131b] bg-[#f8f6f2] hover:bg-[#f0ebe3] border border-[#e8e3dc] transition-all text-center"
                href="dashboard_analitica.php">
                CONTINUAR ESTUDIANDO
              </a>
              <form action="cierre_de_sesion.php" class="w-full sm:w-1/2" method="POST">
                <button class="w-full py-3 px-4 rounded-xl font-label text-xs sm:text-sm font-semibold tracking-wider text-white bg-[#a54310] hover:bg-[#87340b] shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2 text-center group"
                  id="btn-confirm-logout" name="confirmar_cierre" type="submit" value="1">
                  <span>CERRAR SESIÓN SEGURA</span>
                  <span
                    class="material-symbols-outlined text-[18px] group-hover:translate-x-0.5 transition-transform">logout</span>
                </button>
              </form>
            </div>

            <!-- Pie Criptográfico -->
            <div class="pt-4 border-t border-[#ece7e0] flex items-center justify-center gap-2 text-center">
              <span class="material-symbols-outlined text-[15px] text-[#78716c]">verified_user</span>
              <span class="font-label text-[11px] text-[#78716c] tracking-wide">
                Sesión PHP Nativa • Cierre limpio con <span class="font-mono text-[#57534e]">session_destroy()</span>
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script>
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        window.location.href = 'dashboard_analitica.php';
      }
    });
  </script>
</body>

</html>
