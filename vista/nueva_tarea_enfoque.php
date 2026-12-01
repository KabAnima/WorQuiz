<?php
/**
 * Módulo Nueva Tarea de Enfoque (nueva_tarea_enfoque.php).
 * Permite crear una nueva tarea de enfoque personalizada y guardarla en MySQL
 * en estado 'pendiente' (en cola) o 'en_progreso' (iniciar bloque inmediato).
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

// Proteger vista interna
verificar_sesion();

$usuario_id     = (int)$_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Estudiante';
$error_form     = "";

// Cargar tiempo Pomodoro configurado por el usuario en ajustes_estudio
$tiempo_pomodoro_usuario = 25;
$stmt_aj = $conexion->prepare("SELECT tiempo_pomodoro FROM ajustes_estudio WHERE usuario_id = ? LIMIT 1");
$stmt_aj->bind_param("i", $usuario_id);
$stmt_aj->execute();
if ($fila_aj = $stmt_aj->get_result()->fetch_assoc()) {
    $tiempo_pomodoro_usuario = (int)$fila_aj['tiempo_pomodoro'];
}
$stmt_aj->close();

// Procesar creación de tarea por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo            = trim($_POST['titulo'] ?? '');
    $asignatura        = trim($_POST['asignatura'] ?? 'Física Teórica');
    $demanda_raw       = $_POST['cognitive_demand'] ?? 'high';
    $duracion_minutos  = (int)($_POST['duracion_minutos'] ?? 50);
    $bloques_pomodoro  = (int)($_POST['bloques_pomodoro'] ?? 2);
    $descripcion       = trim($_POST['criterios'] ?? '');
    $estado_solicitado = ($_POST['estado'] ?? 'pendiente') === 'en_progreso' ? 'en_progreso' : 'pendiente';
    $cuestionario_cod  = trim($_POST['cuestionario_codigo'] ?? 'QUIZ-AUTO');

    // Mapear valores del radio button a ENUM de la base de datos ('Baja', 'Media', 'Alta')
    $mapa_demanda = [
        'low'    => 'Baja',
        'medium' => 'Media',
        'high'   => 'Alta'
    ];
    $demanda_cognitiva = $mapa_demanda[$demanda_raw] ?? 'Alta';

    if ($duracion_minutos < 5 || $duracion_minutos > 300) {
        $duracion_minutos = 25;
    }
    if ($bloques_pomodoro < 1 || $bloques_pomodoro > 10) {
        $bloques_pomodoro = 1;
    }
    if ($asignatura === '') {
        $asignatura = 'General';
    }

    if ($titulo === '') {
        $error_form = "El título de la tarea de enfoque es obligatorio.";
    } else {
        // Si el usuario eligió "Iniciar Bloque Inmediato", pasar cualquier tarea activa previa a 'pendiente'
        if ($estado_solicitado === 'en_progreso') {
            $stmt_reset = $conexion->prepare("UPDATE tareas_enfoque SET estado = 'pendiente' WHERE usuario_id = ? AND estado = 'en_progreso'");
            $stmt_reset->bind_param("i", $usuario_id);
            $stmt_reset->execute();
            $stmt_reset->close();
        }

        // Insertar la nueva tarea personal ("Para ahora") en la tabla tareas_enfoque
        $sql_insert = "INSERT INTO tareas_enfoque
                       (usuario_id, titulo, asignatura, descripcion, demanda_cognitiva, duracion_minutos, bloques_pomodoro, cuestionario_codigo, estado, tipo_origen)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'personal')";
        $stmt_ins = $conexion->prepare($sql_insert);
        $stmt_ins->bind_param(
            "issssiiss",
            $usuario_id,
            $titulo,
            $asignatura,
            $descripcion,
            $demanda_cognitiva,
            $duracion_minutos,
            $bloques_pomodoro,
            $cuestionario_cod,
            $estado_solicitado
        );

        if ($stmt_ins->execute()) {
            $stmt_ins->close();
            header("Location: tareas_de_enfoque.php?msg=creada");
            exit;
        } else {
            $error_form = "Error al guardar la tarea en la base de datos.";
            $stmt_ins->close();
        }
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>WORQUIZ — Nueva Tarea de Enfoque</title>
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
            "primary": "#a54310",
            "primary-container": "#a54310",
            "on-primary": "#ffffff",
            "on-primary-container": "#ffffff",
            "tertiary": "#b45309",
            "secondary": "#57534e",
            "surface": "#fbf9f5",
            "on-surface": "#1c1917",
            "on-surface-variant": "#57534e",
            "outline-variant": "#e8e3dc"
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

<body class="bg-[#fbf9f5] font-body text-[#1c1917] antialiased min-h-screen flex flex-col justify-between">
  <?php $pagina_activa = 'tareas'; include __DIR__ . '/includes/header.php'; ?>

  <main class="w-full pt-20 bg-[#fbf9f5] flex-grow">
    <div class="flex flex-col w-full relative min-h-[calc(100vh-5rem)]">
      <!-- Fondo simulado Kanban suavemente desenfocado -->
      <div aria-hidden="true"
        class="w-full max-w-7xl mx-auto px-6 lg:px-12 py-8 pointer-events-none select-none filter blur-sm opacity-35">
        <div class="flex items-center justify-between mb-8">
          <div>
            <span class="font-label text-xs uppercase tracking-widest text-[#a54310] font-bold">Entorno de Enfoque Activo</span>
            <h2 class="font-headline font-bold text-2xl text-[#1c1917] tracking-wide mt-1">Sesiones &amp; Ritmo Intelectual</h2>
          </div>
        </div>
      </div>

      <!-- Modal Principal -->
      <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 lg:p-10 bg-[#12131b]/40 backdrop-blur-md overflow-y-auto"
        id="modal-container">
        <div aria-labelledby="modal-title" aria-modal="true"
          class="relative w-full max-w-3xl bg-[#ffffff] border border-[#e8e3dc] rounded-2xl shadow-2xl overflow-hidden flex flex-col my-auto"
          role="dialog">
          <div class="h-1.5 w-full bg-[#a54310]"></div>
          <div class="p-6 sm:p-8 bg-[#fdfbf7] border-b border-[#eee8df] flex flex-col gap-3 relative">
            <div class="flex items-start justify-between gap-4">
              <div class="flex flex-col gap-1.5">
                <div class="inline-flex items-center gap-2">
                  <span
                    class="px-2.5 py-0.5 rounded-full bg-amber-50 text-[#a54310] border border-amber-200/60 font-label text-[11px] font-bold tracking-wider uppercase">RF-M05-02
                    • Gestión de Enfoque</span>
                  <span class="flex items-center gap-1 text-[11px] font-label text-[#78716c]">
                    <span class="material-symbols-outlined text-[13px] text-[#a54310]">psychology</span>Pomodoro base: <?= $tiempo_pomodoro_usuario ?> min
                  </span>
                </div>
                <h1 class="font-headline font-bold text-2xl sm:text-3xl text-[#1c1917] tracking-tight mt-1 leading-tight"
                  id="modal-title">Nueva Tarea de Enfoque</h1>
              </div>
              <a aria-label="Cerrar modal"
                class="w-10 h-10 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-700 transition-all flex items-center justify-center shadow-sm cursor-pointer shrink-0"
                href="tareas_de_enfoque.php" id="btn-close-modal">
                <span class="material-symbols-outlined text-[20px]">close</span>
              </a>
            </div>
            <p class="font-body text-sm sm:text-base text-[#57534e] leading-relaxed max-w-2xl">Configura los parámetros
              cognitivos, duración de inmersión y criterios de éxito para guardar tu tarea en MySQL.</p>
          </div>

          <form action="nueva_tarea_enfoque.php" class="p-6 sm:p-8 flex flex-col gap-8 bg-[#ffffff]" id="focus-task-form" method="POST">
            <input id="input-asignatura" name="asignatura" type="hidden" value="Física Teórica" />
            <input id="input-duracion" name="duracion_minutos" type="hidden" value="<?= $tiempo_pomodoro_usuario * 2 ?>" />
            <input id="input-bloques" name="bloques_pomodoro" type="hidden" value="2" />
            <input id="input-estado" name="estado" type="hidden" value="pendiente" />
            <input name="cuestionario_codigo" type="hidden" value="QUIZ-AUTO" />

            <?php if ($error_form !== ""): ?>
              <div class="p-3.5 rounded-lg bg-[#ffdad6] border border-[#ba1a1a]/30 text-[#93000a] font-label text-xs font-semibold flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">error</span>
                <span><?= e($error_form) ?></span>
              </div>
            <?php endif; ?>

            <!-- Título y Disciplina -->
            <div class="flex flex-col gap-3">
              <div class="flex items-center justify-between">
                <label
                  class="font-label text-xs uppercase tracking-wider text-[#1c1917] font-bold flex items-center gap-1.5"
                  for="task-title-input">
                  <span class="material-symbols-outlined text-sm text-[#a54310]">edit_note</span>Tema de Estudio /
                  Título de Sesión
                </label>
                <span class="font-label text-[11px] text-[#a54310] font-semibold">Requerido</span>
              </div>
              <input
                class="w-full bg-[#faf8f5] text-[#1c1917] border border-[#d6d3d1] placeholder:text-[#a8a29e] font-body text-base px-4 py-3.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#a54310] focus:border-[#a54310] transition-all"
                id="task-title-input" name="titulo"
                placeholder="Ej. Síntesis de Termodinámica Estadística y Entropía Cuántica" required type="text" />

              <div class="flex flex-col gap-2 mt-2">
                <span class="font-label text-[11px] uppercase tracking-wider text-[#78716c] font-semibold">Asignatura o
                  Campo Epistémico</span>
                <div class="flex flex-wrap gap-2" id="subject-selector">
                  <button
                    class="subject-chip px-3.5 py-1.5 rounded-lg text-xs font-label tracking-wide bg-[#a54310] text-white font-semibold shadow-sm transition-all"
                    data-subject="Física Teórica" type="button">Física Teórica</button>
                  <button
                    class="subject-chip px-3.5 py-1.5 rounded-lg text-xs font-label tracking-wide bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-200/80 transition-all"
                    data-subject="Neurobiología" type="button">Neurobiología</button>
                  <button
                    class="subject-chip px-3.5 py-1.5 rounded-lg text-xs font-label tracking-wide bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-200/80 transition-all"
                    data-subject="Cálculo II" type="button">Cálculo II</button>
                  <button
                    class="subject-chip px-3.5 py-1.5 rounded-lg text-xs font-label tracking-wide bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-200/80 transition-all"
                    data-subject="Biofísica" type="button">Biofísica</button>
                  <button
                    class="subject-chip px-3.5 py-1.5 rounded-lg text-xs font-label tracking-wide bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-200/80 transition-all"
                    data-subject="Computación" type="button">Computación</button>
                  <button
                    class="px-2.5 py-1.5 rounded-lg text-xs font-label text-[#a54310] bg-orange-50/60 hover:bg-orange-100/60 border border-orange-200/50 transition-all flex items-center gap-1 font-semibold"
                    id="btn-add-subject" type="button">
                    <span class="material-symbols-outlined text-[14px]">add</span>Otra disciplina
                  </button>
                </div>
                <div class="hidden mt-1 flex items-center gap-2" id="custom-subject-box">
                  <input
                    class="flex-1 bg-[#faf8f5] text-[#1c1917] border border-[#d6d3d1] font-label text-xs px-3 py-2 rounded-lg focus:outline-none focus:border-[#a54310]"
                    id="custom-subject-input" placeholder="Escribe el nombre de la nueva materia..." type="text" />
                  <button
                    class="px-3 py-2 rounded-lg bg-[#a54310] text-white font-label text-xs font-semibold hover:bg-[#8f390d]"
                    id="btn-confirm-subject" type="button">Agregar</button>
                </div>
              </div>
            </div>

            <!-- Demanda Cognitiva -->
            <div class="flex flex-col gap-3">
              <div class="flex items-center justify-between">
                <span
                  class="font-label text-xs uppercase tracking-wider text-[#1c1917] font-bold flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-sm text-[#a54310]">neurology</span>Demanda Cognitiva
                  (Esfuerzo Mental Estimado)
                </span>
                <span class="font-label text-[11px] text-[#a54310] font-bold" id="demand-indicator-label">Nivel 3:
                  Máxima Inmersión</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3" id="cognitive-demand-group">
                <label
                  class="cursor-pointer cognitive-card rounded-xl p-4 bg-white border border-stone-200 hover:border-stone-300 transition-all flex flex-col gap-2 relative shadow-sm">
                  <input class="sr-only" name="cognitive_demand" type="radio" value="low" />
                  <div class="flex items-center justify-between">
                    <span class="font-label text-xs font-bold uppercase tracking-wider text-[#78716c]">Baja
                      Demanda</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-stone-400"></span>
                  </div>
                  <p class="font-body text-xs text-[#57534e] leading-relaxed">Repetición pasiva, lectura guiada,
                    revisión de notas breves y transcripción.</p>
                </label>

                <label
                  class="cursor-pointer cognitive-card rounded-xl p-4 bg-white border border-stone-200 hover:border-stone-300 transition-all flex flex-col gap-2 relative shadow-sm">
                  <input class="sr-only" name="cognitive_demand" type="radio" value="medium" />
                  <div class="flex items-center justify-between">
                    <span class="font-label text-xs font-bold uppercase tracking-wider text-[#b45309]">Media
                      Demanda</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#b45309]"></span>
                  </div>
                  <p class="font-body text-xs text-[#57534e] leading-relaxed">Resolución de problemas estándar, análisis
                    comparativo y fichas activas.</p>
                </label>

                <label
                  class="cursor-pointer cognitive-card active-card rounded-xl p-4 bg-orange-50/40 border-2 border-[#a54310] shadow-md transition-all flex flex-col gap-2 relative">
                  <input checked class="sr-only" name="cognitive_demand" type="radio" value="high" />
                  <div class="flex items-center justify-between">
                    <span class="font-label text-xs font-bold uppercase tracking-wider text-[#a54310]">Alta
                      Demanda</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#a54310] animate-pulse"></span>
                  </div>
                  <p class="font-body text-xs text-[#1c1917] leading-relaxed font-medium">Demostraciones matemáticas,
                    modelado conceptual abstracto y síntesis profunda.</p>
                </label>
              </div>
            </div>

            <!-- Bloques Pomodoro -->
            <div class="flex flex-col gap-4 bg-stone-50 border border-stone-200 p-5 rounded-xl">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                  <span
                    class="font-label text-xs uppercase tracking-wider text-[#1c1917] font-bold flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm text-[#a54310]">timelapse</span>Estructura Temporal
                    de Bloques
                  </span>
                  <p class="font-body text-xs text-[#57534e]">Intervalos basados en tu Pomodoro configurado (<?= $tiempo_pomodoro_usuario ?> min/bloque)</p>
                </div>
                <div
                  class="self-start sm:self-auto px-3.5 py-1.5 rounded-lg bg-white border border-stone-200 text-[#a54310] font-label text-xs font-bold flex items-center gap-2 shadow-sm">
                  <span class="material-symbols-outlined text-sm">schedule</span>
                  <span id="total-time-badge">2 Bloques • <?= $tiempo_pomodoro_usuario * 2 ?> Minutos</span>
                </div>
              </div>

              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5" id="pomodoro-presets">
                <button
                  class="pomo-btn p-3 rounded-lg bg-white border border-stone-200 hover:bg-stone-50 text-left transition-all flex flex-col gap-1 shadow-sm"
                  data-blocks="1" data-minutes="<?= $tiempo_pomodoro_usuario ?>" type="button">
                  <span class="pomo-title font-label text-xs font-semibold text-[#1c1917]">1 Bloque</span>
                  <span class="pomo-sub font-body text-xs text-[#78716c]"><?= $tiempo_pomodoro_usuario ?>m foco + 5m</span>
                </button>
                <button
                  class="pomo-btn active-pomo p-3 rounded-lg bg-[#a54310] text-white text-left transition-all flex flex-col gap-1 shadow-md"
                  data-blocks="2" data-minutes="<?= $tiempo_pomodoro_usuario * 2 ?>" type="button">
                  <span class="pomo-title font-label text-xs font-bold text-white flex items-center justify-between">2
                    Bloques<span class="material-symbols-outlined text-xs">check</span></span>
                  <span class="pomo-sub font-body text-xs text-white/90"><?= $tiempo_pomodoro_usuario * 2 ?>m foco + 10m</span>
                </button>
                <button
                  class="pomo-btn p-3 rounded-lg bg-white border border-stone-200 hover:bg-stone-50 text-left transition-all flex flex-col gap-1 shadow-sm"
                  data-blocks="3" data-minutes="<?= $tiempo_pomodoro_usuario * 3 ?>" type="button">
                  <span class="pomo-title font-label text-xs font-semibold text-[#1c1917]">3 Bloques</span>
                  <span class="pomo-sub font-body text-xs text-[#78716c]"><?= $tiempo_pomodoro_usuario * 3 ?>m foco + 15m</span>
                </button>
                <button
                  class="pomo-btn p-3 rounded-lg bg-white border border-stone-200 hover:bg-stone-50 text-left transition-all flex flex-col gap-1 shadow-sm"
                  data-blocks="4" data-minutes="<?= $tiempo_pomodoro_usuario * 4 ?>" type="button">
                  <span class="pomo-title font-label text-xs font-semibold text-[#1c1917]">4 Bloques</span>
                  <span class="pomo-sub font-body text-xs text-[#78716c]"><?= $tiempo_pomodoro_usuario * 4 ?>m inmersión</span>
                </button>
              </div>
            </div>

            <!-- Criterios de Éxito -->
            <div class="flex flex-col gap-2">
              <label
                class="font-label text-xs uppercase tracking-wider text-[#1c1917] font-bold flex items-center gap-1.5"
                for="task-criteria">
                <span class="material-symbols-outlined text-sm text-[#78716c]">checklist</span>Criterios de Éxito
                &amp; Conceptos Clave a Dominar
              </label>
              <textarea
                class="w-full bg-[#faf8f5] text-[#1c1917] border border-[#d6d3d1] placeholder:text-[#a8a29e] font-body text-sm px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#a54310] focus:border-[#a54310] transition-all resize-none shadow-sm"
                id="task-criteria" name="criterios"
                placeholder="1. Derivar la ecuación principal. 2. Identificar casos límite. 3. Completar cuestionario de refuerzo."
                rows="3"></textarea>
            </div>

            <!-- Acciones Inferiores -->
            <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-stone-200">
              <a class="w-full sm:w-auto px-5 py-3 rounded-lg font-label text-xs font-semibold tracking-wider text-stone-600 hover:text-stone-900 hover:bg-stone-100 transition-all flex items-center justify-center gap-1.5 cursor-pointer"
                href="tareas_de_enfoque.php" id="btn-cancel">
                <span class="material-symbols-outlined text-base">close</span>Descartar Configuración
              </a>
              <div class="w-full sm:w-auto flex flex-col sm:flex-row items-center gap-3">
                <button
                  class="w-full sm:w-auto px-5 py-3 rounded-lg bg-white border border-stone-300 hover:bg-stone-50 text-stone-700 font-label text-xs font-semibold tracking-wider transition-all flex items-center justify-center gap-2 shadow-sm cursor-pointer"
                  id="btn-save-draft" type="button">
                  <span class="material-symbols-outlined text-base">bookmark_add</span>Guardar en Cola
                </button>
                <button
                  class="w-full sm:w-auto px-7 py-3 rounded-lg bg-[#a54310] hover:bg-[#8f390d] text-white font-label text-xs font-bold tracking-wider transition-all flex items-center justify-center gap-2 shadow-md hover:shadow-lg cursor-pointer"
                  id="btn-start-focus" type="button">
                  <span class="material-symbols-outlined text-base"
                    style="font-variation-settings: 'FILL' 1;">play_arrow</span>Iniciar Bloque Inmediato
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <script>
      (function initFocusModal() {
        const subjectContainer = document.getElementById('subject-selector');
        const addSubjectBtn = document.getElementById('btn-add-subject');
        const customSubjectBox = document.getElementById('custom-subject-box');
        const customSubjectInput = document.getElementById('custom-subject-input');
        const confirmSubjectBtn = document.getElementById('btn-confirm-subject');

        const hiddenSubject = document.getElementById('input-asignatura');
        const hiddenDuration = document.getElementById('input-duracion');
        const hiddenBlocks = document.getElementById('input-bloques');
        const hiddenStatus = document.getElementById('input-estado');
        const form = document.getElementById('focus-task-form');

        function activateSubjectChip(targetBtn) {
          document.querySelectorAll('.subject-chip').forEach(b => {
            b.className = 'subject-chip px-3.5 py-1.5 rounded-lg text-xs font-label tracking-wide bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-200/80 transition-all';
          });
          targetBtn.className = 'subject-chip px-3.5 py-1.5 rounded-lg text-xs font-label tracking-wide bg-[#a54310] text-white font-semibold shadow-sm transition-all';
          hiddenSubject.value = targetBtn.getAttribute('data-subject') || 'General';
        }

        subjectContainer.addEventListener('click', (e) => {
          const chip = e.target.closest('.subject-chip');
          if (chip) activateSubjectChip(chip);
        });

        addSubjectBtn.addEventListener('click', () => {
          customSubjectBox.classList.toggle('hidden');
          if (!customSubjectBox.classList.contains('hidden')) {
            customSubjectInput.focus();
          }
        });

        confirmSubjectBtn.addEventListener('click', () => {
          const val = customSubjectInput.value.trim();
          if (!val) return;
          const newChip = document.createElement('button');
          newChip.type = 'button';
          newChip.setAttribute('data-subject', val);
          newChip.textContent = val;
          subjectContainer.insertBefore(newChip, addSubjectBtn);
          activateSubjectChip(newChip);
          customSubjectInput.value = '';
          customSubjectBox.classList.add('hidden');
        });

        // Selección de Demanda Cognitiva
        const cognitiveCards = document.querySelectorAll('.cognitive-card');
        const demandLabel = document.getElementById('demand-indicator-label');
        cognitiveCards.forEach(card => {
          card.addEventListener('click', () => {
            cognitiveCards.forEach(c => {
              c.className = 'cursor-pointer cognitive-card rounded-xl p-4 bg-white border border-stone-200 hover:border-stone-300 transition-all flex flex-col gap-2 relative shadow-sm';
            });
            card.className = 'cursor-pointer cognitive-card active-card rounded-xl p-4 bg-orange-50/40 border-2 border-[#a54310] shadow-md transition-all flex flex-col gap-2 relative';
            const input = card.querySelector('input[type="radio"]');
            if (input) {
              input.checked = true;
              if (input.value === 'low') {
                demandLabel.textContent = 'Nivel 1: Carga Basal';
                demandLabel.className = 'font-label text-[11px] text-[#78716c] font-bold';
              } else if (input.value === 'medium') {
                demandLabel.textContent = 'Nivel 2: Carga Analítica Equilibrada';
                demandLabel.className = 'font-label text-[11px] text-[#b45309] font-bold';
              } else {
                demandLabel.textContent = 'Nivel 3: Máxima Inmersión';
                demandLabel.className = 'font-label text-[11px] text-[#a54310] font-bold';
              }
            }
          });
        });

        // Selector de Bloques Pomodoro
        const pomoButtons = document.querySelectorAll('.pomo-btn');
        const durationBadge = document.getElementById('total-time-badge');
        pomoButtons.forEach(btn => {
          btn.addEventListener('click', () => {
            pomoButtons.forEach(b => {
              b.className = 'pomo-btn p-3 rounded-lg bg-white border border-stone-200 hover:bg-stone-50 text-left transition-all flex flex-col gap-1 shadow-sm';
              const t = b.querySelector('.pomo-title');
              const s = b.querySelector('.pomo-sub');
              if (t) {
                t.className = 'pomo-title font-label text-xs font-semibold text-[#1c1917]';
                const check = t.querySelector('.material-symbols-outlined');
                if (check) check.remove();
              }
              if (s) s.className = 'pomo-sub font-body text-xs text-[#78716c]';
            });

            btn.className = 'pomo-btn active-pomo p-3 rounded-lg bg-[#a54310] text-white text-left transition-all flex flex-col gap-1 shadow-md';
            const titleEl = btn.querySelector('.pomo-title');
            const subEl = btn.querySelector('.pomo-sub');
            if (titleEl) {
              titleEl.className = 'pomo-title font-label text-xs font-bold text-white flex items-center justify-between';
              titleEl.insertAdjacentHTML('beforeend', '<span class="material-symbols-outlined text-xs">check</span>');
            }
            if (subEl) subEl.className = 'pomo-sub font-body text-xs text-white/90';

            const blocks = btn.getAttribute('data-blocks');
            const minutes = btn.getAttribute('data-minutes');
            hiddenBlocks.value = blocks;
            hiddenDuration.value = minutes;

            if (durationBadge) {
              durationBadge.textContent = `${blocks} ${blocks === '1' ? 'Bloque' : 'Bloques'} • ${minutes} Minutos`;
            }
          });
        });

        function submitWithMode(mode) {
          const titleInput = document.getElementById('task-title-input');
          if (!titleInput.value.trim()) {
            titleInput.focus();
            titleInput.reportValidity();
            return;
          }
          hiddenStatus.value = (mode === 'start') ? 'en_progreso' : 'pendiente';
          form.submit();
        }

        document.getElementById('btn-start-focus').addEventListener('click', () => submitWithMode('start'));
        document.getElementById('btn-save-draft').addEventListener('click', () => submitWithMode('queue'));
      })();
    </script>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>

</html>
