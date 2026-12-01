<?php
/**
 * Módulo Dashboard & Analítica (dashboard_analitica.php).
 * Muestra el nombre del usuario autenticado y consulta dinámicamente desde MySQL:
 * - Conteo de tareas completadas (y totales)
 * - Tiempo acumulado de enfoque (en minutos y formato horas/minutos)
 * - Puntaje promedio de cuestionarios resueltos
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

// Proteger la vista interna: redirige a login.php si no hay sesión activa
verificar_sesion();

$usuario_id     = (int)$_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Estudiante';

// 1. Consultar métricas de tareas de enfoque del usuario
$sql_tareas = "SELECT
                    COUNT(*) AS total_tareas,
                    COALESCE(SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END), 0) AS tareas_completadas,
                    COALESCE(SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END), 0) AS tareas_pendientes,
                    COALESCE(SUM(CASE WHEN estado = 'en_progreso' THEN 1 ELSE 0 END), 0) AS tareas_en_progreso,
                    COALESCE(SUM(CASE WHEN estado = 'completada' THEN duracion_minutos ELSE 0 END), 0) AS minutos_enfoque
               FROM tareas_enfoque
               WHERE usuario_id = ?";
$stmt_tareas = $conexion->prepare($sql_tareas);
$stmt_tareas->bind_param("i", $usuario_id);
$stmt_tareas->execute();
$metricas_tareas = $stmt_tareas->get_result()->fetch_assoc();
$stmt_tareas->close();

$total_tareas       = (int)($metricas_tareas['total_tareas'] ?? 0);
$tareas_completadas = (int)($metricas_tareas['tareas_completadas'] ?? 0);
$tareas_pendientes  = (int)($metricas_tareas['tareas_pendientes'] ?? 0);
$tareas_en_progreso = (int)($metricas_tareas['tareas_en_progreso'] ?? 0);
$minutos_enfoque    = (int)($metricas_tareas['minutos_enfoque'] ?? 0);

// Formatear tiempo de enfoque (ej. "2h 15m" o "50 min")
$horas_enfoque = intdiv($minutos_enfoque, 60);
$mins_restantes = $minutos_enfoque % 60;
$tiempo_enfoque_texto = $horas_enfoque > 0 ? "{$horas_enfoque}h {$mins_restantes}m" : "{$mins_restantes} min";

// Calcular tasa de cumplimiento (%)
$tasa_cumplimiento = $total_tareas > 0 ? round(($tareas_completadas / $total_tareas) * 100, 1) : 0;

// 2. Consultar puntaje promedio y conteo de cuestionarios resueltos
$sql_quiz = "SELECT
                COUNT(*) AS total_cuestionarios,
                COALESCE(AVG(puntaje_porcentaje), 0) AS puntaje_promedio
             FROM resultados_cuestionarios
             WHERE usuario_id = ?";
$stmt_quiz = $conexion->prepare($sql_quiz);
$stmt_quiz->bind_param("i", $usuario_id);
$stmt_quiz->execute();
$metricas_quiz = $stmt_quiz->get_result()->fetch_assoc();
$stmt_quiz->close();

$total_cuestionarios = (int)($metricas_quiz['total_cuestionarios'] ?? 0);
$puntaje_promedio    = round((float)($metricas_quiz['puntaje_promedio'] ?? 0), 1);

// 3. Consultar desglose por asignatura (tareas de enfoque)
$sql_asignaturas = "SELECT
                        asignatura,
                        COUNT(*) AS total,
                        COALESCE(SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END), 0) AS completadas,
                        COALESCE(SUM(CASE WHEN estado = 'completada' THEN duracion_minutos ELSE 0 END), 0) AS minutos
                    FROM tareas_enfoque
                    WHERE usuario_id = ?
                    GROUP BY asignatura
                    ORDER BY minutos DESC, total DESC
                    LIMIT 6";
$stmt_asig = $conexion->prepare($sql_asignaturas);
$stmt_asig->bind_param("i", $usuario_id);
$stmt_asig->execute();
$asignaturas_lista = $stmt_asig->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_asig->close();

// 4. Consultar historial reciente de cuestionarios realizados
$sql_historial = "SELECT
                      r.id,
                      r.total_preguntas,
                      r.respuestas_correctas,
                      r.puntaje_porcentaje,
                      r.tiempo_segundos,
                      r.fecha_realizacion,
                      c.titulo AS cuestionario_titulo,
                      c.asignatura,
                      c.demanda
                  FROM resultados_cuestionarios r
                  INNER JOIN cuestionarios c ON r.cuestionario_id = c.id
                  WHERE r.usuario_id = ?
                  ORDER BY r.fecha_realizacion DESC
                  LIMIT 10";
$stmt_hist = $conexion->prepare($sql_historial);
$stmt_hist->bind_param("i", $usuario_id);
$stmt_hist->execute();
$historial_quiz = $stmt_hist->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_hist->close();
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>WORQUIZ — Dashboard y Analítica</title>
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
            "on-primary-container": "#ffd4c4",
            "primary-container": "#822f00",
            "surface-container-high": "#e8e7f6",
            "surface": "#fbf9f5",
            "surface-container-highest": "#e4ded5",
            "on-tertiary-fixed": "#221a10",
            "on-error": "#ffffff",
            "inverse-primary": "#ffb597",
            "outline": "#8a7269",
            "surface-dim": "#efebe4",
            "tertiary": "#b85e26",
            "on-background": "#12131b",
            "on-error-container": "#93000a",
            "surface-variant": "#efebe4",
            "primary-fixed-dim": "#ffb597",
            "on-secondary-fixed-variant": "#753400",
            "on-tertiary-fixed-variant": "#4f4539",
            "primary-fixed": "#ffdbcd",
            "surface-bright": "#ffffff",
            "tertiary-fixed": "#f0e0cf",
            "on-secondary-container": "#6d3000",
            "surface-container": "#f7f5f0",
            "on-secondary": "#ffffff",
            "error-container": "#ffdad6",
            "surface-tint": "#a1400c",
            "outline-variant": "#e4ded5",
            "secondary": "#994703",
            "on-primary-fixed": "#360f00",
            "on-primary": "#ffffff",
            "on-tertiary": "#ffffff",
            "tertiary-fixed-dim": "#d3c4b4",
            "secondary-container": "#fc934f",
            "surface-container-low": "#ffffff",
            "inverse-on-surface": "#f1effe",
            "error": "#ba1a1a",
            "secondary-fixed-dim": "#ffb68c",
            "on-surface": "#12131b",
            "background": "#fbf9f5",
            "on-secondary-fixed": "#321200",
            "inverse-surface": "#1a1b25",
            "surface-container-lowest": "#ffffff",
            "on-primary-fixed-variant": "#7d2d00",
            "tertiary-container": "#f4e7dd",
            "secondary-fixed": "#ffdbc9",
            "on-tertiary-container": "#632906",
            "on-surface-variant": "#5a5c6e"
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

<body class="bg-surface font-body text-on-surface antialiased min-h-screen flex flex-col justify-between">
  <?php $pagina_activa = 'dashboard'; include __DIR__ . '/includes/header.php'; ?>

  <main class="w-full pt-20 bg-surface flex-grow">
    <div class="relative w-full max-w-7xl mx-auto px-6 lg:px-12 pt-8 pb-16">
      <div class="absolute top-0 right-1/4 w-96 h-96 bg-orange-200/25 rounded-full blur-3xl pointer-events-none -z-10">
      </div>
      <div class="absolute top-48 left-10 w-72 h-72 bg-amber-100/40 rounded-full blur-3xl pointer-events-none -z-10">
      </div>

      <!-- 1. ENCABEZADO DE PÁGINA -->
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-8 pb-10">
        <div class="flex flex-col gap-4 max-w-3xl">
          <div
            class="inline-flex items-center gap-2.5 self-start px-3 py-1 rounded-full bg-orange-50 border border-orange-200/70">
            <span class="w-1.5 h-1.5 rounded-full bg-primary animate-pulse"></span>
            <span class="font-label text-xs uppercase tracking-widest text-primary font-bold">RF-M06-03 • Bienvenido, <?= e($nombre_usuario) ?></span>
          </div>
          <h1 class="font-headline font-bold text-2xl sm:text-3xl lg:text-4xl text-on-surface tracking-tight leading-snug">
            Analítica de Concentración &amp; Rendimiento
          </h1>
          <p class="font-body text-base lg:text-lg text-on-surface-variant leading-relaxed max-w-2xl">
            Panel personalizado para <strong><?= e($nombre_usuario) ?></strong>: cuantificación en tiempo real de tus tareas completadas, tiempo de enfoque acumulado y desempeño en cuestionarios de refuerzo.
          </p>
        </div>

        <!-- Controles Rápidos -->
        <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 shrink-0">
          <a class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-[#e4ded5] text-on-surface font-label text-xs font-semibold hover:border-primary/40 shadow-sm transition-all whitespace-nowrap"
            href="tareas_de_enfoque.php">
            <span class="material-symbols-outlined text-[18px] text-primary">timer</span>
            <span>Ir a Tareas de Enfoque</span>
          </a>
          <a class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-primary to-[#822f00] text-white font-label text-xs font-bold uppercase tracking-wider shadow hover:brightness-105 active:scale-95 transition-all whitespace-nowrap"
            href="seleccion_cuestionario_refuerzo.php">
            <span class="material-symbols-outlined text-[18px]">quiz</span>
            <span>Responder Cuestionario</span>
          </a>
        </div>
      </div>

      <!-- 2. BARRA DE FILTROS MULTIDISCIPLINARIOS -->
      <section class="bg-white border border-[#e4ded5] rounded-2xl p-5 mb-10 shadow-sm flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-2" id="subject-filters">
          <span class="font-label text-xs text-on-surface-variant font-medium shrink-0 mr-1 uppercase tracking-wider">Materia en historial:</span>
          <button
            class="subject-chip px-3.5 py-1.5 rounded-lg bg-primary text-white font-label text-xs font-semibold shrink-0 transition-all shadow-sm"
            onclick="filterSubject(this, 'all')" type="button">
            Todas (Global)
          </button>
          <?php
          $materias_vistas = [];
          foreach ($historial_quiz as $item) {
              if (!in_array($item['asignatura'], $materias_vistas, true)) {
                  $materias_vistas[] = $item['asignatura'];
          ?>
            <button
              class="subject-chip px-3.5 py-1.5 rounded-lg bg-[#f7f5f0] border border-[#e4ded5] text-on-surface hover:text-primary hover:border-primary/40 font-label text-xs shrink-0 transition-all"
              onclick="filterSubject(this, '<?= e($item['asignatura']) ?>')" type="button">
              <?= e($item['asignatura']) ?>
            </button>
          <?php
              }
          }
          ?>
        </div>
      </section>

      <!-- 3. TARJETAS KPI RESUMEN (DATOS REALES DE MYSQL) -->
      <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-10">
        <!-- KPI 1: Tareas Completadas -->
        <div
          class="bg-white border border-[#e4ded5] rounded-2xl p-5 flex flex-col justify-between shadow-sm relative overflow-hidden group hover:border-primary/40 transition-all">
          <div class="flex items-center justify-between mb-3">
            <span class="font-label text-xs uppercase tracking-wider text-on-surface-variant font-medium">Tareas Completadas</span>
            <span class="p-2 rounded-lg bg-orange-50 text-primary">
              <span class="material-symbols-outlined text-[20px]">task_alt</span>
            </span>
          </div>
          <div>
            <div class="flex items-baseline gap-2">
              <span class="font-headline font-bold text-3xl text-on-surface" id="kpi-tasks-completed"><?= $tareas_completadas ?></span>
              <span class="font-label text-xs text-on-surface-variant font-medium">/ <?= $total_tareas ?> totales</span>
            </div>
            <div class="flex items-center gap-1.5 mt-2 font-label text-xs text-primary font-semibold">
              <span class="material-symbols-outlined text-[14px]">trending_up</span>
              <span><?= $tasa_cumplimiento ?>%</span>
              <span class="text-on-surface-variant font-normal">tasa de cumplimiento</span>
            </div>
          </div>
          <div class="w-full bg-[#efebe4] h-1.5 rounded-full mt-4 overflow-hidden">
            <div class="bg-primary h-full rounded-full" style="width: <?= min(100, $tasa_cumplimiento) ?>%"></div>
          </div>
        </div>

        <!-- KPI 2: Tiempo de Enfoque -->
        <div
          class="bg-white border border-[#e4ded5] rounded-2xl p-5 flex flex-col justify-between shadow-sm relative overflow-hidden group hover:border-primary/40 transition-all">
          <div class="flex items-center justify-between mb-3">
            <span class="font-label text-xs uppercase tracking-wider text-on-surface-variant font-medium">Tiempo de Enfoque</span>
            <span class="p-2 rounded-lg bg-amber-50 text-tertiary">
              <span class="material-symbols-outlined text-[20px]">timer</span>
            </span>
          </div>
          <div>
            <div class="flex items-baseline gap-1.5">
              <span class="font-headline font-bold text-3xl text-on-surface" id="kpi-hours"><?= e($tiempo_enfoque_texto) ?></span>
            </div>
            <div class="flex items-center gap-1.5 mt-2 font-label text-xs text-tertiary font-semibold">
              <span class="material-symbols-outlined text-[14px]">bolt</span>
              <span><?= $minutos_enfoque ?> min acumulados</span>
            </div>
          </div>
          <div class="w-full bg-[#efebe4] h-1.5 rounded-full mt-4 overflow-hidden">
            <div class="bg-tertiary h-full rounded-full" style="width: <?= min(100, $minutos_enfoque > 0 ? max(15, round(($minutos_enfoque / 300) * 100)) : 0) ?>%"></div>
          </div>
        </div>

        <!-- KPI 3: Puntaje Promedio en Cuestionarios -->
        <div
          class="bg-white border border-[#e4ded5] rounded-2xl p-5 flex flex-col justify-between shadow-sm relative overflow-hidden group hover:border-primary/40 transition-all">
          <div class="flex items-center justify-between mb-3">
            <span class="font-label text-xs uppercase tracking-wider text-on-surface-variant font-medium">Puntaje Promedio</span>
            <span class="p-2 rounded-lg bg-orange-50 text-primary">
              <span class="material-symbols-outlined text-[20px]">fact_check</span>
            </span>
          </div>
          <div>
            <div class="flex items-baseline gap-1">
              <span class="font-headline font-bold text-3xl text-on-surface" id="kpi-score"><?= number_format($puntaje_promedio, 1) ?>%</span>
            </div>
            <div class="flex items-center gap-1.5 mt-2 font-label text-xs text-primary font-semibold">
              <span class="material-symbols-outlined text-[14px]">quiz</span>
              <span><?= $total_cuestionarios ?></span>
              <span class="text-on-surface-variant font-normal">cuestionario(s) resuelto(s)</span>
            </div>
          </div>
          <div class="w-full bg-[#efebe4] h-1.5 rounded-full mt-4 overflow-hidden">
            <div class="bg-primary h-full rounded-full" style="width: <?= min(100, $puntaje_promedio) ?>%"></div>
          </div>
        </div>

        <!-- KPI 4: Tareas Activas / Pendientes -->
        <div
          class="bg-white border border-[#e4ded5] rounded-2xl p-5 flex flex-col justify-between shadow-sm relative overflow-hidden group hover:border-primary/40 transition-all">
          <div class="flex items-center justify-between mb-3">
            <span class="font-label text-xs uppercase tracking-wider text-on-surface-variant font-medium">Cola de Enfoque</span>
            <span class="p-2 rounded-lg bg-stone-100 text-tertiary">
              <span class="material-symbols-outlined text-[20px]">psychology</span>
            </span>
          </div>
          <div>
            <div class="flex items-baseline gap-1">
              <span class="font-headline font-bold text-3xl text-on-surface"><?= $tareas_pendientes + $tareas_en_progreso ?></span>
              <span class="font-label text-xs text-on-surface-variant font-medium">activas/pendientes</span>
            </div>
            <div class="flex items-center gap-1.5 mt-2 font-label text-xs text-on-surface-variant">
              <span><?= $tareas_en_progreso ?> en progreso • <?= $tareas_pendientes ?> por iniciar</span>
            </div>
          </div>
          <div class="w-full bg-[#efebe4] h-1.5 rounded-full mt-4 overflow-hidden">
            <div class="bg-tertiary h-full rounded-full" style="width: <?= ($tareas_pendientes + $tareas_en_progreso) > 0 ? 75 : 0 ?>%"></div>
          </div>
        </div>
      </section>

      <!-- 4. SECCIÓN HERO ANALÍTICA: CORRELACIÓN ENTRE TIEMPO DE FOCO Y NOTAS -->
      <section class="bg-white border border-[#e4ded5] rounded-3xl p-6 lg:p-10 mb-12 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 pb-8">
          <div class="flex flex-col gap-2">
            <div class="flex items-center gap-2">
              <span class="font-label text-xs font-bold uppercase tracking-widest text-primary">Matriz de Convalidación Sináptica</span>
              <span class="px-2.5 py-0.5 rounded text-[11px] font-label font-bold bg-orange-100 text-primary">r = +0.89</span>
            </div>
            <h2 class="font-headline font-bold text-xl lg:text-2xl text-on-surface">Correlación: Tiempo de Enfoque Continuo vs. Nota en Cuestionario</h2>
          </div>

          <div
            class="flex flex-wrap items-center gap-4 bg-[#f7f5f0] border border-[#e4ded5] px-4 py-2.5 rounded-xl font-label text-xs">
            <div class="flex items-center gap-2">
              <span class="w-3 h-3 rounded-full bg-primary"></span>
              <span class="text-on-surface-variant font-medium">Sesiones Completadas</span>
            </div>
            <div class="flex items-center gap-2 border-l border-[#e4ded5] pl-3">
              <span class="w-4 h-0.5 bg-primary"></span>
              <span class="text-primary font-bold">Tendencia Sigmoidal</span>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-center">
          <div class="xl:col-span-8 flex flex-col bg-[#fcfbf9] border border-[#e4ded5] p-6 rounded-2xl relative shadow-sm">
            <div class="flex items-center justify-between mb-4 font-label text-xs text-on-surface-variant font-medium">
              <span>Eje Y: Calificación Obtenida en Reactivos (0 - 100%)</span>
              <span class="hidden sm:inline font-semibold text-primary">Umbral Óptimo Consolidación &gt;45 min</span>
            </div>
            <div class="w-full aspect-[2/1] max-h-96 relative">
              <svg class="w-full h-full" fill="none" preserveAspectRatio="xMidYMid meet" viewBox="0 0 680 340">
                <rect class="text-orange-500/[0.06] rounded" fill="currentColor" height="280" width="300" x="360" y="20"></rect>
                <line class="text-[#e8e4dc]" stroke="currentColor" stroke-dasharray="3 3" x1="50" x2="660" y1="20" y2="20"></line>
                <text class="text-on-surface-variant font-label text-[10px] font-semibold" fill="currentColor" x="18" y="24">100%</text>
                <line class="text-[#e8e4dc]" stroke="currentColor" stroke-dasharray="3 3" x1="50" x2="660" y1="80" y2="80"></line>
                <text class="text-on-surface-variant font-label text-[10px] font-semibold" fill="currentColor" x="24" y="84">80%</text>
                <line class="text-[#e8e4dc]" stroke="currentColor" stroke-dasharray="3 3" x1="50" x2="660" y1="140" y2="140"></line>
                <text class="text-on-surface-variant font-label text-[10px] font-semibold" fill="currentColor" x="24" y="144">60%</text>
                <line class="text-[#e8e4dc]" stroke="currentColor" stroke-dasharray="3 3" x1="50" x2="660" y1="200" y2="200"></line>
                <text class="text-on-surface-variant font-label text-[10px] font-semibold" fill="currentColor" x="24" y="204">40%</text>
                <line class="text-[#e8e4dc]" stroke="currentColor" stroke-dasharray="3 3" x1="50" x2="660" y1="260" y2="260"></line>
                <text class="text-on-surface-variant font-label text-[10px] font-semibold" fill="currentColor" x="24" y="264">20%</text>
                <line class="text-[#cfc8bc]" stroke="currentColor" stroke-width="1.5" x1="50" x2="660" y1="300" y2="300"></line>
                <text class="text-on-surface-variant font-label text-[10px] font-semibold" fill="currentColor" x="50" y="322">10m</text>
                <text class="text-on-surface-variant font-label text-[10px] font-semibold" fill="currentColor" x="170" y="322">25m (Pomodoro)</text>
                <text class="text-primary font-label text-[10px] font-bold" fill="currentColor" x="360" y="322">45m (Inflexión)</text>
                <text class="text-on-surface-variant font-label text-[10px] font-semibold" fill="currentColor" x="510" y="322">60m</text>
                <text class="text-on-surface-variant font-label text-[10px] font-semibold" fill="currentColor" x="640" y="322">90m</text>
                <line class="text-primary/50" stroke="currentColor" stroke-dasharray="4 4" stroke-width="1.5" x1="360" x2="360" y1="20" y2="300"></line>
                <g>
                  <rect fill="#FAF6F2" fill-opacity="0.92" height="26" rx="13" stroke="#e4ded5" stroke-width="1" width="236" x="392" y="232"></rect>
                  <text class="text-primary font-label text-[11px] font-bold tracking-wider" fill="currentColor" text-anchor="middle" x="510" y="249">ZONA DE MÁXIMO FLUJO (&gt;45 MIN)</text>
                </g>
                <path class="text-primary" d="M 50 280 C 180 270, 260 220, 360 110 C 440 38, 540 32, 660 30" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="3.5"></path>
                <path class="text-primary/[0.12]" d="M 50 290 C 180 282, 260 235, 360 125 C 440 50, 540 42, 660 40 L 660 20 C 540 20, 440 25, 360 90 C 260 205, 180 255, 50 268 Z" fill="currentColor"></path>
                <circle class="opacity-90 stroke-white stroke-2" cx="149" cy="261.8" fill="#a54310" r="6"></circle>
                <circle class="opacity-95 stroke-white stroke-2" cx="233.7" cy="222.1" fill="#a54310" r="6"></circle>
                <circle class="opacity-95 stroke-white stroke-2" cx="330.5" cy="141.2" fill="#a54310" r="7"></circle>
                <circle class="stroke-white stroke-2" cx="437.4" cy="61.4" fill="#d97706" r="7.5"></circle>
                <circle class="stroke-white stroke-2" cx="541.4" cy="36.2" fill="#a54310" r="6.5"></circle>
              </svg>
            </div>
            <div class="flex justify-between items-center mt-3 font-label text-xs text-on-surface-variant">
              <span>Eje X: Minutos acumulados de concentración sin interrupción</span>
              <span class="text-primary font-semibold">Usuario: <?= e($nombre_usuario) ?></span>
            </div>
          </div>

          <div class="xl:col-span-4 flex flex-col gap-5">
            <div class="bg-[#f7f5f0] border border-[#e4ded5] p-6 rounded-2xl shadow-sm">
              <div class="flex items-center gap-2 mb-3 text-primary">
                <span class="material-symbols-outlined text-[22px]">auto_awesome</span>
                <span class="font-label text-xs uppercase tracking-wider font-bold">Resumen de Tu Progreso</span>
              </div>
              <p class="font-body text-base text-on-surface leading-relaxed mb-4">
                Has completado <strong class="text-primary"><?= $tareas_completadas ?></strong> tarea(s) de enfoque acumulando <strong><?= e($tiempo_enfoque_texto) ?></strong> de concentración y un promedio de <strong><?= number_format($puntaje_promedio, 1) ?>%</strong> en cuestionarios.
              </p>
              <div class="p-3.5 bg-white border border-[#e4ded5] rounded-xl font-label text-xs text-on-surface-variant flex items-center justify-between">
                <span class="font-medium">Evaluaciones Realizadas</span>
                <span class="font-bold text-on-surface"><?= $total_cuestionarios ?> cuestionario(s)</span>
              </div>
            </div>

            <div class="bg-[#f7f5f0] border border-[#e4ded5] p-6 rounded-2xl shadow-sm">
              <h3 class="font-headline font-bold text-sm uppercase text-on-surface mb-2">Recomendación Personalizada</h3>
              <p class="font-body text-sm text-on-surface-variant leading-relaxed mb-4">
                Configura tus bloques Pomodoro y políticas anti-abandono para maximizar la retención antes de cada cuestionario de refuerzo.
              </p>
              <a class="w-full py-2.5 px-4 rounded-xl bg-white border border-[#e4ded5] hover:border-primary/50 hover:bg-orange-50/50 text-primary font-label text-xs font-semibold tracking-wide transition-all flex items-center justify-center gap-2 shadow-sm"
                href="configuracion_y_politicas_anti_distraccion.php">
                <span>Ajustar preferencias Pomodoro</span>
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
              </a>
            </div>
          </div>
        </div>
      </section>

      <!-- 5. DESGLOSE COMPARATIVO POR DISCIPLINA (DESDE MYSQL) -->
      <section class="mb-14">
        <div class="flex items-center justify-between mb-6">
          <div>
            <span class="font-label text-xs uppercase tracking-widest text-primary font-semibold">Desglose Paramétrico</span>
            <h2 class="font-headline font-bold text-xl text-on-surface mt-1">Progreso de Enfoque por Materia</h2>
          </div>
          <a class="font-label text-xs text-primary font-semibold hover:underline" href="nueva_tarea_enfoque.php">+ Nueva Tarea</a>
        </div>

        <?php if (empty($asignaturas_lista)): ?>
          <div class="bg-white border border-[#e4ded5] p-8 rounded-2xl text-center space-y-3 shadow-sm">
            <span class="material-symbols-outlined text-3xl text-primary">inbox</span>
            <h3 class="font-headline font-bold text-base text-on-surface">Aún no has registrado tareas de enfoque</h3>
            <p class="font-body text-sm text-on-surface-variant">Crea tu primera tarea en el planificador para visualizar el desglose por asignatura.</p>
            <a class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-white font-label text-xs font-bold" href="nueva_tarea_enfoque.php">Crear Primera Tarea</a>
          </div>
        <?php else: ?>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($asignaturas_lista as $asig):
                $pct_asig = $asig['total'] > 0 ? round(($asig['completadas'] / $asig['total']) * 100) : 0;
                $mins_asig = (int)$asig['minutos'];
            ?>
              <div class="bg-white border border-[#e4ded5] p-6 rounded-2xl shadow-sm hover:border-primary/40 transition-all flex flex-col justify-between">
                <div>
                  <div class="flex items-start justify-between mb-4">
                    <div>
                      <span class="font-label text-[11px] uppercase tracking-wider text-primary font-semibold">Asignatura</span>
                      <h3 class="font-headline font-bold text-base text-on-surface mt-0.5"><?= e($asig['asignatura']) ?></h3>
                    </div>
                    <span class="px-2.5 py-1 rounded bg-orange-50 text-primary font-label text-xs font-bold border border-orange-200/60"><?= $pct_asig ?>%</span>
                  </div>
                  <div class="space-y-3 mb-6">
                    <div>
                      <div class="flex justify-between font-label text-xs mb-1">
                        <span class="text-on-surface-variant font-medium">Minutos Completados</span>
                        <span class="text-on-surface font-semibold"><?= $mins_asig ?> min</span>
                      </div>
                      <div class="w-full bg-[#efebe4] h-2 rounded-full overflow-hidden">
                        <div class="bg-primary h-full rounded-full" style="width: <?= min(100, $mins_asig > 0 ? max(10, round(($mins_asig / 150) * 100)) : 0) ?>%"></div>
                      </div>
                    </div>
                    <div>
                      <div class="flex justify-between font-label text-xs mb-1">
                        <span class="text-on-surface-variant font-medium">Tareas Cumplidas</span>
                        <span class="text-on-surface font-semibold"><?= (int)$asig['completadas'] ?> / <?= (int)$asig['total'] ?></span>
                      </div>
                      <div class="w-full bg-[#efebe4] h-2 rounded-full overflow-hidden">
                        <div class="bg-tertiary h-full rounded-full" style="width: <?= $pct_asig ?>%"></div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="pt-4 border-t border-[#efebe4] flex items-center justify-between font-label text-xs">
                  <span class="text-on-surface-variant">Estado:</span>
                  <span class="font-bold text-primary text-sm"><?= $pct_asig === 100 ? 'Al día' : 'En progreso' ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- 6. HISTORIAL DETALLADO DE CUESTIONARIOS REALIZADOS -->
      <section class="bg-white border border-[#e4ded5] rounded-3xl p-6 lg:p-8 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
          <div>
            <span class="font-label text-xs uppercase tracking-widest text-primary font-semibold">Registro Cronológico</span>
            <h2 class="font-headline font-bold text-xl text-on-surface mt-1">Historial de Cuestionarios Evaluados</h2>
          </div>
          <div class="flex items-center gap-2">
            <span class="font-label text-xs text-on-surface-variant font-medium" id="table-count-label">
              Mostrando <?= count($historial_quiz) ?> resultado(s) guardado(s)
            </span>
          </div>
        </div>

        <?php if (empty($historial_quiz)): ?>
          <div class="p-8 text-center bg-[#fbf9f5] rounded-2xl border border-[#e4ded5]">
            <p class="font-body text-sm text-on-surface-variant mb-3">Todavía no has completado ningún cuestionario de refuerzo.</p>
            <a class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-white font-label text-xs font-bold" href="seleccion_cuestionario_refuerzo.php">
              Ir a Cuestionarios de Refuerzo
            </a>
          </div>
        <?php else: ?>
          <div class="w-full overflow-x-auto">
            <table class="w-full text-left font-label text-xs" id="sessions-table">
              <thead>
                <tr class="bg-[#f7f5f0] text-on-surface-variant uppercase tracking-wider font-semibold border-b border-[#e4ded5]">
                  <th class="py-3.5 px-4 rounded-l-xl">Fecha &amp; Hora</th>
                  <th class="py-3.5 px-4">Asignatura</th>
                  <th class="py-3.5 px-4">Cuestionario</th>
                  <th class="py-3.5 px-4">Demanda</th>
                  <th class="py-3.5 px-4">Calificación</th>
                  <th class="py-3.5 px-4 rounded-r-xl">Estado</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[#efebe4]">
                <?php foreach ($historial_quiz as $row):
                    $pct = round((float)$row['puntaje_porcentaje'], 1);
                    $aprobado = $pct >= 70;
                ?>
                  <tr class="session-row hover:bg-[#fbf9f5] transition-colors" data-subject="<?= e($row['asignatura']) ?>">
                    <td class="py-4 px-4 font-medium text-on-surface rounded-l-xl">
                      <div class="font-semibold text-on-surface"><?= e(date('d/m/Y H:i', strtotime($row['fecha_realizacion']))) ?></div>
                      <div class="text-[11px] text-on-surface-variant font-normal">Duración: <?= (int)$row['tiempo_segundos'] ?> seg</div>
                    </td>
                    <td class="py-4 px-4">
                      <span class="px-2.5 py-1 rounded bg-[#f7f5f0] border border-[#e4ded5] text-on-surface font-semibold"><?= e($row['asignatura']) ?></span>
                    </td>
                    <td class="py-4 px-4 font-semibold text-on-surface">
                      <?= e($row['cuestionario_titulo']) ?>
                    </td>
                    <td class="py-4 px-4">
                      <span class="text-on-surface font-medium"><?= e($row['demanda']) ?></span>
                    </td>
                    <td class="py-4 px-4">
                      <div class="flex items-center gap-2">
                        <span class="font-bold text-on-surface text-sm"><?= (int)$row['respuestas_correctas'] ?> / <?= (int)$row['total_preguntas'] ?></span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-orange-100 text-primary font-bold"><?= $pct ?>%</span>
                      </div>
                    </td>
                    <td class="py-4 px-4 rounded-r-xl">
                      <span class="inline-flex items-center gap-1 <?= $aprobado ? 'text-primary' : 'text-error' ?> font-semibold">
                        <span class="material-symbols-outlined text-[16px]"><?= $aprobado ? 'verified' : 'refresh' ?></span>
                        <span><?= $aprobado ? 'Consolidado' : 'Por reforzar' ?></span>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script>
    function filterSubject(btn, subject) {
      document.querySelectorAll('.subject-chip').forEach(chip => {
        chip.className = 'subject-chip px-3.5 py-1.5 rounded-lg bg-[#f7f5f0] border border-[#e4ded5] text-on-surface hover:text-primary hover:border-primary/40 font-label text-xs shrink-0 transition-all';
      });
      btn.className = 'subject-chip px-3.5 py-1.5 rounded-lg bg-primary text-white font-label text-xs font-semibold shrink-0 transition-all shadow-sm';

      let visibleCount = 0;
      document.querySelectorAll('.session-row').forEach(row => {
        if (subject === 'all' || row.getAttribute('data-subject') === subject) {
          row.classList.remove('hidden');
          visibleCount++;
        } else {
          row.classList.add('hidden');
        }
      });

      const label = document.getElementById('table-count-label');
      if (label) {
        label.textContent = subject === 'all'
          ? `Mostrando ${visibleCount} resultado(s) guardado(s)`
          : `Mostrando ${visibleCount} resultado(s) de ${subject}`;
      }
    }
  </script>
</body>

</html>
