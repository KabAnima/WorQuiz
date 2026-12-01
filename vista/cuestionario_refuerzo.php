<?php
/**
 * Módulo Cuestionario de Refuerzo (cuestionario_refuerzo.php).
 * Carga las preguntas de un cuestionario desde MySQL, permite al usuario
 * responderlas, calcula el puntaje oficial en el servidor PHP y guarda
 * el resultado en la tabla resultados_cuestionarios.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

// Proteger vista interna
verificar_sesion();

$usuario_id     = (int)$_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Estudiante';

// Determinar el cuestionario a mostrar (por ?id=... o POST)
$cuestionario_id = (int)($_POST['cuestionario_id'] ?? $_GET['id'] ?? 0);

if ($cuestionario_id > 0) {
    $stmt_c = $conexion->prepare("SELECT * FROM cuestionarios WHERE id = ? LIMIT 1");
    $stmt_c->bind_param("i", $cuestionario_id);
} else {
    $stmt_c = $conexion->prepare("SELECT * FROM cuestionarios ORDER BY destacado DESC, id ASC LIMIT 1");
}
$stmt_c->execute();
$cuestionario = $stmt_c->get_result()->fetch_assoc();
$stmt_c->close();

if (!$cuestionario) {
    header("Location: seleccion_cuestionario_refuerzo.php");
    exit;
}

$cuestionario_id = (int)$cuestionario['id'];

// Cargar las preguntas del cuestionario desde la tabla preguntas
$stmt_p = $conexion->prepare("SELECT * FROM preguntas WHERE cuestionario_id = ? ORDER BY orden ASC, id ASC");
$stmt_p->bind_param("i", $cuestionario_id);
$stmt_p->execute();
$preguntas = $stmt_p->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_p->close();

$resultado_guardado = false;
$correctas_final    = 0;
$total_final        = count($preguntas);
$puntaje_final      = 0.0;
$tiempo_final       = 0;
$detalle_revision   = [];

// Procesar respuestas enviadas por POST para calificar en PHP y guardar en MySQL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $total_final > 0) {
    $respuestas_usuario = $_POST['respuestas'] ?? [];
    $tiempo_final       = max(1, (int)($_POST['tiempo_segundos'] ?? 30));

    foreach ($preguntas as $p) {
        $pid       = (int)$p['id'];
        $elegida   = strtoupper(trim($respuestas_usuario[$pid] ?? ''));
        $correcta  = strtoupper(trim($p['respuesta_correcta']));
        $es_acierto = ($elegida !== '' && $elegida === $correcta);

        if ($es_acierto) {
            $correctas_final++;
        }

        $detalle_revision[] = [
            'pregunta'   => $p['enunciado'],
            'elegida'    => $elegida !== '' ? $elegida : 'Sin responder',
            'correcta'   => $correcta,
            'es_acierto' => $es_acierto,
            'explicacion'=> $p['explicacion']
        ];
    }

    $puntaje_final = round(($correctas_final / $total_final) * 100, 2);

    // Guardar resultado en la tabla resultados_cuestionarios
    $sql_save = "INSERT INTO resultados_cuestionarios
                 (usuario_id, cuestionario_id, total_preguntas, respuestas_correctas, puntaje_porcentaje, tiempo_segundos)
                 VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_save = $conexion->prepare($sql_save);
    $stmt_save->bind_param(
        "iiiidi",
        $usuario_id,
        $cuestionario_id,
        $total_final,
        $correctas_final,
        $puntaje_final,
        $tiempo_final
    );
    $stmt_save->execute();
    $stmt_save->close();

    $resultado_guardado = true;
}

// Preparar arreglo JSON seguro de preguntas para el stepper interactivo en el cliente
$preguntas_js = [];
foreach ($preguntas as $idx => $p) {
    $preguntas_js[] = [
        'id'         => (int)$p['id'],
        'num'        => $idx + 1,
        'total'      => $total_final,
        'progress'   => round((($idx + 1) / max(1, $total_final)) * 100) . '%',
        'shortTitle' => ($idx + 1) . '. ' . $p['subtema'],
        'eyebrow'    => 'Pregunta Metacognitiva #' . str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT),
        'modulo'     => 'Módulo: ' . $p['modulo'],
        'subtema'    => '/ ' . $p['subtema'],
        'enunciado'  => $p['enunciado'],
        'contexto'   => $p['contexto'] ?? '',
        'hint'       => $p['pista'] ?? 'Analiza cada alternativa descartando las opciones incompatibles.',
        'meta'       => $p['explicacion'],
        'correct'    => strtoupper($p['respuesta_correcta']),
        'options'    => [
            'A' => $p['opcion_a'],
            'B' => $p['opcion_b'],
            'C' => $p['opcion_c'],
            'D' => $p['opcion_d'],
        ]
    ];
}
$primera = $preguntas_js[0] ?? null;
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>WORQUIZ — <?= e($cuestionario['titulo']) ?></title>
  <link href="https://fonts.googleapis.com" rel="preconnect" />
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect" />
  <link
    href="https://fonts.googleapis.com/css2?family=Chivo:wght@400;500;600;700&amp;family=Climate+Crisis&amp;family=Vollkorn:ital,wght@0,400;0,600;0,700;1,400;1,600&amp;display=swap"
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
            "on-background": "#1b1c1a",
            surface: "#fbf9f6",
            "inverse-surface": "#30312f",
            outline: "#8a7269",
            "tertiary-fixed": "#ffdbc7",
            primary: "#822f00",
            background: "#fbf9f6",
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
            "on-surface-variant": "#57423a",
            "secondary-fixed": "#fbdcd1",
            "on-primary-fixed-variant": "#7d2d00",
            "on-secondary-fixed": "#281811",
            "surface-container": "#efeeeb",
            "inverse-primary": "#ffb597",
            "secondary-fixed-dim": "#dec0b5",
            "on-secondary-fixed-variant": "#57423a",
            "on-surface": "#1b1c1a",
            "tertiary-container": "#954f1a"
          },
          borderRadius: {
            DEFAULT: "0.125rem",
            lg: "0.25rem",
            xl: "0.5rem",
            full: "0.75rem"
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
  <?php $pagina_activa = 'cuestionarios'; include __DIR__ . '/includes/header.php'; ?>

  <main class="w-full pt-20 bg-surface flex-grow">
    <div class="relative w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-12 py-8 overflow-hidden">
      <!-- BANNER DE CONTEXTO SUPERIOR -->
      <section
        class="relative bg-white border border-[#e8e3dc] rounded-xl p-6 sm:p-8 mb-8 overflow-hidden shadow-sm">
        <div class="absolute top-0 left-0 w-2 h-full bg-gradient-to-b from-primary to-tertiary"></div>
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
          <div class="flex items-start sm:items-center gap-4">
            <div
              class="w-14 h-14 rounded-xl bg-surface-container border border-[#e8e3dc] flex items-center justify-center text-[#a54310] shrink-0">
              <span class="material-symbols-outlined text-3xl" style="font-variation-settings: 'FILL' 1;">psychology_alt</span>
            </div>
            <div>
              <div class="flex flex-wrap items-center gap-3 mb-1">
                <span
                  class="font-label text-xs tracking-widest uppercase text-[#a54310] font-semibold bg-[#fdf3ee] border border-[#f5d5c6] px-2.5 py-0.5 rounded-full">
                  <?= e($cuestionario['codigo']) ?> • <?= e($cuestionario['asignatura']) ?>
                </span>
                <span class="font-label text-xs text-on-surface-variant flex items-center gap-1">
                  <span class="w-1.5 h-1.5 rounded-full bg-[#a54310] animate-ping"></span> <?= e($cuestionario['nivel_dificultad']) ?>
                </span>
              </div>
              <h1 class="font-headline font-bold text-xl sm:text-2xl text-on-surface tracking-tight leading-snug">
                <?= e($cuestionario['titulo']) ?>
              </h1>
              <p class="font-body text-sm sm:text-base text-[#2b2c38] mt-0.5 max-w-2xl leading-relaxed">
                <?= e($cuestionario['descripcion']) ?>
              </p>
            </div>
          </div>
          <div class="flex items-center gap-3 bg-surface-container border border-[#e8e3dc] px-4 py-3 rounded-lg shrink-0">
            <span class="material-symbols-outlined text-[#a54310] text-xl">quiz</span>
            <div>
              <span class="block font-label text-[11px] text-on-surface-variant tracking-wider uppercase">Total Reactivos</span>
              <span class="font-label text-sm text-on-surface font-semibold"><?= $total_final ?> preguntas</span>
            </div>
          </div>
        </div>
      </section>

      <?php if ($resultado_guardado): ?>
        <!-- VISTA DE RESULTADO GUARDADO EN MYSQL -->
        <section class="bg-white border border-[#e8e3dc] rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-[#e8e3dc]">
            <div class="space-y-2">
              <span class="px-3 py-1 rounded-full bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-xs font-bold uppercase tracking-wider">
                Resultado Guardado en MySQL
              </span>
              <h2 class="font-headline font-bold text-2xl sm:text-3xl text-on-surface">
                ¡Cuestionario Completado, <?= e($nombre_usuario) ?>!
              </h2>
              <p class="font-body text-sm text-on-surface-variant">
                Tu calificación ha sido calculada y almacenada en <code>resultados_cuestionarios</code>.
              </p>
            </div>
            <div class="flex items-center gap-5 bg-surface-container border border-[#e8e3dc] p-5 rounded-xl">
              <div class="text-center">
                <div class="font-headline font-bold text-4xl text-[#a54310]"><?= number_format($puntaje_final, 1) ?>%</div>
                <div class="font-label text-xs text-on-surface-variant uppercase font-semibold">Puntaje Final</div>
              </div>
              <div class="h-10 w-px bg-[#e8e3dc]"></div>
              <div class="text-left font-label text-xs space-y-1">
                <div class="font-bold text-on-surface"><?= $correctas_final ?> de <?= $total_final ?> correctas</div>
                <div class="text-on-surface-variant">Tiempo: <?= $tiempo_final ?> seg</div>
              </div>
            </div>
          </div>

          <!-- Revisión detallada de respuestas -->
          <div class="space-y-4">
            <h3 class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Revisión de Preguntas</h3>
            <?php foreach ($detalle_revision as $idx => $item): ?>
              <div class="p-4 rounded-xl border <?= $item['es_acierto'] ? 'bg-[#fdf3ee]/50 border-[#a54310]/40' : 'bg-[#ffdad6]/30 border-error/40' ?> space-y-2">
                <div class="flex items-start justify-between gap-3">
                  <p class="font-body font-semibold text-sm text-on-surface">
                    <?= ($idx + 1) ?>. <?= e($item['pregunta']) ?>
                  </p>
                  <span class="shrink-0 font-label text-xs font-bold px-2.5 py-0.5 rounded <?= $item['es_acierto'] ? 'bg-[#a54310] text-white' : 'bg-error text-white' ?>">
                    <?= $item['es_acierto'] ? 'Correcta' : 'Incorrecta' ?>
                  </span>
                </div>
                <div class="font-label text-xs text-on-surface-variant flex flex-wrap gap-4">
                  <span>Tu respuesta: <strong class="text-on-surface"><?= e($item['elegida']) ?></strong></span>
                  <span>Respuesta correcta: <strong class="text-[#a54310]"><?= e($item['correcta']) ?></strong></span>
                </div>
                <p class="font-body text-xs text-[#2b2c38] leading-relaxed">
                  <strong>Explicación:</strong> <?= e($item['explicacion']) ?>
                </p>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-[#e8e3dc]">
            <a class="px-5 py-3 rounded-lg bg-surface-container border border-[#e8e3dc] text-on-surface font-label text-xs font-semibold hover:bg-[#e8e3dc] transition-all"
              href="seleccion_cuestionario_refuerzo.php">
              Volver al Banco de Cuestionarios
            </a>
            <div class="flex items-center gap-3">
              <a class="px-5 py-3 rounded-lg bg-white border border-[#a54310] text-[#a54310] font-label text-xs font-bold hover:bg-[#fdf3ee] transition-all"
                href="cuestionario_refuerzo.php?id=<?= $cuestionario_id ?>">
                Reintentar Cuestionario
              </a>
              <a class="px-6 py-3 rounded-lg bg-[#a54310] text-white font-label text-xs font-bold uppercase tracking-wider shadow-sm hover:bg-[#822f00] transition-all"
                href="dashboard_analitica.php">
                Ver en Dashboard &amp; Analítica
              </a>
            </div>
          </div>
        </section>

      <?php elseif (!$primera): ?>
        <div class="bg-white border border-[#e8e3dc] rounded-xl p-8 text-center space-y-4">
          <p class="font-body text-base text-on-surface-variant">Este cuestionario aún no tiene preguntas registradas.</p>
          <a class="inline-block px-5 py-2.5 rounded-lg bg-[#a54310] text-white font-label text-xs font-bold" href="seleccion_cuestionario_refuerzo.php">Volver al Banco</a>
        </div>
      <?php else: ?>

        <!-- FORMULARIO OCULTO QUE ENVÍA LAS RESPUESTAS REALES AL BACKEND PHP -->
        <form action="cuestionario_refuerzo.php?id=<?= $cuestionario_id ?>" id="quiz-submit-form" method="POST">
          <input name="cuestionario_id" type="hidden" value="<?= $cuestionario_id ?>" />
          <input id="input-tiempo-segundos" name="tiempo_segundos" type="hidden" value="0" />
          <?php foreach ($preguntas as $p): ?>
            <input id="ans-<?= (int)$p['id'] ?>" name="respuestas[<?= (int)$p['id'] ?>]" type="hidden" value="" />
          <?php endforeach; ?>
        </form>

        <!-- LAYOUT PRINCIPAL ASIMÉTRICO -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <!-- COLUMNA PRINCIPAL DEL CUESTIONARIO (Col 8) -->
          <section class="lg:col-span-8 flex flex-col gap-6">
            <!-- CABECERA DEL CUESTIONARIO -->
            <div
              class="bg-white border border-[#e8e3dc] rounded-xl p-5 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
              <div class="w-full sm:w-auto">
                <div class="flex items-center justify-between sm:justify-start gap-4 mb-2">
                  <span class="font-label text-xs font-semibold tracking-wider text-[#a54310] uppercase">Progreso del Bloque</span>
                  <span class="font-label text-xs font-bold text-on-surface">Pregunta <span
                      class="text-[#a54310] text-sm font-bold" id="question-number">1</span> de <?= $total_final ?></span>
                </div>
                <div class="w-full sm:w-72 h-2.5 bg-[#e8e3dc] rounded-full overflow-hidden flex p-0.5">
                  <div
                    class="h-full bg-gradient-to-r from-[#a54310] to-tertiary rounded-full transition-all duration-700 ease-out"
                    id="progress-bar" style="width: <?= e($primera['progress']) ?>;"></div>
                </div>
              </div>

              <div
                class="flex items-center gap-3 self-end sm:self-auto bg-surface-container border border-[#e8e3dc] px-4 py-2 rounded-lg">
                <span class="material-symbols-outlined text-[18px] text-[#a54310]">schedule</span>
                <div>
                  <span class="block font-label text-[10px] uppercase text-on-surface-variant tracking-wider">Tiempo Transcurrido</span>
                  <span class="font-label text-xs font-bold text-on-surface" id="quiz-timer">00:00</span>
                </div>
              </div>
            </div>

            <!-- TARJETA CENTRAL DE PREGUNTA -->
            <article class="bg-white border border-[#e8e3dc] rounded-xl p-6 sm:p-8 flex flex-col gap-6 shadow-sm">
              <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-[#e8e3dc]">
                <div class="flex items-center gap-2">
                  <span
                    class="px-2.5 py-1 rounded bg-[#fdf3ee] border border-[#f5d5c6] font-label text-xs text-[#a54310] font-medium"
                    id="q-module"><?= e($primera['modulo']) ?></span>
                  <span class="text-on-surface-variant font-label text-xs" id="q-topic"><?= e($primera['subtema']) ?></span>
                </div>
                <div class="flex items-center gap-1.5 text-on-surface-variant font-label text-xs">
                  <span class="material-symbols-outlined text-sm text-[#a54310]">bolt</span>
                  <span><?= e($cuestionario['demanda']) ?> Demanda</span>
                </div>
              </div>

              <div class="space-y-2">
                <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant" id="q-eyebrow"><?= e($primera['eyebrow']) ?></span>
                <h2 class="font-body text-xl sm:text-2xl text-on-surface font-semibold leading-relaxed" id="q-title">
                  <?= e($primera['enunciado']) ?>
                </h2>
                <p class="font-body text-sm text-on-surface-variant italic leading-normal" id="q-context">
                  <?= e($primera['contexto']) ?>
                </p>
              </div>

              <!-- 4 OPCIONES DE RESPUESTA INTERACTIVAS -->
              <div aria-label="Opciones de respuesta" class="grid grid-cols-1 gap-3.5 pt-2" id="options-container" role="radiogroup">
                <?php foreach (['A', 'B', 'C', 'D'] as $letra): ?>
                  <button
                    class="option-btn text-left group relative w-full p-4 sm:p-5 rounded-lg bg-surface-container border border-[#e8e3dc] hover:bg-[#f4efe8] hover:border-[#d8d0c5] transition-all duration-200 flex items-start gap-4"
                    id="option-<?= $letra ?>" onclick="selectOption('<?= $letra ?>')" type="button">
                    <div
                      class="w-8 h-8 rounded-md bg-white border border-[#e8e3dc] flex items-center justify-center font-label font-bold text-sm text-on-surface-variant group-hover:text-[#a54310] transition-colors shrink-0">
                      <?= $letra ?>
                    </div>
                    <div class="flex-1 pr-2">
                      <p class="option-text font-body text-base text-[#2b2c38] leading-snug">
                        <?= e($primera['options'][$letra]) ?>
                      </p>
                      <span class="option-feedback-note hidden text-xs font-label mt-2"></span>
                    </div>
                    <span
                      class="material-symbols-outlined text-on-surface-variant/50 group-hover:text-[#a54310] transition-colors text-xl shrink-0">radio_button_unchecked</span>
                  </button>
                <?php endforeach; ?>
              </div>

              <!-- CAJA DE PISTA DESPLEGABLE -->
              <div
                class="hidden bg-[#fdf3ee] border border-[#f5d5c6] p-4 rounded-lg flex items-start gap-3 transition-all duration-300"
                id="hint-box">
                <span class="material-symbols-outlined text-[#a54310] text-xl shrink-0 mt-0.5">lightbulb</span>
                <div class="font-body text-sm text-[#2b2c38] leading-relaxed">
                  <strong class="font-label text-[#a54310] uppercase text-xs tracking-wider block mb-0.5">Pista de recuperación:</strong>
                  <span id="hint-text"><?= e($primera['hint']) ?></span>
                </div>
              </div>

              <!-- RETROALIMENTACIÓN INMEDIATA -->
              <div
                class="hidden bg-surface-container border border-[#e8e3dc] rounded-xl p-5 sm:p-6 transition-all duration-500 overflow-hidden relative"
                id="metacognition-card">
                <div class="flex items-center gap-3 mb-3">
                  <div class="w-8 h-8 rounded-full bg-[#a54310]/10 flex items-center justify-center text-[#a54310]">
                    <span class="material-symbols-outlined text-lg">psychology</span>
                  </div>
                  <div>
                    <h3 class="font-label text-xs uppercase tracking-widest text-[#a54310] font-bold">Análisis Metacognitivo Inmediato</h3>
                  </div>
                </div>
                <div class="space-y-3 font-body text-sm sm:text-base text-[#2b2c38] leading-relaxed">
                  <p id="meta-explanation"><?= e($primera['meta']) ?></p>
                </div>
              </div>
            </article>

            <!-- BARRA INFERIOR DE ACCIONES -->
            <div
              class="bg-white border border-[#e8e3dc] rounded-xl p-4 sm:p-6 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
              <div class="flex items-center gap-4 w-full sm:w-auto justify-between sm:justify-start">
                <button
                  class="flex items-center gap-2 px-3.5 py-2 rounded-lg bg-surface-container border border-[#e8e3dc] text-on-surface-variant hover:text-[#a54310] hover:bg-[#f4efe8] font-label text-xs tracking-wide transition-colors"
                  id="hint-btn" onclick="toggleHint()" type="button">
                  <span class="material-symbols-outlined text-[18px]">tips_and_updates</span>
                  <span>Solicitar pista</span>
                </button>
              </div>
              <div class="flex items-center gap-3 w-full sm:w-auto">
                <a class="px-4 py-3 rounded-lg bg-surface-container border border-[#e8e3dc] text-on-surface-variant hover:text-on-surface font-label text-xs font-semibold transition-colors text-center"
                  href="seleccion_cuestionario_refuerzo.php">
                  Volver al Banco
                </a>
                <button
                  class="flex-1 sm:flex-initial px-6 py-3 rounded-lg bg-[#a54310] text-white font-label text-xs uppercase tracking-wider font-bold shadow-sm opacity-50 cursor-not-allowed transition-all flex items-center justify-center gap-2"
                  disabled id="next-btn" onclick="nextQuestion()" title="Selecciona una opción primero" type="button">
                  <span>Selecciona una opción</span>
                  <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
              </div>
            </div>
          </section>

          <!-- COLUMNA LATERAL (Col 4) -->
          <aside class="lg:col-span-4 flex flex-col gap-6">
            <div class="bg-white border border-[#e8e3dc] rounded-xl p-6 shadow-sm flex flex-col gap-5">
              <div class="flex items-center justify-between">
                <span class="font-label text-xs uppercase tracking-widest text-[#a54310] font-semibold">Estado de Evaluación</span>
                <span
                  class="px-2 py-0.5 rounded bg-[#fdf3ee] border border-[#f5d5c6] text-[11px] font-label text-[#a54310] font-bold">En Curso</span>
              </div>

              <!-- SVG Donut Chart -->
              <div class="flex items-center gap-5 bg-surface-container border border-[#e8e3dc] p-4 rounded-xl">
                <div class="relative w-20 h-20 shrink-0 flex items-center justify-center">
                  <svg class="w-20 h-20 -rotate-90" viewBox="0 0 36 36">
                    <path class="stroke-[#e8e3dc] fill-none stroke-[3.5]"
                      d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"></path>
                    <path class="stroke-[#a54310] fill-none stroke-[3.5] transition-all duration-700"
                      d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                      id="accuracy-ring" stroke-dasharray="100, 100" stroke-dashoffset="100"></path>
                  </svg>
                  <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="font-label font-bold text-lg text-on-surface leading-none" id="accuracy-pct">0%</span>
                    <span class="font-label text-[9px] uppercase tracking-wider text-on-surface-variant">Aciertos</span>
                  </div>
                </div>
                <div class="flex flex-col justify-center">
                  <span class="font-label text-xs text-on-surface-variant">Precisión parcial</span>
                  <span class="font-label text-base font-bold text-on-surface" id="accuracy-ratio">0 de 0 respondidas</span>
                </div>
              </div>

              <!-- Historial de preguntas -->
              <div class="space-y-2" id="question-history-list">
                <span class="font-label text-[11px] uppercase tracking-wider text-on-surface-variant">Preguntas del bloque</span>
                <?php foreach ($preguntas_js as $idx => $pjs): ?>
                  <div class="flex items-center justify-between p-2.5 rounded <?= $idx === 0 ? 'bg-[#fdf3ee] border border-[#f5d5c6]' : 'bg-surface-container border border-[#e8e3dc]' ?>"
                    id="hist-item-<?= $pjs['num'] ?>">
                    <div class="flex items-center gap-2.5">
                      <span class="w-2 h-2 rounded-full <?= $idx === 0 ? 'bg-[#a54310] animate-pulse' : 'bg-[#8a857e]' ?>"></span>
                      <span class="font-body text-xs text-on-surface <?= $idx === 0 ? 'font-semibold' : '' ?>"><?= e($pjs['shortTitle']) ?></span>
                    </div>
                    <span class="font-label text-[10px] <?= $idx === 0 ? 'text-[#a54310] font-semibold' : 'text-on-surface-variant' ?> uppercase">
                      <?= $idx === 0 ? 'En curso' : 'Pendiente' ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </aside>
        </div>

        <script>
          const quizSteps = <?= json_encode($preguntas_js, JSON_UNESCAPED_UNICODE) ?>;
          let currentStepIndex = 0;
          let answerChosen = false;
          let correctCount = 0;
          let totalAnswered = 0;
          let elapsedTotalSeconds = 0;

          function lockNextButton() {
            const nextBtn = document.getElementById('next-btn');
            nextBtn.disabled = true;
            nextBtn.className = 'flex-1 sm:flex-initial px-6 py-3 rounded-lg bg-[#a54310] text-white font-label text-xs uppercase tracking-wider font-bold shadow-sm opacity-50 cursor-not-allowed transition-all flex items-center justify-center gap-2';
            nextBtn.innerHTML = '<span>Selecciona una opción</span><span class="material-symbols-outlined text-[18px]">arrow_forward</span>';
          }

          function unlockNextButton() {
            const nextBtn = document.getElementById('next-btn');
            nextBtn.disabled = false;
            nextBtn.className = 'flex-1 sm:flex-initial px-6 py-3 rounded-lg bg-[#a54310] text-white font-label text-xs uppercase tracking-wider font-bold shadow-sm hover:opacity-95 active:scale-[0.99] cursor-pointer transition-all flex items-center justify-center gap-2';
            if (currentStepIndex === quizSteps.length - 1) {
              nextBtn.innerHTML = '<span>Finalizar y Guardar Puntaje</span><span class="material-symbols-outlined text-[18px]">check</span>';
            } else {
              nextBtn.innerHTML = '<span>Siguiente Pregunta</span><span class="material-symbols-outlined text-[18px]">arrow_forward</span>';
            }
          }

          function renderQuestion(index) {
            const step = quizSteps[index];
            answerChosen = false;

            document.getElementById('question-number').textContent = step.num;
            document.getElementById('progress-bar').style.width = step.progress;
            document.getElementById('q-module').textContent = step.modulo;
            document.getElementById('q-topic').textContent = step.subtema;
            document.getElementById('q-eyebrow').textContent = step.eyebrow;
            document.getElementById('q-title').textContent = step.enunciado;
            document.getElementById('q-context').textContent = step.contexto;
            document.getElementById('hint-text').textContent = step.hint;
            document.getElementById('meta-explanation').textContent = step.meta;

            document.getElementById('hint-box').classList.add('hidden');
            document.getElementById('metacognition-card').classList.add('hidden');

            const histItem = document.getElementById('hist-item-' + step.num);
            if (histItem) {
              histItem.className = 'flex items-center justify-between p-2.5 rounded bg-[#fdf3ee] border border-[#f5d5c6]';
              histItem.querySelector('span.w-2').className = 'w-2 h-2 rounded-full bg-[#a54310] animate-pulse';
              histItem.querySelector('span:last-child').textContent = 'En curso';
              histItem.querySelector('span:last-child').className = 'font-label text-[10px] text-[#a54310] uppercase font-semibold';
            }

            ['A', 'B', 'C', 'D'].forEach(letter => {
              const btn = document.getElementById('option-' + letter);
              btn.style.pointerEvents = 'auto';
              btn.className = 'option-btn text-left group relative w-full p-4 sm:p-5 rounded-lg bg-surface-container border border-[#e8e3dc] hover:bg-[#f4efe8] hover:border-[#d8d0c5] transition-all duration-200 flex items-start gap-4';
              btn.querySelector('.option-text').textContent = step.options[letter];
              const note = btn.querySelector('.option-feedback-note');
              note.classList.add('hidden');
              note.textContent = '';

              const icon = btn.querySelector('.material-symbols-outlined');
              icon.textContent = 'radio_button_unchecked';
              icon.className = 'material-symbols-outlined text-on-surface-variant/50 group-hover:text-[#a54310] transition-colors text-xl shrink-0';
            });

            lockNextButton();
          }

          function selectOption(id) {
            if (answerChosen) return;
            answerChosen = true;

            const step = quizSteps[currentStepIndex];
            const isCorrect = (id === step.correct);

            // Guardar la respuesta elegida en el input oculto del formulario POST
            const hiddenInput = document.getElementById('ans-' + step.id);
            if (hiddenInput) hiddenInput.value = id;

            document.querySelectorAll('.option-btn').forEach(btn => {
              btn.classList.remove('hover:bg-[#f4efe8]', 'hover:border-[#d8d0c5]');
              btn.style.pointerEvents = 'none';
            });

            const chosenBtn = document.getElementById('option-' + id);
            const feedbackNote = chosenBtn.querySelector('.option-feedback-note');
            const icon = chosenBtn.querySelector('.material-symbols-outlined');

            if (isCorrect) {
              chosenBtn.classList.remove('bg-surface-container', 'border-[#e8e3dc]');
              chosenBtn.classList.add('bg-[#fdf3ee]', 'border-[#a54310]', 'shadow-sm');
              icon.textContent = 'check_circle';
              icon.className = 'material-symbols-outlined text-[#a54310] text-xl shrink-0';
              if (feedbackNote) {
                feedbackNote.textContent = '¡Respuesta Correcta!';
                feedbackNote.className = 'option-feedback-note text-xs font-label mt-2 text-[#a54310] font-medium';
              }
              correctCount++;
            } else {
              chosenBtn.classList.remove('bg-surface-container', 'border-[#e8e3dc]');
              chosenBtn.classList.add('bg-[#ffdad6]/40', 'border-error');
              icon.textContent = 'cancel';
              icon.className = 'material-symbols-outlined text-error text-xl shrink-0';
              if (feedbackNote) {
                feedbackNote.textContent = 'Respuesta Incorrecta';
                feedbackNote.className = 'option-feedback-note text-xs font-label mt-2 text-error';
              }

              const correctBtn = document.getElementById('option-' + step.correct);
              correctBtn.classList.remove('bg-surface-container', 'border-[#e8e3dc]');
              correctBtn.classList.add('bg-[#fdf3ee]', 'border-[#a54310]');
              const correctIcon = correctBtn.querySelector('.material-symbols-outlined');
              correctIcon.textContent = 'check_circle';
              correctIcon.className = 'material-symbols-outlined text-[#a54310] text-xl shrink-0';
              const correctFeedback = correctBtn.querySelector('.option-feedback-note');
              if (correctFeedback) {
                correctFeedback.textContent = 'Opción Correcta';
                correctFeedback.className = 'option-feedback-note text-xs font-label mt-2 text-[#a54310] font-medium';
              }
            }

            totalAnswered++;
            const pct = Math.round((correctCount / totalAnswered) * 100);
            document.getElementById('accuracy-pct').textContent = pct + '%';
            document.getElementById('accuracy-ratio').textContent = `${correctCount} de ${totalAnswered} correctas`;
            document.getElementById('accuracy-ring').setAttribute('stroke-dashoffset', String(100 - pct));

            const histItem = document.getElementById('hist-item-' + step.num);
            if (histItem) {
              histItem.className = 'flex items-center justify-between p-2.5 rounded bg-surface-container border border-[#e8e3dc]';
              histItem.innerHTML = `
                <div class="flex items-center gap-2.5">
                  <span class="w-2 h-2 rounded-full ${isCorrect ? 'bg-[#a54310]' : 'bg-error'}"></span>
                  <span class="font-body text-xs text-on-surface">${step.shortTitle}</span>
                </div>
                <span class="material-symbols-outlined ${isCorrect ? 'text-[#a54310]' : 'text-error'} text-base">${isCorrect ? 'check_circle' : 'cancel'}</span>
              `;
            }

            document.getElementById('metacognition-card').classList.remove('hidden');
            unlockNextButton();
          }

          function toggleHint() {
            document.getElementById('hint-box').classList.toggle('hidden');
          }

          function nextQuestion() {
            if (!answerChosen) return;
            if (currentStepIndex < quizSteps.length - 1) {
              currentStepIndex++;
              renderQuestion(currentStepIndex);
            } else {
              document.getElementById('input-tiempo-segundos').value = elapsedTotalSeconds;
              document.getElementById('quiz-submit-form').submit();
            }
          }

          setInterval(() => {
            elapsedTotalSeconds++;
            const m = Math.floor(elapsedTotalSeconds / 60);
            const s = elapsedTotalSeconds % 60;
            const timerEl = document.getElementById('quiz-timer');
            if (timerEl) {
              timerEl.textContent = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            }
          }, 1000);
        </script>
      <?php endif; ?>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>

</html>
