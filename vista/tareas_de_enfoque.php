<?php
/**
 * Módulo Tareas de Enfoque (tareas_de_enfoque.php).
 * Implementa el CRUD completo sobre la tabla tareas_enfoque:
 * - Crear tarea rápida desde el cajón desplegable (accion = 'crear')
 * - Listar tareas del usuario autenticado separadas por estado (pendiente, en_progreso, completada)
 * - Iniciar o marcar como completada una tarea (accion = 'iniciar' / 'completar')
 * - Eliminar una tarea (accion = 'eliminar')
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

// Proteger vista interna
verificar_sesion();

$usuario_id     = (int)$_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Estudiante';

// Cargar tiempo Pomodoro preferido del usuario desde ajustes_estudio
$tiempo_pomodoro_pref = 25;
$stmt_pref = $conexion->prepare("SELECT tiempo_pomodoro FROM ajustes_estudio WHERE usuario_id = ? LIMIT 1");
$stmt_pref->bind_param("i", $usuario_id);
$stmt_pref->execute();
if ($fila_pref = $stmt_pref->get_result()->fetch_assoc()) {
    $tiempo_pomodoro_pref = (int)$fila_pref['tiempo_pomodoro'];
}
$stmt_pref->close();

// Procesar acciones CRUD enviadas por formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $titulo            = trim($_POST['titulo'] ?? '');
        $duracion_minutos  = (int)($_POST['duracion_minutos'] ?? $tiempo_pomodoro_pref);
        $demanda_cognitiva = $_POST['demanda_cognitiva'] ?? 'Media';
        $asignatura        = trim($_POST['asignatura'] ?? 'General');
        $cuestionario_cod  = trim($_POST['cuestionario_codigo'] ?? 'QUIZ-AUTO');

        if (!in_array($demanda_cognitiva, ['Baja', 'Media', 'Alta'], true)) {
            $demanda_cognitiva = 'Media';
        }
        if ($duracion_minutos < 5 || $duracion_minutos > 300) {
            $duracion_minutos = 25;
        }
        $bloques = max(1, (int)round($duracion_minutos / max(1, $tiempo_pomodoro_pref)));

        if ($titulo !== '') {
            $sql_crear = "INSERT INTO tareas_enfoque
                          (usuario_id, titulo, asignatura, demanda_cognitiva, duracion_minutos, bloques_pomodoro, cuestionario_codigo, estado, tipo_origen)
                          VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', 'personal')";
            $stmt_crear = $conexion->prepare($sql_crear);
            $stmt_crear->bind_param("isssiis", $usuario_id, $titulo, $asignatura, $demanda_cognitiva, $duracion_minutos, $bloques, $cuestionario_cod);
            $stmt_crear->execute();
            $stmt_crear->close();

            header("Location: tareas_de_enfoque.php?msg=creada");
            exit;
        }
    } elseif ($accion === 'iniciar') {
        $tarea_id = (int)($_POST['tarea_id'] ?? 0);
        if ($tarea_id > 0) {
            // Devolver cualquier tarea actualmente en progreso a pendiente
            $stmt_reset = $conexion->prepare("UPDATE tareas_enfoque SET estado = 'pendiente' WHERE usuario_id = ? AND estado = 'en_progreso'");
            $stmt_reset->bind_param("i", $usuario_id);
            $stmt_reset->execute();
            $stmt_reset->close();

            // Activar la tarea seleccionada
            $stmt_ini = $conexion->prepare("UPDATE tareas_enfoque SET estado = 'en_progreso' WHERE id = ? AND usuario_id = ?");
            $stmt_ini->bind_param("ii", $tarea_id, $usuario_id);
            $stmt_ini->execute();
            $stmt_ini->close();

            header("Location: tareas_de_enfoque.php?msg=iniciada");
            exit;
        }
    } elseif ($accion === 'completar') {
        $tarea_id = (int)($_POST['tarea_id'] ?? 0);
        if ($tarea_id > 0) {
            $stmt_comp = $conexion->prepare("UPDATE tareas_enfoque SET estado = 'completada', fecha_completada = NOW() WHERE id = ? AND usuario_id = ?");
            $stmt_comp->bind_param("ii", $tarea_id, $usuario_id);
            $stmt_comp->execute();
            $stmt_comp->close();

            header("Location: tareas_de_enfoque.php?msg=completada");
            exit;
        }
    } elseif ($accion === 'eliminar') {
        $tarea_id = (int)($_POST['tarea_id'] ?? 0);
        if ($tarea_id > 0) {
            // Solo el estudiante puede eliminar tareas personales; las asignadas por docente no se pueden borrar
            $stmt_del = $conexion->prepare("DELETE FROM tareas_enfoque WHERE id = ? AND usuario_id = ? AND tipo_origen = 'personal'");
            $stmt_del->bind_param("ii", $tarea_id, $usuario_id);
            $stmt_del->execute();
            $eliminadas = $stmt_del->affected_rows;
            $stmt_del->close();

            header("Location: tareas_de_enfoque.php?msg=" . ($eliminadas > 0 ? "eliminada" : "no_permitido"));
            exit;
        }
    }
}

// Consultar todas las tareas del usuario autenticado (diferenciando origen personal vs. docente)
$sql_listar = "SELECT id, titulo, asignatura, descripcion, demanda_cognitiva, duracion_minutos, bloques_pomodoro, cuestionario_codigo, estado, tipo_origen, asignado_por, fecha_limite, fecha_creacion, fecha_completada
               FROM tareas_enfoque
               WHERE usuario_id = ?
               ORDER BY FIELD(estado, 'en_progreso', 'pendiente', 'completada'), fecha_limite IS NULL ASC, fecha_limite ASC, fecha_creacion DESC";
$stmt_listar = $conexion->prepare($sql_listar);
$stmt_listar->bind_param("i", $usuario_id);
$stmt_listar->execute();
$todas_las_tareas = $stmt_listar->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_listar->close();

// Clasificar tareas en asignadas por docente vs personales y columnas del tablero Kanban
$asignadas_docente = [];
$pendientes  = [];
$en_progreso = [];
$completadas = [];
$materias_conteo = [];
$minutos_estimados_total = 0;
$minutos_completados_total = 0;
$docente_pendientes_count = 0;

foreach ($todas_las_tareas as $t) {
    $minutos_estimados_total += (int)$t['duracion_minutos'];
    $asig = $t['asignatura'] ?: 'General';
    $materias_conteo[$asig] = ($materias_conteo[$asig] ?? 0) + 1;
    $origen = $t['tipo_origen'] ?? 'personal';

    if ($origen === 'docente') {
        $asignadas_docente[] = $t;
        if ($t['estado'] !== 'completada') {
            $docente_pendientes_count++;
        }
    }

    if ($t['estado'] === 'en_progreso') {
        $en_progreso[] = $t;
    } elseif ($t['estado'] === 'completada') {
        $completadas[] = $t;
        $minutos_completados_total += (int)$t['duracion_minutos'];
    } elseif ($origen !== 'docente') {
        // La columna 1 del tablero agrupa las tareas personales ("Para ahora") pendientes
        $pendientes[] = $t;
    }
}

$tarea_activa       = $en_progreso[0] ?? null;
$total_tareas       = count($todas_las_tareas);
$total_completadas  = count($completadas);
$porcentaje_avance  = $total_tareas > 0 ? round(($total_completadas / $total_tareas) * 100) : 0;

// Mensaje de retroalimentación tras una operación CRUD
$mensajes_alerta = [
    'creada'       => 'Nueva tarea personal ("Para ahora") guardada correctamente en MySQL.',
    'iniciada'     => 'Bloque activado en el temporizador Pomodoro.',
    'completada'   => '¡Entrega / tarea marcada como completada! Tu tiempo de enfoque fue registrado.',
    'eliminada'    => 'Tarea personal eliminada correctamente de tu planificador.',
    'no_permitido' => 'Las tareas asignadas por un docente solo permiten iniciar sesión o marcar entrega.'
];
$msg_actual = $mensajes_alerta[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>WORQUIZ — Tareas de Enfoque</title>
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

    select.no-native-arrow {
      -webkit-appearance: none;
      -moz-appearance: none;
      appearance: none;
      background-image: none;
    }
  </style>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: {
            surface: "#fbf9f5",
            "surface-card": "#ffffff",
            "surface-container": "#f3efe9",
            "surface-container-low": "#f8f5f0",
            "surface-container-lowest": "#ffffff",
            "surface-container-high": "#ebe5dc",
            "surface-container-highest": "#e2dbd0",
            background: "#fbf9f5",
            "on-surface": "#191a24",
            "on-surface-variant": "#606275",
            outline: "#8a857e",
            "outline-variant": "#e2ddd5",
            "border-subtle": "#ece7df",
            primary: "#a54310",
            "primary-container": "#ffdbcd",
            "on-primary": "#ffffff",
            "on-primary-container": "#3d1300",
            tertiary: "#964f19",
            "tertiary-container": "#ffdbc7",
            "on-tertiary-container": "#361600",
            secondary: "#5c5b5f",
            "secondary-container": "#e8e5e0",
            error: "#ba1a1a",
            "error-container": "#ffdad6"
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

<body class="bg-[#fbf9f5] font-body text-[#191a24] antialiased min-h-screen flex flex-col justify-between">
  <?php $pagina_activa = 'tareas'; include __DIR__ . '/includes/header.php'; ?>

  <main class="w-full pt-20 bg-[#fbf9f5] flex-grow">
    <div class="flex flex-col w-full">
      <!-- Barra de Estado Contextual -->
      <div
        class="w-full bg-[#ffffff] border-b border-[#e8e3dc] px-6 lg:px-12 py-3 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <span class="w-2 h-2 rounded-full bg-[#a54310] animate-ping"></span>
          <span class="font-label text-xs uppercase tracking-widest text-[#a54310] font-bold">Módulo Activo RF-M05-02</span>
          <span class="text-xs text-[#606275] font-body hidden md:inline">· Protocolo de Inmersión y Recuperación Espaciada</span>
        </div>
        <div class="flex items-center gap-6 font-label text-xs text-[#606275]">
          <span class="flex items-center gap-1.5"><span
              class="material-symbols-outlined text-[15px] text-[#a54310]">alarm_on</span> Pomodoro Base: <strong
              class="text-[#191a24]"><?= $tiempo_pomodoro_pref ?> min</strong></span>
          <span class="flex items-center gap-1.5"><span
              class="material-symbols-outlined text-[15px] text-[#964f19]">check_circle</span> Cumplimiento: <strong
              class="text-[#191a24]"><?= $total_completadas ?>/<?= $total_tareas ?></strong></span>
        </div>
      </div>

      <?php if ($msg_actual !== ''): ?>
        <div class="w-full max-w-7xl mx-auto px-6 lg:px-12 pt-5">
          <div class="p-3.5 rounded-xl bg-[#faede6] border border-[#a54310]/30 text-[#7d2d00] font-label text-xs font-semibold flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[18px]">task_alt</span>
              <span><?= e($msg_actual) ?></span>
            </div>
            <button class="text-[#7d2d00] hover:opacity-75" onclick="this.parentElement.parentElement.remove()" type="button">
              <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
          </div>
        </div>
      <?php endif; ?>

      <!-- Encabezado de Página -->
      <div
        class="w-full max-w-7xl mx-auto px-6 lg:px-12 pt-8 pb-6 flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div class="space-y-2">
          <div class="flex items-center gap-2 text-[#a54310] font-label text-xs font-bold uppercase tracking-wider">
            <span class="material-symbols-outlined text-[18px]">psychology_alt</span>
            <span>Gestión de Carga Mental</span>
          </div>
          <h1
            class="font-headline font-bold text-2xl lg:text-3xl text-[#191a24] tracking-tight uppercase leading-tight">
            Planificador de Tareas <span class="text-[#a54310]">&amp;</span> Bloques de Enfoque
          </h1>
          <p class="font-body text-sm text-[#606275] max-w-xl">
            Estructura tus sesiones por demanda cognitiva, inicia tu temporizador Pomodoro y marca tus bloques completados.
          </p>
        </div>

        <!-- Acciones Principales -->
        <div class="flex flex-wrap items-center gap-3 self-start md:self-auto">
          <button
            class="px-5 py-3 rounded-lg bg-[#a54310] text-[#ffffff] hover:bg-[#8d3609] font-label text-xs font-bold tracking-wider uppercase flex items-center gap-2 shadow-md shadow-[#a54310]/20 hover:scale-[1.02] active:scale-[0.98] transition-all"
            id="toggleQuickFormBtn" onclick="toggleTaskDrawer()" type="button">
            <span class="material-symbols-outlined text-[18px]">add_circle</span>
            <span>Nueva Tarea Rápida</span>
          </button>
          <a class="px-4 py-3 rounded-lg bg-[#ffffff] border border-[#e2ddd5] text-[#606275] hover:text-[#a54310] hover:bg-[#f3efe9] font-label text-xs font-semibold flex items-center gap-1.5 transition-colors shadow-sm"
            href="nueva_tarea_enfoque.php" title="Configuración avanzada">
            <span class="material-symbols-outlined text-[18px]">tune</span>
            <span>Nueva Tarea Avanzada</span>
          </a>
        </div>
      </div>

      <!-- Barra de Filtros -->
      <section class="w-full max-w-7xl mx-auto px-6 lg:px-12 mb-6" id="advancedFilterToolbar">
        <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-xl p-4 shadow-sm space-y-3.5">
          <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-5 relative flex items-center">
              <span
                class="material-symbols-outlined absolute left-3 text-[18px] text-[#8a857e] pointer-events-none">search</span>
              <input
                class="w-full bg-[#fbf9f5] text-[#191a24] placeholder:text-[#8a857e] text-xs pl-9 pr-3.5 py-2.5 rounded-lg border border-[#e2ddd5] focus:outline-none focus:border-[#a54310] font-body transition-colors"
                id="taskSearchInput" oninput="filterKanbanCards()"
                placeholder="Filtrar por título, asignatura o descripción..." type="text" />
            </div>
            <div class="md:col-span-4 relative flex items-center">
              <select
                class="no-native-arrow w-full bg-[#fbf9f5] text-[#191a24] text-xs pl-3.5 pr-10 py-2.5 rounded-lg border border-[#e2ddd5] focus:outline-none focus:border-[#a54310] font-label cursor-pointer truncate"
                id="filterSubject" onchange="filterKanbanCards()">
                <option value="all">Disciplina: Todas las asignaturas</option>
                <?php foreach (array_keys($materias_conteo) as $mat): ?>
                  <option value="<?= e($mat) ?>"><?= e($mat) ?></option>
                <?php endforeach; ?>
              </select>
              <span
                class="material-symbols-outlined absolute right-3 text-[18px] text-[#8a857e] pointer-events-none">filter_list</span>
            </div>
            <div class="md:col-span-3 relative flex items-center">
              <select
                class="no-native-arrow w-full bg-[#fbf9f5] text-[#191a24] text-xs pl-3.5 pr-10 py-2.5 rounded-lg border border-[#e2ddd5] focus:outline-none focus:border-[#a54310] font-label cursor-pointer truncate"
                id="filterCognitive" onchange="filterKanbanCards()">
                <option value="all">Demanda: Todos los niveles</option>
                <option value="Alta">Alta Demanda</option>
                <option value="Media">Media Demanda</option>
                <option value="Baja">Baja Demanda</option>
              </select>
              <span
                class="material-symbols-outlined absolute right-3 text-[18px] text-[#8a857e] pointer-events-none">psychology</span>
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 pt-2.5 border-t border-[#f3efe9]">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-label text-[11px] text-[#606275] font-bold uppercase tracking-wider mr-1">Filtros Rápidos:</span>
              <button
                class="px-2.5 py-1 rounded-full text-xs font-label bg-[#f8f5f0] text-[#191a24] hover:text-[#a54310] border border-[#e2ddd5] transition-colors flex items-center gap-1.5"
                onclick="document.getElementById('filterCognitive').value='Alta'; filterKanbanCards();" type="button">
                <span class="w-1.5 h-1.5 rounded-full bg-[#ba1a1a]"></span>
                <span>Prioridad Máxima</span>
              </button>
              <button
                class="ml-2 text-xs font-label text-[#8a857e] hover:text-[#a54310] underline cursor-pointer transition-colors flex items-center gap-1"
                onclick="resetKanbanFilters()" type="button">
                <span class="material-symbols-outlined text-[14px]">restart_alt</span>
                <span>Limpiar Filtros</span>
              </button>
            </div>
            <div class="flex items-center gap-2">
              <span class="text-[11px] font-label text-[#606275] font-semibold mr-1">Vista:</span>
              <div class="flex rounded-lg bg-[#f8f5f0] p-0.5 border border-[#e2ddd5]">
                <span
                  class="px-2.5 py-1 rounded bg-[#ffffff] text-[#a54310] font-label text-xs font-bold flex items-center gap-1.5 shadow-sm border border-[#e2ddd5]">
                  <span class="material-symbols-outlined text-[15px]">view_kanban</span>
                  <span>Tablero Kanban</span>
                </span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Formulario Rápido Desplegable (POST a tareas_de_enfoque.php) -->
      <section class="w-full max-w-7xl mx-auto px-6 lg:px-12 mb-8 hidden" id="taskCreationDrawer">
        <div class="bg-[#ffffff] p-6 lg:p-8 rounded-xl relative shadow-md border border-[#e8e3dc] overflow-hidden">
          <div class="flex items-center justify-between pb-6 border-b border-[#f3efe9]">
            <div class="flex items-center gap-3">
              <span class="p-2 rounded-lg bg-[#ffdbcd]/60 text-[#a54310]">
                <span class="material-symbols-outlined text-[22px]">post_add</span>
              </span>
              <div>
                <h2 class="font-label text-sm uppercase tracking-wider text-[#191a24] font-bold">Parámetros del Bloque de Enfoque</h2>
                <p class="font-body text-xs text-[#606275]">Guarda una nueva tarea directamente en tu base de datos MySQL.</p>
              </div>
            </div>
            <button class="p-2 rounded-lg text-[#606275] hover:text-[#191a24] hover:bg-[#f3efe9]"
              onclick="toggleTaskDrawer()" type="button">
              <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
          </div>
          <form action="tareas_de_enfoque.php" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 items-end pt-5" method="POST">
            <input name="accion" type="hidden" value="crear" />
            <div class="md:col-span-2 lg:col-span-4 space-y-1.5">
              <label class="block font-label text-xs uppercase tracking-wide text-[#606275] font-semibold"
                for="taskName">Nombre de la tarea / Tema maestro</label>
              <div class="relative flex items-center">
                <input
                  class="w-full bg-[#fbf9f5] text-[#191a24] placeholder:text-[#8a857e] text-sm pl-4 pr-10 py-3 rounded-lg border border-[#e2ddd5] focus:outline-none focus:border-[#a54310] transition-colors font-body"
                  id="taskName" name="titulo" placeholder="Ej. Potenciales de Acción Neuronal y Sinapsis" required type="text" />
                <span
                  class="material-symbols-outlined absolute right-3 text-[18px] text-[#8a857e] pointer-events-none">drive_file_rename_outline</span>
              </div>
            </div>
            <div class="space-y-1.5">
              <label class="block font-label text-xs uppercase tracking-wide text-[#606275] font-semibold"
                for="taskDuration">Tiempo Estimado</label>
              <div class="relative flex items-center">
                <select
                  class="no-native-arrow w-full bg-[#fbf9f5] text-[#191a24] text-sm pl-3.5 pr-10 py-3 rounded-lg border border-[#e2ddd5] focus:outline-none focus:border-[#a54310] transition-colors font-body cursor-pointer truncate"
                  id="taskDuration" name="duracion_minutos">
                  <option value="<?= $tiempo_pomodoro_pref ?>" selected><?= $tiempo_pomodoro_pref ?> min (1 Pomodoro)</option>
                  <option value="<?= $tiempo_pomodoro_pref * 2 ?>"><?= $tiempo_pomodoro_pref * 2 ?> min (2 Pomodoros)</option>
                  <option value="<?= $tiempo_pomodoro_pref * 3 ?>"><?= $tiempo_pomodoro_pref * 3 ?> min (3 Pomodoros)</option>
                  <option value="90">90 min (Bloque Extendido)</option>
                </select>
                <span
                  class="material-symbols-outlined absolute right-3 text-[19px] text-[#8a857e] pointer-events-none">expand_more</span>
              </div>
            </div>
            <div class="space-y-1.5">
              <label class="block font-label text-xs uppercase tracking-wide text-[#606275] font-semibold"
                for="taskDifficulty">Demanda Cognitiva</label>
              <div class="relative flex items-center">
                <select
                  class="no-native-arrow w-full bg-[#fbf9f5] text-[#191a24] text-sm pl-3.5 pr-10 py-3 rounded-lg border border-[#e2ddd5] focus:outline-none focus:border-[#a54310] transition-colors font-body cursor-pointer truncate"
                  id="taskDifficulty" name="demanda_cognitiva">
                  <option value="Baja">Baja (Revisión / Notas)</option>
                  <option selected value="Media">Media (Resolución Estándar)</option>
                  <option value="Alta">Alta (Síntesis / Teoremas)</option>
                </select>
                <span
                  class="material-symbols-outlined absolute right-3 text-[19px] text-[#8a857e] pointer-events-none">expand_more</span>
              </div>
            </div>
            <div class="space-y-1.5">
              <label class="block font-label text-xs uppercase tracking-wide text-[#606275] font-semibold"
                for="taskDiscipline">Disciplina Académica</label>
              <div class="relative flex items-center">
                <select
                  class="no-native-arrow w-full bg-[#fbf9f5] text-[#191a24] text-sm pl-3.5 pr-10 py-3 rounded-lg border border-[#e2ddd5] focus:outline-none focus:border-[#a54310] transition-colors font-body cursor-pointer truncate"
                  id="taskDiscipline" name="asignatura">
                  <option value="Neurobiología">Neurobiología</option>
                  <option value="Cálculo II">Cálculo II</option>
                  <option value="Computación">Computación</option>
                  <option value="Física Teórica">Física Teórica</option>
                  <option value="Biofísica">Biofísica</option>
                  <option value="Humanidades">Humanidades</option>
                </select>
                <span
                  class="material-symbols-outlined absolute right-3 text-[19px] text-[#8a857e] pointer-events-none">expand_more</span>
              </div>
            </div>
            <div class="space-y-1.5">
              <label class="block font-label text-xs uppercase tracking-wide text-[#606275] font-semibold"
                for="taskQuiz">Cuestionario Refuerzo</label>
              <div class="relative flex items-center">
                <select
                  class="no-native-arrow w-full bg-[#fbf9f5] text-[#a54310] text-sm pl-3.5 pr-10 py-3 rounded-lg border border-[#e2ddd5] focus:outline-none focus:border-[#a54310] transition-colors font-body cursor-pointer font-semibold truncate"
                  id="taskQuiz" name="cuestionario_codigo">
                  <option value="QUIZ-GRAF-01">Quiz #01: Teoría de Grafos</option>
                  <option value="QUIZ-CALC-04">Quiz #04: Ecuaciones Diferenciales</option>
                  <option value="QUIZ-IA-02">Quiz #02: Redes Neuronales</option>
                  <option selected value="QUIZ-AUTO">Auto-generar adaptativo</option>
                </select>
                <span
                  class="material-symbols-outlined absolute right-3 text-[19px] text-[#a54310] pointer-events-none">expand_more</span>
              </div>
            </div>
            <div class="md:col-span-2 lg:col-span-4 flex justify-end gap-3 pt-3">
              <button
                class="px-5 py-2.5 rounded-lg bg-[#f3efe9] text-[#606275] hover:text-[#191a24] border border-[#e2ddd5] font-label text-xs font-semibold tracking-wider"
                onclick="toggleTaskDrawer()" type="button">
                Cancelar
              </button>
              <button
                class="px-6 py-2.5 rounded-lg bg-[#a54310] text-[#ffffff] hover:bg-[#8d3609] transition-all font-label text-xs font-bold uppercase tracking-wider flex items-center gap-2 shadow-sm"
                type="submit">
                <span class="material-symbols-outlined text-[16px]">bookmark_add</span>
                Programar Bloque
              </button>
            </div>
          </form>
        </div>
      </section>

      <!-- Sección Diferenciada: Tareas Asignadas por Docente -->
      <section class="w-full max-w-7xl mx-auto px-6 lg:px-12 mb-8">
        <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-5 lg:p-6 shadow-sm">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-[#f3efe9]">
            <div class="flex items-center gap-3">
              <span class="w-10 h-10 rounded-xl bg-[#ffdbcd] text-[#a54310] flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">school</span>
              </span>
              <div>
                <div class="flex items-center gap-2">
                  <h2 class="font-headline font-bold text-base lg:text-lg text-[#191a24] uppercase tracking-tight">
                    Tareas Asignadas por Docente
                  </h2>
                  <span class="px-2 py-0.5 rounded-full text-[11px] font-label font-bold bg-[#fdf3ee] text-[#a54310] border border-[#f5d5c6]">
                    <?= $docente_pendientes_count ?> pendiente(s)
                  </span>
                </div>
                <p class="font-body text-xs text-[#606275]">
                  Actividades académicas oficiales con fecha límite. Solo puedes iniciar bloque o marcar entrega.
                </p>
              </div>
            </div>
            <span class="font-label text-[11px] uppercase tracking-wider text-[#8a7269] font-semibold bg-[#f8f6f2] px-3 py-1.5 rounded-lg border border-[#e8e3dc] self-start sm:self-auto">
              Solo Lectura y Entrega
            </span>
          </div>

          <?php if (empty($asignadas_docente)): ?>
            <div class="p-5 rounded-xl bg-[#fbf9f5] border border-dashed border-[#d6cfc5] text-center">
              <p class="font-body text-xs text-[#606275]">No tienes tareas asignadas por docentes en este momento.</p>
            </div>
          <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              <?php foreach ($asignadas_docente as $td):
                  $es_completada = ($td['estado'] === 'completada');
                  $es_activa_doc = ($td['estado'] === 'en_progreso');
                  $fecha_lim_txt = !empty($td['fecha_limite']) ? date('d/m/Y', strtotime($td['fecha_limite'])) : 'Sin fecha límite';
              ?>
                <article
                  class="kanban-card rounded-xl p-4 flex flex-col justify-between gap-3 border transition-all <?= $es_completada ? 'bg-[#fbf9f5] border-[#e8e3dc] border-l-4 border-l-emerald-600' : 'bg-[#fdf8f5] border-[#f2d6c8] hover:border-[#a54310]/60 shadow-sm' ?>"
                  data-cognitive="<?= e($td['demanda_cognitiva']) ?>" data-subject="<?= e($td['asignatura']) ?>">
                  <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                      <span class="px-2 py-0.5 rounded text-[10px] font-label uppercase tracking-wider bg-[#ffdbcd] text-[#7d2d00] font-bold">
                        <?= e($td['asignatura']) ?>
                      </span>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-label font-bold bg-[#ffffff] border border-[#f2d6c8] text-[#a54310] flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px]">person_apron</span>
                        <span>Prof. <?= e($td['asignado_por'] ?: 'Docente') ?></span>
                      </span>
                    </div>

                    <h3 class="font-body text-sm font-bold text-[#191a24] leading-snug <?= $es_completada ? 'line-through decoration-[#606275]/50' : '' ?>">
                      <?= e($td['titulo']) ?>
                    </h3>

                    <?php if (!empty($td['descripcion'])): ?>
                      <p class="font-body text-xs text-[#606275] line-clamp-2"><?= e($td['descripcion']) ?></p>
                    <?php endif; ?>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] font-label text-[#606275]">
                      <span class="flex items-center gap-1 text-[#a54310] font-semibold">
                        <span class="material-symbols-outlined text-[14px]">event</span>
                        Límite: <?= e($fecha_lim_txt) ?>
                      </span>
                      <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">timer</span>
                        <?= (int)$td['duracion_minutos'] ?> min
                      </span>
                    </div>
                  </div>

                  <div class="pt-2.5 border-t border-[#efe4dc] flex items-center justify-between gap-2">
                    <?php if ($es_completada): ?>
                      <span class="w-full py-1.5 px-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-label text-xs font-bold flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">task_alt</span>
                        <span>Entrega Registrada</span>
                      </span>
                    <?php else: ?>
                      <?php if (!$es_activa_doc): ?>
                        <form action="tareas_de_enfoque.php" class="flex-1" method="POST">
                          <input name="accion" type="hidden" value="iniciar" />
                          <input name="tarea_id" type="hidden" value="<?= (int)$td['id'] ?>" />
                          <button class="w-full py-2 px-2.5 rounded-lg bg-[#ffffff] border border-[#e2ddd5] text-[#a54310] hover:bg-[#ffdbcd]/60 font-label text-xs font-bold flex items-center justify-center gap-1 transition-all"
                            type="submit">
                            <span class="material-symbols-outlined text-[15px]">play_arrow</span>
                            <span>Enfocar</span>
                          </button>
                        </form>
                      <?php else: ?>
                        <span class="flex-1 py-2 px-2.5 rounded-lg bg-[#ffdbcd] text-[#7d2d00] font-label text-xs font-bold text-center">
                          En Sesión
                        </span>
                      <?php endif; ?>
                      <form action="tareas_de_enfoque.php" class="flex-1" method="POST">
                        <input name="accion" type="hidden" value="completar" />
                        <input name="tarea_id" type="hidden" value="<?= (int)$td['id'] ?>" />
                        <button class="w-full py-2 px-2.5 rounded-lg bg-[#a54310] text-white hover:bg-[#8d3609] font-label text-xs font-bold flex items-center justify-center gap-1 transition-all shadow-sm"
                          type="submit">
                          <span class="material-symbols-outlined text-[15px]">check_circle</span>
                          <span>Marcar Entrega</span>
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- Espacio de Trabajo Principal: Tablero Kanban (Tareas Personales "Para ahora") + Barra Lateral -->
      <div class="w-full max-w-7xl mx-auto px-6 lg:px-12 grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
        <!-- TABLERO KANBAN (9 Columnas) -->
        <div class="xl:col-span-9 grid grid-cols-1 md:grid-cols-3 gap-6">
          <!-- COLUMNA 1: TAREAS PERSONALES ("PARA AHORA") PENDIENTES -->
          <section class="flex flex-col bg-[#f3efe9]/60 border border-[#e8e3dc] rounded-xl p-4 min-h-[620px]">
            <div class="flex items-center justify-between pb-4 px-2">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#8a857e]"></span>
                <h3 class="font-label text-xs uppercase tracking-wider text-[#191a24] font-bold">Personales (“Para ahora”)</h3>
              </div>
              <span
                class="px-2 py-0.5 rounded text-[11px] font-label font-bold bg-[#ffffff] text-[#606275] border border-[#e2ddd5]"
                id="pendingCountBadge"><?= count($pendientes) ?></span>
            </div>

            <div class="flex flex-col gap-3.5 flex-1" id="pendingContainer">
              <?php if (empty($pendientes)): ?>
                <div class="bg-[#ffffff] p-5 rounded-xl border border-dashed border-[#d6cfc5] text-center space-y-2">
                  <span class="material-symbols-outlined text-2xl text-[#8a857e]">playlist_add</span>
                  <p class="font-body text-xs text-[#606275]">No tienes tareas pendientes. Crea una nueva tarea para comenzar.</p>
                </div>
              <?php else: ?>
                <?php foreach ($pendientes as $t): ?>
                  <article
                    class="kanban-card bg-[#ffffff] p-4 rounded-xl flex flex-col gap-3 border border-[#e8e3dc] hover:border-[#a54310]/50 hover:shadow-md transition-all group"
                    data-cognitive="<?= e($t['demanda_cognitiva']) ?>" data-subject="<?= e($t['asignatura']) ?>">
                    <div class="flex items-center justify-between">
                      <span class="px-2 py-0.5 rounded text-[10px] font-label uppercase tracking-widest bg-[#f8f5f0] text-[#964f19] border border-[#e2ddd5] font-bold">
                        <?= e($t['asignatura']) ?>
                      </span>
                      <span class="flex items-center gap-1 font-label text-[11px] <?= $t['demanda_cognitiva'] === 'Alta' ? 'text-[#ba1a1a]' : 'text-[#964f19]' ?> font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full <?= $t['demanda_cognitiva'] === 'Alta' ? 'bg-[#ba1a1a]' : 'bg-[#964f19]' ?>"></span>
                        <?= e($t['demanda_cognitiva']) ?> Demanda
                      </span>
                    </div>
                    <div>
                      <h4 class="font-body text-sm font-semibold text-[#191a24] group-hover:text-[#a54310] transition-colors leading-snug">
                        <?= e($t['titulo']) ?>
                      </h4>
                      <?php if (!empty($t['descripcion'])): ?>
                        <p class="font-body text-xs text-[#606275] line-clamp-2 mt-1"><?= e($t['descripcion']) ?></p>
                      <?php endif; ?>
                    </div>
                    <div class="flex items-center justify-between pt-2 text-xs font-label text-[#606275]">
                      <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[15px] text-[#a54310]">timer</span>
                        <span><?= (int)$t['duracion_minutos'] ?> min (<?= (int)$t['bloques_pomodoro'] ?> blq)</span>
                      </div>
                      <div class="flex items-center gap-1.5">
                        <form action="tareas_de_enfoque.php" method="POST">
                          <input name="accion" type="hidden" value="iniciar" />
                          <input name="tarea_id" type="hidden" value="<?= (int)$t['id'] ?>" />
                          <button class="p-1.5 rounded bg-[#ffdbcd] text-[#a54310] hover:bg-[#a54310] hover:text-[#ffffff] transition-all"
                            title="Iniciar en Pomodoro" type="submit">
                            <span class="material-symbols-outlined text-[16px]">play_arrow</span>
                          </button>
                        </form>
                        <form action="tareas_de_enfoque.php" method="POST">
                          <input name="accion" type="hidden" value="completar" />
                          <input name="tarea_id" type="hidden" value="<?= (int)$t['id'] ?>" />
                          <button class="p-1.5 rounded bg-[#f3efe9] text-[#606275] hover:bg-emerald-600 hover:text-white transition-all"
                            title="Marcar como completada" type="submit">
                            <span class="material-symbols-outlined text-[16px]">check</span>
                          </button>
                        </form>
                        <form action="tareas_de_enfoque.php" method="POST" onsubmit="return confirm('¿Eliminar esta tarea?');">
                          <input name="accion" type="hidden" value="eliminar" />
                          <input name="tarea_id" type="hidden" value="<?= (int)$t['id'] ?>" />
                          <button class="p-1.5 rounded bg-[#ffdad6]/50 text-[#ba1a1a] hover:bg-[#ba1a1a] hover:text-white transition-all"
                            title="Eliminar tarea" type="submit">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                          </button>
                        </form>
                      </div>
                    </div>
                  </article>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </section>

          <!-- COLUMNA 2: EN PROGRESO / SESIÓN ACTIVA -->
          <section
            class="flex flex-col bg-[#ffffff] border-2 border-[#a54310]/30 rounded-xl p-4 min-h-[620px] relative shadow-lg">
            <div class="flex items-center justify-between pb-4 px-2">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#a54310] animate-pulse"></span>
                <h3 class="font-label text-xs uppercase tracking-wider text-[#191a24] font-bold">En Progreso / Sesión</h3>
              </div>
              <span class="px-2.5 py-0.5 rounded text-[11px] font-label font-bold bg-[#ffdbcd] text-[#a54310]">
                <?= $tarea_activa ? '1 Activa' : 'En Espera' ?>
              </span>
            </div>

            <?php if ($tarea_activa): ?>
              <div
                class="bg-[#fbf9f5] border border-[#e8e3dc] p-5 rounded-xl flex flex-col items-center text-center relative overflow-hidden shadow-sm">
                <div
                  class="absolute inset-0 bg-gradient-to-b from-[#ffdbcd]/40 via-transparent to-transparent pointer-events-none">
                </div>

                <div class="w-full flex items-center justify-between pb-3">
                  <span
                    class="px-2.5 py-1 rounded text-[10px] font-label uppercase font-bold tracking-widest bg-[#ffffff] text-[#a54310] border border-[#e2ddd5]"
                    id="activeBadge"><?= e($tarea_activa['asignatura']) ?></span>
                  <span
                    class="px-2 py-0.5 rounded text-[10px] font-label uppercase font-semibold text-[#ba1a1a] bg-[#ffdad6] border border-[#ba1a1a]/20">
                    <?= e($tarea_activa['demanda_cognitiva']) ?>
                  </span>
                </div>

                <h4 class="font-body text-base font-bold text-[#191a24] tracking-tight leading-snug mt-1 mb-2"
                  id="activeTaskTitle">
                  <?= e($tarea_activa['titulo']) ?>
                </h4>
                <p class="font-body text-xs text-[#606275] max-w-xs mb-5" id="activeSubtext">
                  <?= !empty($tarea_activa['descripcion']) ? e($tarea_activa['descripcion']) : 'Bloque de enfoque activo. Mantén tu concentración hasta completar la sesión.' ?>
                </p>

                <!-- Temporizador Circular SVG -->
                <div class="relative w-44 h-44 flex items-center justify-center my-1">
                  <svg class="w-full h-full -rotate-90 transform" viewBox="0 0 160 160">
                    <circle class="text-[#e8e3dc]" cx="80" cy="80" fill="transparent" r="70" stroke="currentColor"
                      stroke-width="8"></circle>
                    <circle class="text-[#a54310] transition-all duration-1000 ease-linear" cx="80" cy="80"
                      fill="transparent" id="timerProgressCircle" r="70" stroke="currentColor" stroke-dasharray="439.8"
                      stroke-dashoffset="0" stroke-linecap="round" stroke-width="8"></circle>
                  </svg>
                  <div class="absolute flex flex-col items-center">
                    <span class="font-headline font-bold text-3xl tracking-tight text-[#191a24]"
                      id="timerDigits"><?= str_pad((string)$tarea_activa['duracion_minutos'], 2, '0', STR_PAD_LEFT) ?>:00</span>
                    <span class="font-label text-[10px] uppercase tracking-widest text-[#606275] font-semibold">Minutos Restantes</span>
                  </div>
                </div>

                <div class="w-full grid grid-cols-2 gap-2 mt-5">
                  <button
                    class="py-2.5 px-3 rounded-lg bg-[#ffffff] border border-[#e2ddd5] text-[#191a24] hover:bg-[#f3efe9] transition-colors font-label text-xs font-semibold flex items-center justify-center gap-1.5 shadow-sm"
                    id="pausePlayBtn" onclick="toggleTimerState()" type="button">
                    <span class="material-symbols-outlined text-[17px] text-[#a54310]" id="pausePlayIcon">pause</span>
                    <span id="pausePlayLabel">Pausar</span>
                  </button>
                  <form action="tareas_de_enfoque.php" method="POST">
                    <input name="accion" type="hidden" value="completar" />
                    <input name="tarea_id" type="hidden" value="<?= (int)$tarea_activa['id'] ?>" />
                    <button
                      class="w-full py-2.5 px-3 rounded-lg bg-[#a54310] text-[#ffffff] hover:bg-[#8d3609] transition-colors font-label text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-1.5 shadow-sm"
                      type="submit">
                      <span class="material-symbols-outlined text-[17px]">check_circle</span>
                      <span>Completar</span>
                    </button>
                  </form>
                </div>

                <form action="tareas_de_enfoque.php" class="w-full mt-2" method="POST" onsubmit="return confirm('¿Eliminar esta tarea activa?');">
                  <?php if (($tarea_activa['tipo_origen'] ?? 'personal') !== 'docente'): ?>
                    <input name="accion" type="hidden" value="eliminar" />
                    <input name="tarea_id" type="hidden" value="<?= (int)$tarea_activa['id'] ?>" />
                    <button class="w-full py-2 px-3 rounded-lg bg-[#ffdad6]/40 hover:bg-[#ba1a1a] text-[#ba1a1a] hover:text-white font-label text-xs font-semibold transition-colors flex items-center justify-center gap-1" type="submit">
                      <span class="material-symbols-outlined text-[15px]">delete</span>
                      <span>Eliminar Bloque</span>
                    </button>
                  <?php else: ?>
                    <div class="w-full py-2 px-3 rounded-lg bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-[11px] font-semibold text-center">
                      Asignada por Prof. <?= e($tarea_activa['asignado_por'] ?: 'Docente') ?>
                    </div>
                  <?php endif; ?>
                </form>
              </div>
            <?php else: ?>
              <div class="bg-[#fbf9f5] border border-[#e8e3dc] p-6 rounded-xl flex flex-col items-center text-center gap-3 my-auto">
                <div class="w-14 h-14 rounded-full bg-[#ffdbcd] flex items-center justify-center text-[#a54310]">
                  <span class="material-symbols-outlined text-[28px]">timer</span>
                </div>
                <h4 class="font-headline text-base font-bold text-[#191a24]">Sin bloque activo</h4>
                <p class="font-body text-xs text-[#606275]">Pulsa el botón de reproducción (<span class="font-bold">▶</span>) en cualquier tarea pendiente o crea una nueva para iniciar tu Pomodoro.</p>
              </div>
            <?php endif; ?>

            <div class="mt-4 p-3.5 rounded-lg bg-[#fbf9f5] border border-[#e8e3dc] flex items-start gap-3">
              <span class="material-symbols-outlined text-[18px] text-[#a54310]">lightbulb</span>
              <p class="font-body text-xs italic text-[#606275]">
                “La retención sináptica se multiplica cuando la recuperación se produce dentro de los 3 minutos posteriores a la inmersión.”
              </p>
            </div>
          </section>

          <!-- COLUMNA 3: COMPLETADAS Y LISTAS PARA REFUERZO -->
          <section class="flex flex-col bg-[#f3efe9]/60 border border-[#e8e3dc] rounded-xl p-4 min-h-[620px]">
            <div class="flex items-center justify-between pb-4 px-2">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#a54310]"></span>
                <h3 class="font-label text-xs uppercase tracking-wider text-[#191a24] font-bold">Completadas &amp; Refuerzo</h3>
              </div>
              <span
                class="px-2 py-0.5 rounded text-[11px] font-label font-bold bg-[#ffdbcd] text-[#a54310] border border-[#a54310]/30"
                id="completedCountBadge"><?= count($completadas) ?></span>
            </div>

            <div class="flex flex-col gap-3.5 flex-1" id="completedContainer">
              <?php if (empty($completadas)): ?>
                <div class="bg-[#ffffff] p-5 rounded-xl border border-dashed border-[#d6cfc5] text-center space-y-2">
                  <span class="material-symbols-outlined text-2xl text-[#8a857e]">done_all</span>
                  <p class="font-body text-xs text-[#606275]">Aún no hay tareas completadas. Finaliza un bloque para desbloquear refuerzo.</p>
                </div>
              <?php else: ?>
                <?php foreach ($completadas as $t): ?>
                  <article
                    class="kanban-card bg-[#ffffff] p-4 rounded-xl flex flex-col gap-2.5 border-l-4 border-l-[#a54310] border border-[#e8e3dc] transition-all hover:shadow-sm"
                    data-cognitive="<?= e($t['demanda_cognitiva']) ?>" data-subject="<?= e($t['asignatura']) ?>">
                    <div class="flex items-center justify-between">
                      <span class="px-2 py-0.5 rounded text-[10px] font-label uppercase tracking-widest bg-[#ffdbcd]/80 text-[#a54310] font-bold">
                        <?= e($t['asignatura']) ?>
                      </span>
                      <span class="text-[11px] font-label text-[#a54310] flex items-center gap-1 font-bold">
                        <span class="material-symbols-outlined text-[14px]">verified</span> Completada
                      </span>
                    </div>
                    <h4 class="font-body text-sm font-semibold text-[#191a24] line-through decoration-[#606275]/50 leading-snug">
                      <?= e($t['titulo']) ?>
                    </h4>
                    <div class="flex items-center justify-between text-xs font-label text-[#606275] pt-1 border-t border-[#f3efe9]">
                      <span>Tiempo: <?= (int)$t['duracion_minutos'] ?> min · <?= ($t['tipo_origen'] ?? 'personal') === 'docente' ? 'Docente' : 'Personal' ?></span>
                      <?php if (($t['tipo_origen'] ?? 'personal') === 'personal'): ?>
                        <form action="tareas_de_enfoque.php" method="POST" onsubmit="return confirm('¿Eliminar esta tarea completada?');">
                          <input name="accion" type="hidden" value="eliminar" />
                          <input name="tarea_id" type="hidden" value="<?= (int)$t['id'] ?>" />
                          <button class="text-[#ba1a1a] hover:underline font-semibold flex items-center gap-0.5" type="submit">
                            <span class="material-symbols-outlined text-[14px]">delete</span> Eliminar
                          </button>
                        </form>
                      <?php else: ?>
                        <span class="text-emerald-700 font-bold text-[11px]">Entregada</span>
                      <?php endif; ?>
                    </div>
                    <a class="w-full py-2 px-3 rounded-lg bg-[#a54310] text-[#ffffff] hover:bg-[#8d3609] text-xs font-label font-bold uppercase tracking-wider flex items-center justify-center gap-2 shadow-sm transition-transform active:scale-[0.99]"
                      href="seleccion_cuestionario_refuerzo.php">
                      <span class="material-symbols-outlined text-[16px]">play_lesson</span>
                      <span>Ir a Cuestionario</span>
                    </a>
                  </article>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </section>
        </div>

        <!-- BARRA LATERAL DE PRODUCTIVIDAD (3 Columnas) -->
        <aside class="xl:col-span-3 flex flex-col gap-6">
          <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-xl p-5 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between mb-4">
              <h3 class="font-label text-xs uppercase tracking-wider text-[#191a24] font-bold flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px] text-[#a54310]">analytics</span>
                <span>Rendimiento en Vivo</span>
              </h3>
              <span class="font-label text-xs font-bold text-[#a54310] bg-[#ffdbcd]/60 px-2 py-0.5 rounded">MySQL</span>
            </div>

            <div class="mb-5">
              <div class="flex items-baseline justify-between mb-1.5">
                <span class="font-body text-xs text-[#606275]">Tareas Cumplidas</span>
                <div class="flex items-baseline gap-1">
                  <span class="font-headline font-bold text-lg text-[#a54310]" id="statRatioBig"><?= $total_completadas ?></span>
                  <span class="font-body text-sm text-[#606275]">/ <?= $total_tareas ?></span>
                  <span class="font-label text-xs text-[#964f19] ml-1.5 font-bold">(<?= $porcentaje_avance ?>%)</span>
                </div>
              </div>
              <div class="w-full h-2 rounded-full bg-[#f3efe9] overflow-hidden">
                <div
                  class="h-full bg-gradient-to-r from-[#ffdbcd] to-[#a54310] transition-all duration-500 rounded-full"
                  id="statRatioBar" style="width: <?= $porcentaje_avance ?>%;"></div>
              </div>
            </div>

            <div class="p-3.5 rounded-lg bg-[#fbf9f5] border border-[#e8e3dc] mb-4 space-y-3">
              <div class="flex items-center justify-between text-xs font-label">
                <span class="text-[#606275]">Planificado vs. Completado</span>
              </div>
              <div class="space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-body">
                  <span class="text-[#606275] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-sm bg-[#8a857e]"></span> Total Programado:
                  </span>
                  <span class="font-label font-semibold text-[#191a24]"><?= $minutos_estimados_total ?> min</span>
                </div>
              </div>
              <div class="space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-body">
                  <span class="text-[#606275] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-sm bg-[#a54310]"></span> Enfoque Completado:
                  </span>
                  <span class="font-label font-semibold text-[#a54310]"><?= $minutos_completados_total ?> min</span>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-xl p-5 shadow-sm space-y-3">
            <h3 class="font-label text-xs uppercase tracking-wider text-[#191a24] font-bold">Materias Registradas</h3>
            <div class="flex flex-wrap gap-2">
              <?php if (empty($materias_conteo)): ?>
                <span class="font-body text-xs text-[#606275]">Sin materias aún</span>
              <?php else: ?>
                <?php foreach ($materias_conteo as $mat => $cant): ?>
                  <button
                    class="px-2.5 py-1 rounded text-xs font-label bg-[#f8f5f0] text-[#191a24] border border-[#e2ddd5] hover:border-[#a54310] hover:text-[#a54310] cursor-pointer transition-colors"
                    onclick="document.getElementById('filterSubject').value='<?= e($mat) ?>'; filterKanbanCards();"
                    type="button"><?= e($mat) ?> (<?= $cant ?>)</button>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

          <div
            class="bg-[#f3efe9]/70 border border-[#e8e3dc] rounded-xl p-4 text-xs font-body text-[#606275] flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-[#a54310]">auto_stories</span>
            <p>
              “La maestría no es el resultado del tiempo transcurrido, sino de la intensidad del enfoque y la inmediatez del feedback.”
            </p>
          </div>
        </aside>
      </div>
    </div>

    <script>
      function toggleTaskDrawer() {
        const drawer = document.getElementById('taskCreationDrawer');
        if (drawer) {
          drawer.classList.toggle('hidden');
          if (!drawer.classList.contains('hidden')) {
            document.getElementById('taskName')?.focus();
          }
        }
      }

      function filterKanbanCards() {
        const q = document.getElementById('taskSearchInput').value.toLowerCase().trim();
        const subj = document.getElementById('filterSubject').value;
        const cog = document.getElementById('filterCognitive').value;

        document.querySelectorAll('.kanban-card').forEach(card => {
          const text = card.textContent.toLowerCase();
          const matchQ = !q || text.includes(q);
          const matchS = subj === 'all' || card.getAttribute('data-subject') === subj;
          const matchC = cog === 'all' || card.getAttribute('data-cognitive') === cog;
          card.classList.toggle('hidden', !(matchQ && matchS && matchC));
        });
      }

      function resetKanbanFilters() {
        document.getElementById('taskSearchInput').value = '';
        document.getElementById('filterSubject').value = 'all';
        document.getElementById('filterCognitive').value = 'all';
        filterKanbanCards();
      }

      // Temporizador Pomodoro en vivo para el bloque activo
      <?php if ($tarea_activa): ?>
      let isTimerRunning = true;
      let totalSeconds = <?= (int)$tarea_activa['duracion_minutos'] ?> * 60;
      let remainingSeconds = totalSeconds;
      const circumference = 2 * Math.PI * 70;
      let timerInterval = null;

      function updateTimerDisplay() {
        if (remainingSeconds < 0) {
          clearInterval(timerInterval);
          return;
        }
        const mins = Math.floor(remainingSeconds / 60);
        const secs = remainingSeconds % 60;
        const formatted = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        const display = document.getElementById('timerDigits');
        if (display) display.textContent = formatted;

        const circle = document.getElementById('timerProgressCircle');
        if (circle && totalSeconds > 0) {
          const progressFraction = Math.min(1, remainingSeconds / totalSeconds);
          const offset = circumference * (1 - progressFraction);
          circle.style.strokeDashoffset = offset;
        }
      }

      function toggleTimerState() {
        isTimerRunning = !isTimerRunning;
        const icon = document.getElementById('pausePlayIcon');
        const label = document.getElementById('pausePlayLabel');
        if (isTimerRunning) {
          if (icon) icon.textContent = 'pause';
          if (label) label.textContent = 'Pausar';
          timerInterval = setInterval(() => {
            remainingSeconds--;
            updateTimerDisplay();
          }, 1000);
        } else {
          if (icon) icon.textContent = 'play_arrow';
          if (label) label.textContent = 'Reanudar';
          clearInterval(timerInterval);
        }
      }

      timerInterval = setInterval(() => {
        if (isTimerRunning) {
          remainingSeconds--;
          updateTimerDisplay();
        }
      }, 1000);
      <?php endif; ?>
    </script>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>

</html>
