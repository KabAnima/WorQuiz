<?php
/**
 * Módulo Ajustes de Estudio y Políticas Anti-Distracción
 * (configuracion_y_politicas_anti_distraccion.php).
 * Carga y guarda en MySQL (tabla ajustes_estudio) las preferencias del usuario:
 * - tiempo_pomodoro (en minutos)
 * - sensibilidad_anti_abandono ('baja', 'media', 'alta')
 * - nivel_alerta ('suave', 'moderado', 'estricto')
 * - nivel_detalle, modulacion_dinamica y frecuencia_quiz
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

// Proteger vista interna
verificar_sesion();

$usuario_id     = (int)$_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Estudiante';
$guardado_ok    = isset($_GET['guardado']) && $_GET['guardado'] === '1';

// Valores predeterminados
$ajustes = [
    'tiempo_pomodoro'            => 25,
    'sensibilidad_anti_abandono' => 'media',
    'nivel_alerta'               => 'moderado',
    'nivel_detalle'              => 3,
    'modulacion_dinamica'        => 1,
    'frecuencia_quiz'            => 'return',
    'fecha_actualizacion'        => null
];

// Procesar formulario POST para guardar o actualizar en MySQL
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tiempo_pomodoro            = (int)($_POST['tiempo_pomodoro'] ?? 25);
    $sensibilidad_anti_abandono = $_POST['sensibilidad_anti_abandono'] ?? 'media';
    $nivel_alerta               = $_POST['nivel_alerta'] ?? 'moderado';
    $nivel_detalle              = (int)($_POST['nivel_detalle'] ?? 3);
    $modulacion_dinamica        = isset($_POST['modulacion_dinamica']) ? 1 : 0;
    $frecuencia_quiz            = $_POST['frecuencia_quiz'] ?? 'return';

    // Validar rangos y valores permitidos
    if ($tiempo_pomodoro < 15 || $tiempo_pomodoro > 90) {
        $tiempo_pomodoro = 25;
    }
    if (!in_array($sensibilidad_anti_abandono, ['baja', 'media', 'alta'], true)) {
        $sensibilidad_anti_abandono = 'media';
    }
    if (!in_array($nivel_alerta, ['suave', 'moderado', 'estricto'], true)) {
        $nivel_alerta = 'moderado';
    }
    if ($nivel_detalle < 1 || $nivel_detalle > 5) {
        $nivel_detalle = 3;
    }
    if (!in_array($frecuencia_quiz, ['return', '30m', 'custom'], true)) {
        $frecuencia_quiz = 'return';
    }

    // Insertar o actualizar preferencias del usuario usando clave única usuario_id
    $sql_upsert = "INSERT INTO ajustes_estudio
                   (usuario_id, tiempo_pomodoro, sensibilidad_anti_abandono, nivel_alerta, nivel_detalle, modulacion_dinamica, frecuencia_quiz)
                   VALUES (?, ?, ?, ?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE
                       tiempo_pomodoro            = VALUES(tiempo_pomodoro),
                       sensibilidad_anti_abandono = VALUES(sensibilidad_anti_abandono),
                       nivel_alerta               = VALUES(nivel_alerta),
                       nivel_detalle              = VALUES(nivel_detalle),
                       modulacion_dinamica        = VALUES(modulacion_dinamica),
                       frecuencia_quiz            = VALUES(frecuencia_quiz)";

    $stmt_up = $conexion->prepare($sql_upsert);
    $stmt_up->bind_param(
        "iissiis",
        $usuario_id,
        $tiempo_pomodoro,
        $sensibilidad_anti_abandono,
        $nivel_alerta,
        $nivel_detalle,
        $modulacion_dinamica,
        $frecuencia_quiz
    );
    $stmt_up->execute();
    $stmt_up->close();

    header("Location: configuracion_y_politicas_anti_distraccion.php?guardado=1");
    exit;
}

// Cargar preferencias actuales del usuario desde MySQL
$stmt_get = $conexion->prepare("SELECT * FROM ajustes_estudio WHERE usuario_id = ? LIMIT 1");
$stmt_get->bind_param("i", $usuario_id);
$stmt_get->execute();
if ($fila = $stmt_get->get_result()->fetch_assoc()) {
    $ajustes = $fila;
}
$stmt_get->close();
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>WORQUIZ — Ajustes de Estudio</title>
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

      main> :first-child {
        margin-top: 0 !important;
      }

      main> :last-child {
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
            "surface-tint": "#a54310",
            "surface-variant": "#f4efe9",
            secondary: "#555770",
            "outline-variant": "#e8e3dc",
            "inverse-on-surface": "#fbf9f5",
            "primary-fixed": "#ffdbcd",
            "on-tertiary": "#ffffff",
            "on-secondary-container": "#20212e",
            "surface-container-low": "#ffffff",
            "on-error": "#ffffff",
            tertiary: "#c85a17",
            "on-background": "#12131b",
            surface: "#fbf9f5",
            "inverse-surface": "#12131b",
            outline: "#a58b81",
            "tertiary-fixed": "#ffdbc7",
            primary: "#a54310",
            background: "#fbf9f5",
            "error-container": "#ffdad6",
            "on-primary": "#ffffff",
            "surface-dim": "#f2eee7",
            "surface-bright": "#ffffff",
            "on-error-container": "#93000a",
            "primary-container": "#a54310",
            "surface-container-lowest": "#ffffff",
            "surface-container-high": "#f0ebe3",
            "tertiary-fixed-dim": "#ffb688",
            "on-primary-container": "#ffffff",
            "on-primary-fixed": "#360f00",
            error: "#ba1a1a",
            "primary-fixed-dim": "#ffb597",
            "on-secondary": "#ffffff",
            "on-tertiary-container": "#360f00",
            "on-tertiary-fixed-variant": "#733500",
            "surface-container-highest": "#e8e2d8",
            "secondary-container": "#e8e5ef",
            "on-surface-variant": "#555770",
            "secondary-fixed": "#e4e2e2",
            "on-primary-fixed-variant": "#7d2d00",
            "on-secondary-fixed": "#1b1b1c",
            "surface-container": "#f8f6f2",
            "inverse-primary": "#ffb597",
            "secondary-fixed-dim": "#c8c6c6",
            "on-secondary-fixed-variant": "#474747",
            "on-surface": "#12131b",
            "tertiary-container": "#fbe3d2"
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
  <?php $pagina_activa = 'ajustes'; include __DIR__ . '/includes/header.php'; ?>

  <main class="w-full pt-20 bg-[#fbf9f5] flex-grow">
    <form action="configuracion_y_politicas_anti_distraccion.php"
      class="relative w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-12 py-8 overflow-hidden" id="form-study-settings"
      method="POST">
      <div class="absolute -top-32 right-12 w-96 h-96 rounded-full bg-[#a54310]/5 blur-3xl pointer-events-none"></div>
      <div class="absolute top-1/2 -left-24 w-80 h-80 rounded-full bg-[#ffb688]/15 blur-3xl pointer-events-none"></div>

      <!-- Encabezado Editorial -->
      <div class="flex flex-col gap-3 mb-10">
        <div class="flex items-center gap-3">
          <span
            class="px-2.5 py-1 rounded bg-[#f3ece4] text-[#a54310] border border-[#e6dcce] font-label text-xs uppercase tracking-widest font-bold">RF-M05-02</span>
          <span class="w-1.5 h-1.5 rounded-full bg-[#cfc5b8]"></span>
          <span class="font-label text-xs tracking-wider text-[#64667a] uppercase font-semibold">Motor Cognitivo &amp; Políticas Anti-Distracción</span>
        </div>
        <h1 class="font-headline text-2xl sm:text-3xl lg:text-4xl font-bold text-[#12131b] leading-tight tracking-tight">
          Ajustes de Estudio &amp; Políticas Anti-Distracción
        </h1>
        <p class="font-body text-base sm:text-lg text-[#4b4d5e] max-w-3xl leading-relaxed">
          Calibra tu tiempo Pomodoro, la sensibilidad de detección anti-abandono, el nivel de alerta y la profundidad del aprendizaje. Todas tus preferencias se guardan en MySQL.
        </p>
      </div>

      <?php if ($guardado_ok): ?>
        <div class="mb-6 p-4 rounded-xl bg-[#faede6] border border-[#a54310]/30 text-[#7d2d00] font-label text-xs font-semibold flex items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px]">task_alt</span>
            <span>Preferencias guardadas correctamente en MySQL para <?= e($nombre_usuario) ?>.</span>
          </div>
          <button onclick="this.parentElement.remove()" type="button">
            <span class="material-symbols-outlined text-[16px]">close</span>
          </button>
        </div>
      <?php endif; ?>

      <!-- Layout Principal Bento -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Columna Izquierda (7 Cols) -->
        <div class="lg:col-span-7 flex flex-col gap-6">
          <!-- Políticas de Enfoque Pomodoro y Anti-Distracción (Campos solicitados en MySQL) -->
          <div
            class="bg-white rounded-xl p-6 sm:p-8 flex flex-col gap-6 border border-[#e8e3dc] shadow-[0_2px_12px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between pb-2 border-b border-[#f0ebe3]">
              <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[#a54310] text-xl">shield_lock</span>
                <span class="font-label text-xs uppercase tracking-wider text-[#64667a] font-bold">Políticas Pomodoro y Anti-Distracción</span>
              </div>
              <span class="px-2.5 py-0.5 rounded bg-[#faede6] text-[#a54310] font-label text-[10px] font-bold uppercase">Sincronizado</span>
            </div>

            <!-- 1. Tiempo Pomodoro -->
            <div class="flex flex-col gap-3 p-4 rounded-lg bg-[#faf8f5] border border-[#e8e3dc]">
              <div class="flex items-center justify-between">
                <div class="flex flex-col gap-0.5">
                  <label class="font-label text-sm font-bold text-[#12131b]" for="select-pomodoro">Tiempo Base Pomodoro (minutos)</label>
                  <span class="font-body text-xs text-[#555770]">Duración estándar de cada bloque de enfoque continuo.</span>
                </div>
                <span class="px-2.5 py-1 rounded bg-white border border-[#e8e3dc] font-label text-xs font-bold text-[#a54310]" id="pomo-badge">
                  <?= (int)$ajustes['tiempo_pomodoro'] ?> min
                </span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 mt-1">
                <?php foreach ([25, 35, 45, 50, 60] as $mins): ?>
                  <label class="flex items-center justify-center gap-2 p-2.5 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                    <input class="accent-[#a54310]" name="tiempo_pomodoro" type="radio" value="<?= $mins ?>"
                      <?= (int)$ajustes['tiempo_pomodoro'] === $mins ? 'checked' : '' ?>
                      onchange="document.getElementById('pomo-badge').textContent = this.value + ' min';" />
                    <span class="text-[#12131b] font-semibold"><?= $mins ?>m</span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- 2. Sensibilidad Anti-Abandono -->
            <div class="flex flex-col gap-3 p-4 rounded-lg bg-[#faf8f5] border border-[#e8e3dc]">
              <div class="flex flex-col gap-0.5">
                <span class="font-label text-sm font-bold text-[#12131b]">Sensibilidad Anti-Abandono</span>
                <span class="font-body text-xs text-[#555770]">Umbral de detección al cambiar de pestaña o perder el foco durante una sesión activa.</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-1">
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                  <input class="accent-[#a54310]" name="sensibilidad_anti_abandono" type="radio" value="baja"
                    <?= $ajustes['sensibilidad_anti_abandono'] === 'baja' ? 'checked' : '' ?> />
                  <span class="text-[#12131b] font-medium">Baja (Tolerante)</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                  <input class="accent-[#a54310]" name="sensibilidad_anti_abandono" type="radio" value="media"
                    <?= $ajustes['sensibilidad_anti_abandono'] === 'media' ? 'checked' : '' ?> />
                  <span class="text-[#12131b] font-medium">Media (Equilibrada)</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                  <input class="accent-[#a54310]" name="sensibilidad_anti_abandono" type="radio" value="alta"
                    <?= $ajustes['sensibilidad_anti_abandono'] === 'alta' ? 'checked' : '' ?> />
                  <span class="text-[#12131b] font-medium">Alta (Estricta)</span>
                </label>
              </div>
            </div>

            <!-- 3. Nivel de Alerta -->
            <div class="flex flex-col gap-3 p-4 rounded-lg bg-[#faf8f5] border border-[#e8e3dc]">
              <div class="flex flex-col gap-0.5">
                <span class="font-label text-sm font-bold text-[#12131b]">Nivel de Alerta Anti-Distracción</span>
                <span class="font-body text-xs text-[#555770]">Intensidad de la notificación cuando se detecta una interrupción del bloque.</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-1">
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                  <input class="accent-[#a54310]" name="nivel_alerta" type="radio" value="suave"
                    <?= $ajustes['nivel_alerta'] === 'suave' ? 'checked' : '' ?> />
                  <span class="text-[#12131b] font-medium">Suave (Visual)</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                  <input class="accent-[#a54310]" name="nivel_alerta" type="radio" value="moderado"
                    <?= $ajustes['nivel_alerta'] === 'moderado' ? 'checked' : '' ?> />
                  <span class="text-[#12131b] font-medium">Moderado (Sonoro)</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                  <input class="accent-[#a54310]" name="nivel_alerta" type="radio" value="estricto"
                    <?= $ajustes['nivel_alerta'] === 'estricto' ? 'checked' : '' ?> />
                  <span class="text-[#12131b] font-medium">Estricto (Bloqueo)</span>
                </label>
              </div>
            </div>
          </div>

          <!-- Slider de Granularidad Cognitiva -->
          <div
            class="bg-white rounded-xl p-6 sm:p-8 flex flex-col gap-8 border border-[#e8e3dc] shadow-[0_2px_12px_rgba(0,0,0,0.03)]">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-[#a54310] text-2xl">tune</span>
                <label class="font-label text-sm uppercase tracking-wider text-[#12131b] font-bold"
                  for="depth-slider">Escala de Granularidad Cognitiva</label>
              </div>
              <span
                class="px-3 py-1 rounded-full bg-[#faede6] border border-[#f3d3c2] text-[#a54310] font-label text-xs font-semibold tracking-wide"
                id="badge-level-name">
                Nivel <?= (int)$ajustes['nivel_detalle'] ?>
              </span>
            </div>

            <div class="relative pt-4 pb-2">
              <input
                class="w-full h-2.5 rounded-lg appearance-none cursor-pointer bg-[#e8e2d8] accent-[#a54310] focus:outline-none transition-all"
                id="depth-slider" max="5" min="1" name="nivel_detalle" step="1" type="range" value="<?= (int)$ajustes['nivel_detalle'] ?>" />
              <div class="flex justify-between items-center mt-4">
                <button class="group flex flex-col items-center text-center w-14 focus:outline-none" onclick="setLevel(1)" type="button">
                  <span class="w-3 h-3 rounded-full bg-[#d6cfc5] level-dot" data-step="1"></span>
                  <span class="font-label text-[11px] mt-2 text-[#64667a] font-medium">I. Esencial</span>
                </button>
                <button class="group flex flex-col items-center text-center w-14 focus:outline-none" onclick="setLevel(2)" type="button">
                  <span class="w-3 h-3 rounded-full bg-[#d6cfc5] level-dot" data-step="2"></span>
                  <span class="font-label text-[11px] mt-2 text-[#64667a] font-medium">II. Conceptual</span>
                </button>
                <button class="group flex flex-col items-center text-center w-14 focus:outline-none" onclick="setLevel(3)" type="button">
                  <span class="w-3 h-3 rounded-full bg-[#a54310] level-dot" data-step="3"></span>
                  <span class="font-label text-[11px] mt-2 text-[#a54310] font-bold">III. Aplicado</span>
                </button>
                <button class="group flex flex-col items-center text-center w-14 focus:outline-none" onclick="setLevel(4)" type="button">
                  <span class="w-3 h-3 rounded-full bg-[#d6cfc5] level-dot" data-step="4"></span>
                  <span class="font-label text-[11px] mt-2 text-[#64667a] font-medium">IV. Analítico</span>
                </button>
                <button class="group flex flex-col items-center text-center w-14 focus:outline-none" onclick="setLevel(5)" type="button">
                  <span class="w-3 h-3 rounded-full bg-[#d6cfc5] level-dot" data-step="5"></span>
                  <span class="font-label text-[11px] mt-2 text-[#64667a] font-medium">V. Experto</span>
                </button>
              </div>
            </div>

            <div class="bg-[#faf8f5] border border-[#e8e3dc] p-5 rounded-lg flex flex-col gap-2 transition-all duration-300" id="level-description-box">
              <div class="flex items-center gap-2">
                <span class="font-label text-xs uppercase tracking-wider text-[#a54310] font-bold" id="level-title-text"></span>
              </div>
              <p class="font-body text-sm text-[#12131b] leading-relaxed" id="level-desc-text"></p>
            </div>
          </div>

          <!-- Parámetros de Adaptación Automática -->
          <div
            class="bg-white rounded-xl p-6 sm:p-8 flex flex-col gap-6 border border-[#e8e3dc] shadow-[0_2px_12px_rgba(0,0,0,0.03)]">
            <div class="flex items-center gap-2 pb-1 border-b border-[#f0ebe3]">
              <span class="material-symbols-outlined text-[#a54310] text-xl">psychology</span>
              <span class="font-label text-xs uppercase tracking-wider text-[#64667a] font-bold">Parámetros de Adaptación Automática</span>
            </div>

            <div class="flex items-start justify-between gap-4 p-4 rounded-lg bg-[#faf8f5] border border-[#e8e3dc] transition-all">
              <div class="flex flex-col gap-1">
                <span class="font-label text-sm font-bold text-[#12131b] flex items-center gap-2">
                  Modulación Cognitiva Dinámica (IA)
                  <span class="px-2 py-0.5 rounded bg-[#faede6] border border-[#f3d3c2] text-[#a54310] text-[10px] font-bold">Auto-Nivel</span>
                </span>
                <p class="font-body text-xs text-[#555770] leading-relaxed">
                  Ajusta la dificultad automáticamente según tu tasa de aciertos en los cuestionarios.
                </p>
              </div>
              <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-1">
                <input <?= (int)$ajustes['modulacion_dinamica'] === 1 ? 'checked' : '' ?> class="sr-only peer" id="toggle-dynamic-ai" name="modulacion_dinamica" type="checkbox" value="1" />
                <div class="w-11 h-6 bg-[#d6cfc5] peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#a54310]"></div>
              </label>
            </div>

            <div class="flex flex-col gap-3 p-4 rounded-lg bg-[#faf8f5] border border-[#e8e3dc]">
              <div class="flex flex-col gap-0.5">
                <span class="font-label text-sm font-bold text-[#12131b]">Frecuencia de Cuestionarios de Refuerzo</span>
                <span class="font-body text-xs text-[#555770]">Intervalo para desplegar evaluaciones diagnósticas.</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-2">
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                  <input <?= $ajustes['frecuencia_quiz'] === 'return' ? 'checked' : '' ?> class="accent-[#a54310]" name="frecuencia_quiz" type="radio" value="return" />
                  <span class="text-[#12131b] font-medium">Al retomar sesión</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                  <input <?= $ajustes['frecuencia_quiz'] === '30m' ? 'checked' : '' ?> class="accent-[#a54310]" name="frecuencia_quiz" type="radio" value="30m" />
                  <span class="text-[#12131b] font-medium">Cada 30 minutos</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-white border border-[#e8e3dc] hover:border-[#a54310] cursor-pointer transition-all text-xs font-label shadow-sm">
                  <input <?= $ajustes['frecuencia_quiz'] === 'custom' ? 'checked' : '' ?> class="accent-[#a54310]" name="frecuencia_quiz" type="radio" value="custom" />
                  <span class="text-[#12131b] font-medium">Personalizado (IA)</span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <!-- Columna Derecha: Resumen y Vista Previa en Vivo (5 Cols) -->
        <div class="lg:col-span-5 flex flex-col gap-6">
          <div
            class="bg-white rounded-xl p-6 sm:p-7 flex flex-col gap-5 border border-[#e8e3dc] shadow-[0_2px_12px_rgba(0,0,0,0.03)] relative overflow-hidden">
            <div class="flex items-center justify-between pb-3 border-b border-[#f0ebe3]">
              <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#a54310] animate-pulse"></span>
                <span class="font-label text-xs uppercase tracking-wider text-[#12131b] font-bold">Perfil Guardado en MySQL</span>
              </div>
              <span class="font-label text-[11px] text-[#a54310] bg-[#faede6] border border-[#f3d3c2] px-2.5 py-0.5 rounded font-semibold">
                <?= e($nombre_usuario) ?>
              </span>
            </div>

            <div class="grid grid-cols-1 gap-3">
              <div class="p-3.5 rounded-lg bg-[#faf8f5] border border-[#e8e3dc] flex items-center justify-between">
                <span class="font-label text-xs text-[#555770]">Tiempo Pomodoro</span>
                <span class="font-label text-xs font-bold text-[#a54310]"><?= (int)$ajustes['tiempo_pomodoro'] ?> minutos</span>
              </div>
              <div class="p-3.5 rounded-lg bg-[#faf8f5] border border-[#e8e3dc] flex items-center justify-between">
                <span class="font-label text-xs text-[#555770]">Sensibilidad Anti-Abandono</span>
                <span class="font-label text-xs font-bold text-[#12131b] uppercase"><?= e($ajustes['sensibilidad_anti_abandono']) ?></span>
              </div>
              <div class="p-3.5 rounded-lg bg-[#faf8f5] border border-[#e8e3dc] flex items-center justify-between">
                <span class="font-label text-xs text-[#555770]">Nivel de Alerta</span>
                <span class="font-label text-xs font-bold text-[#12131b] uppercase"><?= e($ajustes['nivel_alerta']) ?></span>
              </div>
            </div>

            <div class="bg-[#faf8f5] border border-[#e8e3dc] rounded-lg p-5 flex flex-col gap-3 transition-all duration-300">
              <span class="font-label text-[11px] text-[#64667a] font-bold uppercase tracking-wider" id="preview-badge"></span>
              <h2 class="font-body font-semibold text-lg text-[#a54310]" id="preview-title"></h2>
              <div class="font-body text-sm text-[#12131b] leading-relaxed" id="preview-content"></div>
            </div>
          </div>

          <div
            class="bg-white rounded-xl p-5 flex items-center gap-4 border border-[#e8e3dc] shadow-[0_2px_12px_rgba(0,0,0,0.03)]">
            <div
              class="w-14 h-14 shrink-0 rounded-xl bg-[#faede6] border border-[#f3d3c2] flex items-center justify-center text-[#a54310]">
              <span class="material-symbols-outlined text-[28px]">auto_stories</span>
            </div>
            <div class="flex flex-col gap-1">
              <span class="font-label text-[11px] uppercase tracking-wider text-[#a54310] font-bold">Criterio Pedagógico</span>
              <p class="font-body text-xs text-[#555770] leading-relaxed">
                Tu tiempo Pomodoro configurado se aplica automáticamente al crear nuevas tareas de enfoque y al iniciar el temporizador Kanban.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Barra de Acciones -->
      <div
        class="mt-10 p-5 rounded-xl bg-white border border-[#e8e3dc] flex flex-col sm:flex-row items-center justify-between gap-4 shadow-[0_2px_12px_rgba(0,0,0,0.03)]">
        <div class="flex items-center gap-3">
          <span class="material-symbols-outlined text-[#a58b81] text-xl">history</span>
          <span class="font-label text-xs text-[#555770]">
            Última actualización en MySQL:
            <strong class="text-[#12131b]">
              <?= !empty($ajustes['fecha_actualizacion']) ? e(date('d/m/Y H:i', strtotime($ajustes['fecha_actualizacion']))) : 'Configuración inicial' ?>
            </strong>
          </span>
        </div>
        <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
          <button
            class="px-6 py-2.5 rounded-lg bg-[#a54310] hover:bg-[#8d370c] text-white font-label text-xs font-bold tracking-wide shadow-sm hover:shadow transition-all flex items-center gap-2 focus:outline-none"
            id="btn-save-prefs" type="submit">
            <span class="material-symbols-outlined text-sm">check_circle</span>
            Guardar Preferencias
          </button>
        </div>
      </div>
    </form>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script>
    const levelData = {
      1: {
        title: "NIVEL 1: ESENCIAL / RESUMEN EJECUTIVO",
        badge: "Nivel 1 · Esencial / Ejecutivo",
        description: "Conceptos clave, definiciones axiomáticas concisas y viñetas sin digresiones teóricas.",
        previewBadge: "Nivel 1 · Vista Previa Sintética",
        previewTitle: "Concepto Clave: Entropía",
        previewContent: "<p>La entropía (S) mide la energía térmica no disponible para generar trabajo útil en un sistema cerrado.</p>"
      },
      2: {
        title: "NIVEL 2: CONCEPTUAL ESTRUCTURADO",
        badge: "Nivel 2 · Conceptual Estructurado",
        description: "Mapas de conceptos, relaciones causales primarias y esquemas lógicos claros.",
        previewBadge: "Nivel 2 · Vista Previa Conceptual",
        previewTitle: "Estructura y Comportamiento del Sistema",
        previewContent: "<p>La entropía actúa como una flecha temporal irreversible conforme la energía se dispersa hacia el equilibrio térmico.</p>"
      },
      3: {
        title: "NIVEL 3: APLICADO & PRÁCTICO",
        badge: "Nivel 3 · Aplicado & Práctico",
        description: "Equilibra la teoría con ejemplos tangibles, casos de estudio y resolución paso a paso.",
        previewBadge: "Nivel 3 · Vista Previa Operativa",
        previewTitle: "Transferencia Energética y Disipación Práctica",
        previewContent: "<p>En un motor térmico ideal, la variación entrópica en expansión isotérmica se expresa como ΔS = nR ln(V₂/V₁).</p>"
      },
      4: {
        title: "NIVEL 4: PROFUNDO & ANALÍTICO",
        badge: "Nivel 4 · Profundo & Analítico",
        description: "Análisis exhaustivo de causa-efecto, deducciones cuantitativas y demostraciones matemáticas.",
        previewBadge: "Nivel 4 · Desglose Analítico",
        previewTitle: "Microestados y Formulación de Boltzmann",
        previewContent: "<p>Desde la mecánica estadística, la entropía se formaliza mediante S = k_B · ln(Ω) y la desigualdad de Clausius.</p>"
      },
      5: {
        title: "NIVEL 5: EXPERTO / EXHAUSTIVO",
        badge: "Nivel 5 · Experto / Exhaustivo",
        description: "Literatura técnica de frontera, deducciones formales y evaluaciones de alta abstracción.",
        previewBadge: "Nivel 5 · Exégesis Académica Exhaustiva",
        previewTitle: "Termodinámica del No-Equilibrio",
        previewContent: "<p>Formalismo de Onsager y relación de fluctuación de Crooks para sistemas disipativos fuera del equilibrio.</p>"
      }
    };

    const slider = document.getElementById('depth-slider');
    function setLevel(lvl) {
      slider.value = lvl;
      updateUI(lvl);
    }

    function updateUI(lvl) {
      const data = levelData[lvl];
      if (!data) return;
      document.getElementById('badge-level-name').textContent = data.badge;
      document.getElementById('level-title-text').textContent = data.title;
      document.getElementById('level-desc-text').textContent = data.description;
      document.getElementById('preview-badge').textContent = data.previewBadge;
      document.getElementById('preview-title').textContent = data.previewTitle;
      document.getElementById('preview-content').innerHTML = data.previewContent;

      document.querySelectorAll('.level-dot').forEach(dot => {
        const step = parseInt(dot.getAttribute('data-step'), 10);
        if (step === lvl) {
          dot.className = "w-3 h-3 rounded-full bg-[#a54310] level-dot shadow-sm";
          dot.parentElement.querySelector('span:last-child').className = "font-label text-[11px] mt-2 text-[#a54310] font-bold transition-colors";
        } else {
          dot.className = "w-3 h-3 rounded-full bg-[#d6cfc5] group-hover:bg-[#a54310] transition-colors level-dot";
          dot.parentElement.querySelector('span:last-child').className = "font-label text-[11px] mt-2 text-[#64667a] group-hover:text-[#a54310] transition-colors font-medium";
        }
      });
    }

    if (slider) {
      slider.addEventListener('input', (e) => updateUI(parseInt(e.target.value, 10)));
      updateUI(parseInt(slider.value, 10));
    }
  </script>
</body>

</html>
