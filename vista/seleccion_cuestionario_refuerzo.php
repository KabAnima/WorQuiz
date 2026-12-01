<?php
/**
 * Módulo Selección de Cuestionario de Refuerzo (seleccion_cuestionario_refuerzo.php).
 * Lista dinámicamente los cuestionarios disponibles desde MySQL (tabla cuestionarios),
 * junto con su número de preguntas y el último puntaje obtenido por el usuario.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

// Proteger vista interna
verificar_sesion();

$usuario_id     = (int)$_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Estudiante';

// Consultar todos los cuestionarios con su conteo de preguntas y último resultado del usuario
$sql = "SELECT
            c.id,
            c.codigo,
            c.titulo,
            c.asignatura,
            c.descripcion,
            c.demanda,
            c.nivel_dificultad,
            c.tiempo_estimado_min,
            c.xp_recompensa,
            c.segmento,
            c.destacado,
            COUNT(p.id) AS total_preguntas,
            (
                SELECT r.puntaje_porcentaje
                FROM resultados_cuestionarios r
                WHERE r.cuestionario_id = c.id AND r.usuario_id = ?
                ORDER BY r.fecha_realizacion DESC
                LIMIT 1
            ) AS ultimo_puntaje,
            (
                SELECT COUNT(*)
                FROM resultados_cuestionarios r2
                WHERE r2.cuestionario_id = c.id AND r2.usuario_id = ?
            ) AS veces_resuelto
        FROM cuestionarios c
        LEFT JOIN preguntas p ON p.cuestionario_id = c.id
        GROUP BY c.id
        ORDER BY c.destacado DESC, c.id ASC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("ii", $usuario_id, $usuario_id);
$stmt->execute();
$cuestionarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Separar el cuestionario destacado para el banner principal
$destacado = $cuestionarios[0] ?? null;

// Obtener asignaturas únicas para el filtro y contar segmentos
$asignaturas_unicas = [];
$conteo_segmentos = ['all' => count($cuestionarios), 'pending' => 0, 'spaced' => 0, 'done' => 0];
foreach ($cuestionarios as $c) {
    if (!in_array($c['asignatura'], $asignaturas_unicas, true)) {
        $asignaturas_unicas[] = $c['asignatura'];
    }
    $seg = ((int)$c['veces_resuelto'] > 0) ? 'done' : $c['segmento'];
    if (isset($conteo_segmentos[$seg])) {
        $conteo_segmentos[$seg]++;
    }
}

// Consultar promedio global del usuario para la barra lateral
$stmt_prom = $conexion->prepare("SELECT COUNT(*) AS total, COALESCE(AVG(puntaje_porcentaje), 0) AS promedio FROM resultados_cuestionarios WHERE usuario_id = ?");
$stmt_prom->bind_param("i", $usuario_id);
$stmt_prom->execute();
$res_prom = $stmt_prom->get_result()->fetch_assoc();
$stmt_prom->close();
$total_resueltos  = (int)($res_prom['total'] ?? 0);
$promedio_usuario = round((float)($res_prom['promedio'] ?? 0), 1);
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>WORQUIZ — Selección de Cuestionario de Refuerzo</title>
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
            "surface-container": "#f8f6f2",
            "surface-container-low": "#ffffff",
            "surface-container-lowest": "#ffffff",
            "surface-container-high": "#f0ebe3",
            "surface-container-highest": "#e8e2d8",
            background: "#fbf9f5",
            "on-surface": "#12131b",
            "on-surface-variant": "#64667a",
            outline: "#8a857e",
            "outline-variant": "#e8e3dc",
            "border-subtle": "#e8e3dc",
            primary: "#a54310",
            "primary-container": "#a54310",
            "on-primary": "#ffffff",
            "on-primary-container": "#ffffff",
            tertiary: "#964f19",
            "tertiary-container": "#faede6",
            "on-tertiary-container": "#311300",
            secondary: "#555770",
            "secondary-container": "#e8e3dc",
            error: "#ba1a1a",
            "error-container": "#ffdad6",
            "on-error-container": "#410002"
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
  <?php $pagina_activa = 'cuestionarios'; include __DIR__ . '/includes/header.php'; ?>

  <main class="w-full pt-20 bg-[#fbf9f5] flex-grow">
    <div class="w-full max-w-7xl mx-auto px-6 lg:px-12 py-10 space-y-10">
      <!-- Banner Superior de Ventana Sináptica -->
      <div
        class="relative overflow-hidden rounded-xl bg-[#ffffff] border border-[#e8e3dc] p-5 md:p-6 shadow-[0_2px_12px_rgba(0,0,0,0.03)]">
        <div class="absolute top-0 left-0 w-2 h-full bg-gradient-to-b from-[#a54310] to-[#c85a17]"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4 pl-2">
          <div class="flex items-start md:items-center gap-4">
            <div
              class="w-12 h-12 rounded-lg bg-[#faede6] border border-[#f3d3c2] flex items-center justify-center shrink-0 text-[#a54310]">
              <span class="material-symbols-outlined text-2xl" style="font-variation-settings: 'FILL' 1;">neurology</span>
            </div>
            <div>
              <div class="flex items-center gap-2">
                <span class="inline-block w-2.5 h-2.5 rounded-full bg-[#a54310] animate-ping"></span>
                <span class="font-label text-xs uppercase tracking-widest text-[#a54310] font-bold">Ventana Sináptica Óptima</span>
              </div>
              <p class="font-body text-base text-[#12131b] mt-0.5">
                Banco de cuestionarios conectado a MySQL • <span class="font-bold text-[#a54310]"><?= count($cuestionarios) ?> evaluaciones disponibles</span>.
              </p>
            </div>
          </div>
          <div class="flex items-center gap-4 shrink-0 self-end md:self-center">
            <div class="text-right hidden sm:block">
              <span class="block font-label text-[11px] uppercase tracking-wider text-[#64667a]">Límite Dorado</span>
              <span class="font-headline font-bold text-lg text-[#a54310] tracking-tight" id="synapticCountdown">06:42 min</span>
            </div>
            <div
              class="w-11 h-11 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] flex items-center justify-center text-[#a54310]">
              <span class="material-symbols-outlined text-xl">timer</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Cabecera de Página -->
      <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-3">
          <span
            class="font-label text-xs uppercase px-3 py-1 rounded bg-[#faede6] border border-[#f3d3c2] text-[#a54310] font-semibold tracking-wider">
            RF-M04-03 • Control Metacognitivo
          </span>
          <span
            class="font-label text-xs uppercase px-3 py-1 rounded bg-[#ffffff] border border-[#e8e3dc] text-[#64667a] font-medium tracking-wider">
            Reconexión Sináptica Post-Pausa
          </span>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-baseline">
          <div class="lg:col-span-8">
            <h1 class="font-headline font-bold text-3xl sm:text-4xl lg:text-5xl text-[#12131b] tracking-tight leading-tight">
              Selección de Cuestionario de Refuerzo
            </h1>
            <p class="font-body text-base sm:text-lg text-[#494a5a] mt-4 leading-relaxed max-w-3xl">
              Reactiva tu memoria a largo plazo tras la pausa activa. Elige un cuestionario disponible para responder sus preguntas y guardar tu puntaje en MySQL.
            </p>
          </div>
          <div class="lg:col-span-4 flex lg:justify-end">
            <div class="p-4 rounded-xl bg-[#ffffff] border border-[#e8e3dc] shadow-sm flex items-center gap-4">
              <div
                class="w-10 h-10 rounded-full bg-[#faede6] border border-[#f3d3c2] flex items-center justify-center text-[#a54310]">
                <span class="material-symbols-outlined text-xl">psychology_alt</span>
              </div>
              <div>
                <span class="block font-label text-[11px] uppercase tracking-wider text-[#64667a]">Tu Promedio</span>
                <span class="font-label text-sm font-semibold text-[#12131b]"><?= number_format($promedio_usuario, 1) ?>% (<?= $total_resueltos ?> test)</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <?php if ($destacado): ?>
      <!-- Tarjeta Principal Destacada -->
      <div
        class="relative rounded-2xl bg-[#ffffff] border border-[#e8e3dc] border-l-4 border-l-[#a54310] overflow-hidden shadow-[0_4px_20px_rgba(0,0,0,0.04)]">
        <div
          class="absolute inset-0 bg-gradient-to-r from-[#faede6]/30 via-transparent to-transparent pointer-events-none">
        </div>
        <div class="relative z-10 grid grid-cols-1 xl:grid-cols-12 gap-8 p-6 sm:p-8 lg:p-10">
          <div class="xl:col-span-8 flex flex-col justify-between space-y-6">
            <div class="space-y-4">
              <div class="flex flex-wrap items-center gap-2">
                <span
                  class="px-2.5 py-1 rounded bg-[#a54310] text-[#ffffff] font-label text-[11px] font-bold uppercase tracking-wider">
                  Cuestionario Recomendado
                </span>
                <span
                  class="px-2.5 py-1 rounded bg-[#ffdad6] text-[#ba1a1a] border border-[#ffb4ab] font-label text-[11px] font-semibold uppercase tracking-wider flex items-center gap-1">
                  <span class="w-1.5 h-1.5 rounded-full bg-[#ba1a1a]"></span> <?= e($destacado['demanda']) ?> Demanda
                </span>
                <span class="font-label text-xs text-[#64667a] tracking-wide">
                  <?= e($destacado['asignatura']) ?> • <?= e($destacado['codigo']) ?>
                </span>
              </div>
              <h2 class="font-headline font-bold text-2xl sm:text-3xl text-[#a54310] tracking-tight leading-tight">
                <?= e($destacado['titulo']) ?>
              </h2>
              <p class="font-body text-base text-[#494a5a] max-w-2xl leading-relaxed">
                <?= e($destacado['descripcion']) ?>
              </p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-2">
              <div class="p-3.5 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc]">
                <span class="font-label text-xs uppercase tracking-wider text-[#64667a] block font-semibold">Volumen</span>
                <div class="flex items-baseline gap-1 mt-1">
                  <span class="font-headline font-bold text-xl text-[#12131b]"><?= (int)$destacado['total_preguntas'] ?></span>
                  <span class="font-label text-xs text-[#64667a]">preguntas</span>
                </div>
              </div>
              <div class="p-3.5 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc]">
                <span class="font-label text-xs uppercase tracking-wider text-[#64667a] block font-semibold">Tiempo Estimado</span>
                <div class="flex items-baseline gap-1 mt-1">
                  <span class="font-headline font-bold text-xl text-[#12131b]">~<?= (int)$destacado['tiempo_estimado_min'] ?></span>
                  <span class="font-label text-xs text-[#64667a]">minutos</span>
                </div>
              </div>
              <div class="col-span-2 sm:col-span-1 p-3.5 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc]">
                <span class="font-label text-xs uppercase tracking-wider text-[#64667a] block font-semibold">Último Puntaje</span>
                <div class="flex items-baseline gap-1 mt-1">
                  <span class="font-headline font-bold text-xl text-[#a54310]">
                    <?= $destacado['ultimo_puntaje'] !== null ? round((float)$destacado['ultimo_puntaje'], 1) . '%' : 'Sin intentos' ?>
                  </span>
                </div>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 pt-2">
              <a class="px-6 py-3.5 rounded-xl bg-[#a54310] hover:bg-[#8d3609] text-white font-label text-sm font-bold tracking-wide flex items-center gap-3 shadow-md hover:shadow-lg active:scale-95 transition-all"
                href="cuestionario_refuerzo.php?id=<?= (int)$destacado['id'] ?>">
                <span>Comenzar Cuestionario Ahora</span>
                <span class="material-symbols-outlined text-lg">arrow_forward</span>
              </a>
              <button
                class="px-5 py-3.5 rounded-xl bg-[#ffffff] border border-[#e8e3dc] text-[#12131b] hover:bg-[#f0ebe3] hover:text-[#a54310] font-label text-sm font-semibold tracking-wide transition-all flex items-center gap-2 shadow-sm"
                onclick="togglePedagogicalDetails()" type="button">
                <span class="material-symbols-outlined text-lg text-[#a54310]">info</span>
                <span>Ver detalles pedagógicos</span>
              </button>
            </div>

            <div class="hidden p-4 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] text-xs font-body text-[#494a5a] leading-relaxed"
              id="pedagogical-details">
              <strong class="font-label text-[#a54310] uppercase block mb-1">Criterio de Spaced Repetition:</strong>
              Este cuestionario evalúa recuperación activa inmediata para consolidar los conceptos en memoria a largo plazo y registra tu puntuación en la tabla <code>resultados_cuestionarios</code>.
            </div>
          </div>

          <!-- Gráfica SVG Curva del Olvido -->
          <div
            class="xl:col-span-4 flex flex-col justify-between rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] p-6 space-y-4">
            <div class="flex items-center justify-between">
              <span class="font-label text-xs font-semibold uppercase tracking-wider text-[#12131b]">Curva de Olvido Prevista</span>
              <span
                class="font-label text-[11px] px-2 py-0.5 rounded bg-[#faede6] border border-[#f3d3c2] text-[#a54310] font-semibold">Intervención Activa</span>
            </div>
            <div class="w-full flex items-center justify-center py-2">
              <svg aria-label="Curva de Retención" class="w-full h-28 overflow-visible" viewBox="0 0 240 120">
                <line class="text-[#e8e3dc]" stroke="currentColor" stroke-dasharray="2,2" stroke-width="1" x1="0" x2="240" y1="20" y2="20"></line>
                <line class="text-[#e8e3dc]" stroke="currentColor" stroke-dasharray="2,2" stroke-width="1" x1="0" x2="240" y1="60" y2="60"></line>
                <line class="text-[#e8e3dc]" stroke="currentColor" stroke-dasharray="2,2" stroke-width="1" x1="0" x2="240" y1="100" y2="100"></line>
                <path class="text-[#8a857e]" d="M 10 20 Q 70 85 230 110" fill="none" stroke="currentColor" stroke-dasharray="4,4" stroke-width="2"></path>
                <path class="text-[#a54310]" d="M 10 20 Q 60 40 70 20 Q 140 25 230 35" fill="none" stroke="currentColor" stroke-width="3"></path>
                <circle class="animate-pulse" cx="70" cy="20" fill="#a54310" r="5"></circle>
                <text fill="#a54310" font-family="Chivo" font-size="9" font-weight="bold" x="78" y="16">AHORA</text>
              </svg>
            </div>
            <div class="space-y-1.5 pt-2">
              <div class="flex justify-between items-center text-xs font-label">
                <span class="text-[#64667a]">Retención sin respuesta</span>
                <span class="text-[#ba1a1a] font-semibold">34% a las 4h</span>
              </div>
              <div class="flex justify-between items-center text-xs font-label">
                <span class="text-[#64667a]">Retención con WORQUIZ</span>
                <span class="text-[#a54310] font-bold">92% estable (48h)</span>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Barra de Búsqueda, Filtros y Pestañas -->
      <div class="space-y-4">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
          <div class="relative flex-1 flex items-center">
            <span
              class="material-symbols-outlined absolute left-4 text-[#8a857e] text-xl pointer-events-none">search</span>
            <input
              class="w-full pl-12 pr-4 py-3 rounded-xl bg-[#ffffff] text-[#12131b] border border-[#e8e3dc] font-label text-sm placeholder:text-[#8a857e] focus:outline-none focus:border-[#a54310] shadow-sm transition-all"
              id="quiz-search" oninput="applyFilters()"
              placeholder="Buscar cuestionario por título, asignatura o código..." type="text" />
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex items-center min-w-[210px]">
              <select
                class="no-native-arrow w-full pl-4 pr-10 py-3 rounded-xl bg-[#ffffff] text-[#12131b] border border-[#e8e3dc] font-label text-xs uppercase tracking-wider font-semibold cursor-pointer focus:outline-none focus:border-[#a54310] hover:bg-[#f8f6f2] shadow-sm transition-all truncate"
                id="filter-subject" onchange="applyFilters()">
                <option value="all">Asignatura: Todas</option>
                <?php foreach ($asignaturas_unicas as $asig): ?>
                  <option value="<?= e($asig) ?>"><?= e($asig) ?></option>
                <?php endforeach; ?>
              </select>
              <span
                class="material-symbols-outlined absolute right-3 text-[#8a857e] text-lg pointer-events-none">expand_more</span>
            </div>
            <div class="relative flex items-center min-w-[200px]">
              <select
                class="no-native-arrow w-full pl-4 pr-10 py-3 rounded-xl bg-[#ffffff] text-[#12131b] border border-[#e8e3dc] font-label text-xs uppercase tracking-wider font-semibold cursor-pointer focus:outline-none focus:border-[#a54310] hover:bg-[#f8f6f2] shadow-sm transition-all truncate"
                id="filter-load" onchange="applyFilters()">
                <option value="all">Demanda: Todas</option>
                <option value="Alta">Alta Demanda</option>
                <option value="Media">Media Demanda</option>
                <option value="Baja">Baja Demanda</option>
              </select>
              <span
                class="material-symbols-outlined absolute right-3 text-[#8a857e] text-lg pointer-events-none">expand_more</span>
            </div>
          </div>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto pb-2" id="segment-tabs">
          <button
            class="seg-tab px-4 py-2 rounded-lg bg-[#a54310] text-[#ffffff] font-label text-xs font-bold whitespace-nowrap shadow-sm flex items-center gap-1.5"
            onclick="selectSegment(this, 'all')" type="button">
            Todos los Cuestionarios (<?= $conteo_segmentos['all'] ?>)
          </button>
          <button
            class="seg-tab px-4 py-2 rounded-lg bg-[#ffffff] border border-[#e8e3dc] text-[#64667a] hover:text-[#12131b] hover:bg-[#f0ebe3] font-label text-xs font-medium whitespace-nowrap transition-all flex items-center gap-1.5 shadow-sm"
            onclick="selectSegment(this, 'pending')" type="button">
            <span class="w-1.5 h-1.5 rounded-full bg-[#a54310]"></span>
            <span>Pendientes (<?= $conteo_segmentos['pending'] ?>)</span>
          </button>
          <button
            class="seg-tab px-4 py-2 rounded-lg bg-[#ffffff] border border-[#e8e3dc] text-[#64667a] hover:text-[#12131b] hover:bg-[#f0ebe3] font-label text-xs font-medium whitespace-nowrap transition-all flex items-center gap-1.5 shadow-sm"
            onclick="selectSegment(this, 'done')" type="button">
            Completados por Ti (<?= $conteo_segmentos['done'] ?>)
          </button>
        </div>
      </div>

      <!-- Cuadrícula de Cuestionarios + Barra Lateral de Telemetría -->
      <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
        <div class="xl:col-span-8 grid grid-cols-1 md:grid-cols-2 gap-6" id="quizzes-grid">
          <?php foreach ($cuestionarios as $q):
              $ya_resuelto = ((int)$q['veces_resuelto']) > 0;
              $seg_card = $ya_resuelto ? 'done' : $q['segmento'];
              $ultimo_pct = $q['ultimo_puntaje'] !== null ? round((float)$q['ultimo_puntaje'], 1) : null;
          ?>
            <div
              class="quiz-card rounded-xl bg-[#ffffff] border border-[#e8e3dc] p-6 flex flex-col justify-between hover:border-[#a54310]/50 hover:shadow-md transition-all group"
              data-load="<?= e($q['demanda']) ?>" data-segment="<?= e($seg_card) ?>" data-subject="<?= e($q['asignatura']) ?>">
              <div class="space-y-4">
                <div class="flex items-center justify-between">
                  <span
                    class="font-label text-[11px] uppercase tracking-wider px-2.5 py-0.5 rounded bg-[#f8f6f2] border border-[#e8e3dc] text-[#a54310] font-bold">
                    <?= e($q['asignatura']) ?>
                  </span>
                  <?php if ($ya_resuelto): ?>
                    <span class="font-label text-[11px] text-[#a54310] flex items-center gap-1 font-semibold">
                      <span class="material-symbols-outlined text-sm">verified</span>
                      Último: <?= $ultimo_pct ?>%
                    </span>
                  <?php else: ?>
                    <span class="font-label text-[11px] text-[#64667a] flex items-center gap-1 font-medium">
                      <span class="material-symbols-outlined text-sm text-[#a54310]">schedule</span>
                      <?= e($q['codigo']) ?>
                    </span>
                  <?php endif; ?>
                </div>
                <div class="space-y-2">
                  <h3
                    class="font-headline font-bold text-lg text-[#12131b] group-hover:text-[#a54310] transition-colors leading-tight">
                    <?= e($q['titulo']) ?>
                  </h3>
                  <p class="font-body text-sm text-[#494a5a] line-clamp-2 leading-relaxed">
                    <?= e($q['descripcion']) ?>
                  </p>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-2 text-xs font-label text-[#64667a]">
                  <div class="p-2.5 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc]">
                    <span class="block text-[10px] uppercase text-[#8a857e] font-semibold">Preguntas</span>
                    <span class="font-semibold text-[#12131b]"><?= (int)$q['total_preguntas'] ?> reactivos</span>
                  </div>
                  <div class="p-2.5 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc]">
                    <span class="block text-[10px] uppercase text-[#8a857e] font-semibold">Dificultad</span>
                    <span class="font-semibold text-[#a54310]"><?= e($q['nivel_dificultad']) ?></span>
                  </div>
                </div>
              </div>
              <div class="pt-6 mt-4 flex items-center justify-between border-t border-[#f0ebe3]">
                <div class="flex items-center gap-1.5 font-label text-xs font-bold text-[#a54310]">
                  <span class="material-symbols-outlined text-base">military_tech</span>
                  <span>+<?= (int)$q['xp_recompensa'] ?> XP Maestría</span>
                </div>
                <a class="px-4 py-2.5 rounded-lg bg-[#ffffff] border border-[#e8e3dc] hover:bg-[#a54310] hover:text-[#ffffff] text-[#12131b] font-label text-xs font-bold tracking-wide transition-all flex items-center gap-1.5 shadow-sm"
                  href="cuestionario_refuerzo.php?id=<?= (int)$q['id'] ?>">
                  <span><?= $ya_resuelto ? 'Reintentar' : 'Iniciar Refuerzo' ?></span>
                  <span class="material-symbols-outlined text-sm">play_arrow</span>
                </a>
              </div>
            </div>
          <?php endforeach; ?>

          <!-- Estado vacío al filtrar sin coincidencias -->
          <div class="hidden md:col-span-2 rounded-xl bg-[#ffffff] border border-[#e8e3dc] p-10 text-center space-y-3"
            id="empty-quizzes-state">
            <span class="material-symbols-outlined text-3xl text-[#8a857e]">search_off</span>
            <p class="font-headline font-bold text-base text-[#12131b]">No hay cuestionarios con esos filtros</p>
            <p class="font-body text-xs text-[#64667a]">Prueba limpiando la búsqueda o cambiando la asignatura y demanda.</p>
            <button
              class="px-4 py-2 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] hover:border-[#a54310] text-xs font-label font-semibold text-[#a54310] transition-colors"
              onclick="resetQuizFilters()" type="button">
              Restablecer filtros
            </button>
          </div>
        </div>

        <!-- Barra Lateral de Telemetría -->
        <aside class="xl:col-span-4 space-y-6">
          <div class="rounded-xl bg-[#ffffff] border border-[#e8e3dc] p-6 space-y-5 shadow-sm">
            <div class="flex items-center gap-3">
              <div
                class="w-10 h-10 rounded-lg bg-[#faede6] border border-[#f3d3c2] flex items-center justify-center text-[#a54310] shrink-0">
                <span class="material-symbols-outlined text-2xl">monitoring</span>
              </div>
              <div>
                <h4 class="font-label text-xs uppercase tracking-wider font-bold text-[#12131b]">Tu Desempeño Global</h4>
                <span class="font-body text-xs text-[#64667a]">Consultado desde MySQL</span>
              </div>
            </div>
            <div class="p-4 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] space-y-4">
              <div>
                <div class="flex justify-between items-center text-xs font-label mb-1.5">
                  <span class="text-[#12131b] font-semibold">Puntaje Promedio Actual</span>
                  <span class="text-[#a54310] font-bold"><?= number_format($promedio_usuario, 1) ?>%</span>
                </div>
                <div class="w-full h-2 bg-[#e8e2d8] rounded-full overflow-hidden">
                  <div class="h-full bg-gradient-to-r from-[#c85a17] to-[#a54310] rounded-full" style="width: <?= min(100, $promedio_usuario) ?>%;"></div>
                </div>
              </div>
              <p class="font-body text-[13px] text-[#494a5a] leading-relaxed pt-1">
                Has completado <strong class="text-[#12131b]"><?= $total_resueltos ?></strong> cuestionario(s) de refuerzo. Cada evaluación guarda tu calificación en <code>resultados_cuestionarios</code>.
              </p>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script>
    let currentSegment = 'all';

    function togglePedagogicalDetails() {
      document.getElementById('pedagogical-details').classList.toggle('hidden');
    }

    function selectSegment(btn, seg) {
      currentSegment = seg;
      document.querySelectorAll('.seg-tab').forEach(t => {
        t.className = 'seg-tab px-4 py-2 rounded-lg bg-[#ffffff] border border-[#e8e3dc] text-[#64667a] hover:text-[#12131b] hover:bg-[#f0ebe3] font-label text-xs font-medium whitespace-nowrap transition-all flex items-center gap-1.5 shadow-sm';
      });
      btn.className = 'seg-tab px-4 py-2 rounded-lg bg-[#a54310] text-[#ffffff] font-label text-xs font-bold whitespace-nowrap shadow-sm flex items-center gap-1.5';
      applyFilters();
    }

    function applyFilters() {
      const query = document.getElementById('quiz-search').value.toLowerCase().trim();
      const subject = document.getElementById('filter-subject').value;
      const load = document.getElementById('filter-load').value;
      let visibleCount = 0;

      document.querySelectorAll('.quiz-card').forEach(card => {
        const text = card.textContent.toLowerCase();
        const matchesQuery = !query || text.includes(query);
        const matchesSubj = subject === 'all' || card.getAttribute('data-subject') === subject;
        const matchesLoad = load === 'all' || card.getAttribute('data-load') === load;
        const matchesSeg = currentSegment === 'all' || card.getAttribute('data-segment') === currentSegment;
        const isVisible = matchesQuery && matchesSubj && matchesLoad && matchesSeg;

        card.classList.toggle('hidden', !isVisible);
        if (isVisible) visibleCount++;
      });

      const emptyState = document.getElementById('empty-quizzes-state');
      if (emptyState) {
        emptyState.classList.toggle('hidden', visibleCount > 0);
      }
    }

    function resetQuizFilters() {
      document.getElementById('quiz-search').value = '';
      document.getElementById('filter-subject').value = 'all';
      document.getElementById('filter-load').value = 'all';
      const firstTab = document.querySelector('.seg-tab');
      if (firstTab) {
        selectSegment(firstTab, 'all');
      } else {
        currentSegment = 'all';
        applyFilters();
      }
    }
  </script>
</body>

</html>
