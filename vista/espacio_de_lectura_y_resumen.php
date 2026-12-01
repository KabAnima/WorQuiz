<?php
/**
 * Módulo Espacio de Lectura y Resumen IA (espacio_de_lectura_y_resumen.php).
 * Carga documentos del usuario desde documentos_academicos, permite guardar lecturas,
 * notas destacadas y resúmenes adaptativos en la tabla resumenes_lectura, y
 * registrar aciertos del quiz de comprensión.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

verificar_sesion();

$usuario_id    = (int)$_SESSION['usuario_id'];
$pagina_activa = 'lectura';
$mensaje_ok    = '';
$mensaje_err   = '';

/**
 * Genera automáticamente un resumen estructurado en PHP según la profundidad elegida
 * cuando el usuario no redacta uno manualmente.
 */
function generar_resumen_desde_texto(string $texto, string $profundidad): string
{
    $texto = trim(preg_replace('/\s+/', ' ', $texto));
    if ($texto === '') {
        return "Resumen pendiente: agrega contenido de lectura para sintetizar sus ideas principales.";
    }
    $oraciones = preg_split('/(?<=[.!?])\s+/', $texto) ?: [$texto];
    $limite = $profundidad === 'concise' ? 2 : ($profundidad === 'exam' ? 4 : 6);
    $seleccion = array_slice($oraciones, 0, $limite);
    return implode("\n\n", $seleccion);
}

// 1. Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar_resumen') {
        $resumen_id   = (int)($_POST['resumen_id'] ?? 0);
        $documento_id = !empty($_POST['documento_id']) ? (int)$_POST['documento_id'] : null;
        $titulo       = trim($_POST['titulo_lectura'] ?? '');
        $asignatura   = trim($_POST['asignatura'] ?? 'General');
        $profundidad  = $_POST['profundidad'] ?? 'concise';
        $original     = trim($_POST['contenido_original'] ?? '');
        $resumen_txt  = trim($_POST['resumen_generado'] ?? '');
        $capsula      = trim($_POST['capsula_mnemotecnica'] ?? '');
        $notas        = trim($_POST['notas_destacadas'] ?? '');
        $pagina_marc  = max(1, (int)($_POST['pagina_marcador'] ?? 1));

        if (!in_array($profundidad, ['concise', 'exam', 'deep'], true)) {
            $profundidad = 'concise';
        }
        if ($titulo === '') {
            $mensaje_err = "El título de la lectura es obligatorio.";
        } else {
            if ($resumen_txt === '') {
                $resumen_txt = generar_resumen_desde_texto($original, $profundidad);
            }

            if ($resumen_id > 0) {
                $sql_up = "UPDATE resumenes_lectura
                           SET documento_id = ?, titulo_lectura = ?, asignatura = ?, profundidad = ?,
                               contenido_original = ?, resumen_generado = ?, capsula_mnemotecnica = ?,
                               notas_destacadas = ?, pagina_marcador = ?
                           WHERE id = ? AND usuario_id = ?";
                $stmt_up = $conexion->prepare($sql_up);
                $stmt_up->bind_param(
                    "isssssssiii",
                    $documento_id,
                    $titulo,
                    $asignatura,
                    $profundidad,
                    $original,
                    $resumen_txt,
                    $capsula,
                    $notas,
                    $pagina_marc,
                    $resumen_id,
                    $usuario_id
                );
                $stmt_up->execute();
                $stmt_up->close();
                $target_id = $resumen_id;
            } else {
                $sql_in = "INSERT INTO resumenes_lectura
                           (usuario_id, documento_id, titulo_lectura, asignatura, profundidad, contenido_original, resumen_generado, capsula_mnemotecnica, notas_destacadas, pagina_marcador)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt_in = $conexion->prepare($sql_in);
                $stmt_in->bind_param(
                    "iisssssssi",
                    $usuario_id,
                    $documento_id,
                    $titulo,
                    $asignatura,
                    $profundidad,
                    $original,
                    $resumen_txt,
                    $capsula,
                    $notas,
                    $pagina_marc
                );
                $stmt_in->execute();
                $target_id = $stmt_in->insert_id;
                $stmt_in->close();
            }

            // Actualizar progreso en el documento vinculado si existe
            if ($documento_id) {
                $stmt_d = $conexion->prepare("SELECT paginas_totales FROM documentos_academicos WHERE id = ? AND usuario_id = ? LIMIT 1");
                $stmt_d->bind_param("ii", $documento_id, $usuario_id);
                $stmt_d->execute();
                if ($fd = $stmt_d->get_result()->fetch_assoc()) {
                    $tot_p = max(1, (int)$fd['paginas_totales']);
                    $pag_act = min($tot_p, $pagina_marc);
                    $pct = min(100, (int)round(($pag_act / $tot_p) * 100));
                    $stmt_ud = $conexion->prepare("UPDATE documentos_academicos SET pagina_actual = ?, progreso_porcentaje = ?, estado = 'resumen_listo' WHERE id = ? AND usuario_id = ?");
                    $stmt_ud->bind_param("iiii", $pag_act, $pct, $documento_id, $usuario_id);
                    $stmt_ud->execute();
                    $stmt_ud->close();
                }
                $stmt_d->close();
            }

            header("Location: espacio_de_lectura_y_resumen.php?resumen_id={$target_id}&msg=guardado");
            exit;
        }
    } elseif ($accion === 'registrar_quiz_lectura') {
        $resumen_id = (int)($_POST['resumen_id'] ?? 0);
        $respuesta  = $_POST['quiz_lectura_resp'] ?? '';
        $acierto    = ($respuesta === 'B') ? 1 : 0;
        if ($resumen_id > 0) {
            $stmt_q = $conexion->prepare("UPDATE resumenes_lectura SET aciertos_quiz = aciertos_quiz + ?, total_quiz = total_quiz + 1 WHERE id = ? AND usuario_id = ?");
            $stmt_q->bind_param("iii", $acierto, $resumen_id, $usuario_id);
            $stmt_q->execute();
            $stmt_q->close();
            header("Location: espacio_de_lectura_y_resumen.php?resumen_id={$resumen_id}&msg=" . ($acierto ? 'quiz_ok' : 'quiz_err'));
            exit;
        }
    } elseif ($accion === 'eliminar_resumen') {
        $resumen_id = (int)($_POST['resumen_id'] ?? 0);
        if ($resumen_id > 0) {
            $stmt_del = $conexion->prepare("DELETE FROM resumenes_lectura WHERE id = ? AND usuario_id = ?");
            $stmt_del->bind_param("ii", $resumen_id, $usuario_id);
            $stmt_del->execute();
            $stmt_del->close();
            header("Location: espacio_de_lectura_y_resumen.php?msg=eliminado");
            exit;
        }
    }
}

// 2. Cargar documentos y resúmenes guardados del usuario
$stmt_docs = $conexion->prepare("SELECT id, titulo, carpeta, paginas_totales, pagina_actual, progreso_porcentaje, contenido_texto FROM documentos_academicos WHERE usuario_id = ? AND en_papelera = 0 ORDER BY fecha_subida DESC");
$stmt_docs->bind_param("i", $usuario_id);
$stmt_docs->execute();
$docs_usuario = $stmt_docs->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_docs->close();

$stmt_res = $conexion->prepare("SELECT * FROM resumenes_lectura WHERE usuario_id = ? ORDER BY fecha_actualizacion DESC");
$stmt_res->bind_param("i", $usuario_id);
$stmt_res->execute();
$resumenes_usuario = $stmt_res->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_res->close();

// Seleccionar lectura activa según parámetros GET
$lectura_activa = null;
$doc_vinculado  = null;

if (isset($_GET['resumen_id'])) {
    $rid = (int)$_GET['resumen_id'];
    foreach ($resumenes_usuario as $r) {
        if ((int)$r['id'] === $rid) {
            $lectura_activa = $r;
            break;
        }
    }
} elseif (isset($_GET['doc_id'])) {
    $did = (int)$_GET['doc_id'];
    foreach ($docs_usuario as $d) {
        if ((int)$d['id'] === $did) {
            $doc_vinculado = $d;
            break;
        }
    }
    foreach ($resumenes_usuario as $r) {
        if ((int)$r['documento_id'] === $did) {
            $lectura_activa = $r;
            break;
        }
    }
} elseif (!isset($_GET['nuevo']) && !empty($resumenes_usuario)) {
    $lectura_activa = $resumenes_usuario[0];
}

// Valores actuales para el formulario y visor
$form_resumen_id  = $lectura_activa['id'] ?? 0;
$form_doc_id      = $lectura_activa['documento_id'] ?? ($doc_vinculado['id'] ?? '');
$form_titulo      = $lectura_activa['titulo_lectura'] ?? ($doc_vinculado['titulo'] ?? 'Fascículo Corticoespinal: Trayecto y Decusación');
$form_asignatura  = $lectura_activa['asignatura'] ?? ($doc_vinculado['carpeta'] ?? 'Neurociencia');
$form_profundidad = $lectura_activa['profundidad'] ?? 'concise';
$form_pagina      = $lectura_activa['pagina_marcador'] ?? ($doc_vinculado['pagina_actual'] ?? 14);
$form_original    = $lectura_activa['contenido_original'] ?? ($doc_vinculado['contenido_texto'] ?? "El fascículo corticoespinal (vía piramidal) es la principal vía eferente encargada del control de los movimientos voluntarios discretos y fraccionados.\n\nSe origina a partir de las células piramidales gigantes (de Betz) situadas en la capa V del giro precentral (área 4 de Brodmann). Alcanzando la médula oblongada, aproximadamente el 85% al 90% de las fibras cruzan la línea media conformando la decusación de las pirámides.");
$form_resumen     = $lectura_activa['resumen_generado'] ?? "• Vía Eferente Principal: Control motor fino derivado de células de Betz (Área 4 de Brodmann).\n• Regla Decusación 85/15: 85% cruza en médula oblongada (haz lateral); 15% permanece directo (haz anterior).";
$form_capsula     = $lectura_activa['capsula_mnemotecnica'] ?? '"BETZ-4-85-BULBO": Células de Betz en área 4, el 85% decusa en el Bulbo raquídeo inferior.';
$form_notas       = $lectura_activa['notas_destacadas'] ?? '';
$quiz_aciertos    = (int)($lectura_activa['aciertos_quiz'] ?? 0);
$quiz_total       = (int)($lectura_activa['total_quiz'] ?? 0);

$mensajes_alerta = [
    'guardado'  => 'Lectura, notas y resumen guardados en MySQL correctamente.',
    'eliminado' => 'Registro de lectura eliminado de tu historial.',
    'quiz_ok'   => '¡Correcto! Acierto registrado en tu progreso de lectura.',
    'quiz_err'  => 'Respuesta registrada. Recuerda que entre el 85% y el 90% decusa en el bulbo.'
];
if (isset($_GET['msg']) && isset($mensajes_alerta[$_GET['msg']])) {
    $mensaje_ok = $mensajes_alerta[$_GET['msg']];
}
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <meta content="web_standard" name="shell-type" />
  <title>WORQUIZ — Espacio de Lectura &amp; Resumen IA</title>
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
      html, body { margin: 0; padding: 0; }
      body { overscroll-behavior: none; }
      main>:first-child { margin-top: 0 !important; }
      main>:last-child { margin-bottom: 0 !important; }
    }
    ::-webkit-scrollbar { display: none; }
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
          borderRadius: { DEFAULT: "0.25rem", lg: "0.5rem", xl: "0.75rem", full: "9999px" },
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
  <?php include __DIR__ . '/includes/header.php'; ?>

  <main class="w-full pt-20 bg-[#fbf9f5] flex-grow">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 py-8 flex flex-col gap-6">
      <!-- Barra Superior de Documento y Controles de Vista -->
      <div class="w-full bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 shadow-sm">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] flex items-center justify-center text-[#a54310] shrink-0">
            <span class="material-symbols-outlined text-[22px]">auto_stories</span>
          </div>
          <div class="flex flex-col min-w-0">
            <div class="flex items-center gap-2">
              <span class="font-headline font-bold text-base sm:text-lg text-[#12131b] truncate"><?= e($form_titulo) ?></span>
              <span class="px-2 py-0.5 rounded-md text-[10px] font-label bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] shrink-0 uppercase tracking-wider font-bold">
                <?= e($form_asignatura) ?>
              </span>
            </div>
            <div class="flex flex-wrap items-center gap-2 font-label text-xs text-[#64667a] mt-0.5">
              <span>Lecturas guardadas: <strong class="text-[#12131b]"><?= count($resumenes_usuario) ?></strong></span>
              <span class="text-[#ded8cf]">•</span>
              <a class="text-[#a54310] font-semibold hover:underline" href="espacio_de_lectura_y_resumen.php?nuevo=1">+ Nueva lectura / resumen</a>
            </div>
          </div>
        </div>

        <!-- Herramientas del Visor y Selector de Vista -->
        <div class="flex items-center gap-3 flex-wrap">
          <div class="flex items-center bg-[#f8f6f2] border border-[#e8e3dc] rounded-xl p-1">
            <button class="p-1.5 text-[#64667a] hover:text-[#12131b] rounded-lg hover:bg-[#ffffff] transition-colors" id="zoom-out-btn" title="Reducir" type="button">
              <span class="material-symbols-outlined text-[18px]">zoom_out</span>
            </button>
            <span class="px-2 font-label text-xs text-[#12131b] select-none font-bold" id="zoom-level-label">100%</span>
            <button class="p-1.5 text-[#64667a] hover:text-[#12131b] rounded-lg hover:bg-[#ffffff] transition-colors" id="zoom-in-btn" title="Aumentar" type="button">
              <span class="material-symbols-outlined text-[18px]">zoom_in</span>
            </button>
          </div>

          <div class="bg-[#f8f6f2] border border-[#e8e3dc] rounded-xl p-1 flex items-center gap-1">
            <button class="view-mode-tab active px-3 py-1.5 rounded-lg font-label text-xs font-semibold bg-[#a54310] text-white shadow-xs transition-all flex items-center gap-1.5" id="view-mode-split" type="button">
              <span class="material-symbols-outlined text-[16px]">vertical_split</span><span>Vista Dividida</span>
            </button>
            <button class="view-mode-tab px-3 py-1.5 rounded-lg font-label text-xs font-medium text-[#64667a] hover:text-[#12131b] transition-all flex items-center gap-1.5" id="view-mode-pdf" type="button">
              <span class="material-symbols-outlined text-[16px]">menu_book</span><span>Solo Lectura</span>
            </button>
            <button class="view-mode-tab px-3 py-1.5 rounded-lg font-label text-xs font-medium text-[#64667a] hover:text-[#12131b] transition-all flex items-center gap-1.5" id="view-mode-focus" type="button">
              <span class="material-symbols-outlined text-[16px]">psychology</span><span>Foco Resumen</span>
            </button>
          </div>
        </div>
      </div>

      <?php if ($mensaje_ok !== ''): ?>
        <div class="p-3.5 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] text-[#7d2d00] font-label text-xs font-semibold flex items-center justify-between gap-2">
          <span class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">check_circle</span><?= e($mensaje_ok) ?></span>
          <button onclick="this.parentElement.remove()" type="button"><span class="material-symbols-outlined text-[16px]">close</span></button>
        </div>
      <?php endif; ?>

      <?php if ($mensaje_err !== ''): ?>
        <div class="p-3.5 rounded-xl bg-[#ffdad6] border border-[#ba1a1a]/30 text-[#93000a] font-label text-xs font-semibold flex items-center gap-2">
          <span class="material-symbols-outlined text-[18px]">error</span><span><?= e($mensaje_err) ?></span>
        </div>
      <?php endif; ?>

      <!-- Formulario Principal Conectado a MySQL -->
      <form action="espacio_de_lectura_y_resumen.php" class="w-full flex flex-col lg:flex-row gap-6 items-start" id="reading-form" method="POST">
        <input name="accion" type="hidden" value="guardar_resumen" />
        <input name="resumen_id" type="hidden" value="<?= (int)$form_resumen_id ?>" />
        <input id="input-profundidad" name="profundidad" type="hidden" value="<?= e($form_profundidad) ?>" />

        <!-- PANEL IZQUIERDO: Documento y Lectura -->
        <section class="flex-1 flex flex-col gap-4 transition-all duration-300 min-w-0 w-full" id="pane-document">
          <div class="w-full bg-[#ffffff] border border-[#e8e3dc] rounded-xl px-4 py-3 flex items-center justify-between gap-3 flex-wrap shadow-2xs">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="font-label text-[11px] uppercase tracking-wider text-[#78716c] font-bold">Herramienta:</span>
              <button class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-xs font-semibold hover:bg-[#ffdbcd]/60 transition-all"
                id="btn-extract-selection" type="button">
                <span class="material-symbols-outlined text-[15px]">format_quote</span>
                <span>Guardar Selección en Notas</span>
              </button>
            </div>
            <div class="flex items-center gap-2">
              <label class="font-label text-xs text-[#64667a]" for="doc-select">Vincular documento:</label>
              <select class="px-2.5 py-1 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs text-[#12131b]" id="doc-select" name="documento_id">
                <option value="">Lectura independiente</option>
                <?php foreach ($docs_usuario as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" <?= (string)$form_doc_id === (string)$d['id'] ? 'selected' : '' ?>>
                    <?= e($d['titulo']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <article class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-6 sm:p-8 shadow-sm flex flex-col gap-5 text-[#12131b]" id="pdf-interactive-sheet">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pb-4 border-b border-[#ece7e0]">
              <div class="sm:col-span-2">
                <label class="block font-label text-[11px] text-[#a54310] uppercase tracking-wider font-bold mb-1" for="titulo_lectura">Título de la Lectura</label>
                <input class="w-full px-3 py-2 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] font-headline font-bold text-sm text-[#12131b]"
                  id="titulo_lectura" name="titulo_lectura" required type="text" value="<?= e($form_titulo) ?>" />
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="block font-label text-[11px] text-[#64667a] uppercase tracking-wider font-bold mb-1" for="asignatura">Asignatura</label>
                  <input class="w-full px-2.5 py-2 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b]"
                    id="asignatura" name="asignatura" type="text" value="<?= e($form_asignatura) ?>" />
                </div>
                <div>
                  <label class="block font-label text-[11px] text-[#64667a] uppercase tracking-wider font-bold mb-1" for="pagina_marcador">Página</label>
                  <input class="w-full px-2.5 py-2 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b]"
                    id="pagina_marcador" min="1" name="pagina_marcador" type="number" value="<?= (int)$form_pagina ?>" />
                </div>
              </div>
            </div>

            <div class="flex flex-col gap-2">
              <label class="font-label text-xs uppercase tracking-wider text-[#64667a] font-bold" for="contenido_original">
                Texto de Estudio / Fragmento del Documento
              </label>
              <textarea class="w-full p-4 rounded-xl bg-[#fbf9f5] border border-[#e8e3dc] font-body text-sm sm:text-base leading-relaxed text-[#12131b] focus:outline-none focus:border-[#a54310]"
                id="contenido_original" name="contenido_original" rows="9"><?= e($form_original) ?></textarea>
            </div>

            <div class="flex flex-col gap-2">
              <label class="font-label text-xs uppercase tracking-wider text-[#64667a] font-bold" for="notas_destacadas">
                Notas &amp; Fragmentos Subrayados
              </label>
              <textarea class="w-full p-3.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-body text-xs sm:text-sm text-[#292524]"
                id="notas_destacadas" name="notas_destacadas" placeholder="Selecciona texto arriba y pulsa 'Guardar Selección en Notas' o escribe tus apuntes..." rows="3"><?= e($form_notas) ?></textarea>
            </div>
          </article>
        </section>

        <!-- PANEL DERECHO: Hub de Resumen IA, Cápsula y Quiz -->
        <aside class="w-full lg:w-[430px] shrink-0 flex flex-col gap-6 transition-all duration-300" id="pane-ai-hub">
          <div class="w-full bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-6 shadow-sm flex flex-col gap-5">
            <div class="flex items-center justify-between pb-3 border-b border-[#ece7e0]">
              <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#fdf3ee] border border-[#f5d5c6] flex items-center justify-center text-[#a54310]">
                  <span class="material-symbols-outlined text-[18px]">auto_awesome</span>
                </div>
                <h3 class="font-headline font-bold text-base sm:text-lg text-[#12131b]">Resumen Adaptativo</h3>
              </div>
              <span class="px-2.5 py-1 rounded-full text-[11px] font-label bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-bold">MySQL Sync</span>
            </div>

            <!-- Selector de Profundidad -->
            <div class="flex flex-col gap-1.5">
              <span class="font-label text-[11px] text-[#78716c] uppercase tracking-wider font-bold">Ajuste de Profundidad</span>
              <div class="grid grid-cols-3 gap-1 bg-[#f8f6f2] border border-[#e8e3dc] p-1 rounded-xl">
                <?php foreach (['concise' => 'Conciso', 'exam' => 'Intermedio', 'deep' => 'Extenso'] as $k => $lbl):
                    $act = ($form_profundidad === $k);
                ?>
                  <button class="summary-depth-btn py-1.5 px-2 rounded-lg font-label text-xs text-center transition-all <?= $act ? 'active bg-[#a54310] text-white font-semibold shadow-xs' : 'text-[#64667a] hover:text-[#12131b] font-medium' ?>"
                    data-level="<?= $k ?>" type="button"><?= $lbl ?></button>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Resumen Editable + Generador al Vuelo -->
            <div class="flex flex-col gap-2">
              <div class="flex items-center justify-between">
                <label class="font-label text-[11px] text-[#64667a] uppercase tracking-wider font-bold" for="resumen_generado">Síntesis de Lectura</label>
                <button class="font-label text-[11px] text-[#a54310] font-semibold hover:underline" id="btn-auto-summarize" type="button">Autogenerar del texto</button>
              </div>
              <textarea class="w-full p-3.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-body text-xs sm:text-sm text-[#12131b] leading-relaxed"
                id="resumen_generado" name="resumen_generado" rows="6"><?= e($form_resumen) ?></textarea>
            </div>

            <!-- Cápsula Mnemotécnica -->
            <div class="w-full bg-[#fdf3ee] border border-[#f5d5c6] rounded-xl p-3.5 flex flex-col gap-1.5">
              <label class="flex items-center gap-1.5 text-[#a54310] font-label text-[11px] font-bold uppercase tracking-wider" for="capsula_mnemotecnica">
                <span class="material-symbols-outlined text-[16px]">lightbulb</span>
                <span>Cápsula Mnemotécnica</span>
              </label>
              <input class="w-full px-2.5 py-1.5 rounded-lg bg-[#ffffff] border border-[#f5d5c6] font-body text-xs text-[#292524]"
                id="capsula_mnemotecnica" name="capsula_mnemotecnica" type="text" value="<?= e($form_capsula) ?>" />
            </div>

            <!-- Botón Guardar en MySQL -->
            <button class="w-full py-3 px-4 rounded-xl bg-[#a54310] hover:bg-[#87340b] text-white font-label text-xs font-bold uppercase tracking-wider shadow-sm flex items-center justify-center gap-2 transition-all" type="submit">
              <span class="material-symbols-outlined text-[18px]">save</span>
              <span>Guardar Lectura y Resumen</span>
            </button>

            <!-- Acciones de Voz y Copia -->
            <div class="flex items-center justify-between pt-2 border-t border-[#ece7e0]">
              <button class="flex items-center gap-1.5 text-[#a54310] hover:text-[#87340b] font-label text-xs font-semibold transition-colors" id="tts-summary-btn" type="button">
                <span class="material-symbols-outlined text-[17px]">volume_up</span>
                <span id="tts-label">Escuchar Resumen</span>
              </button>
              <button class="px-2.5 py-1 text-[#64667a] hover:text-[#12131b] rounded-lg hover:bg-[#f8f6f2] font-label text-xs font-medium flex items-center gap-1 transition-colors" id="copy-summary-btn" type="button">
                <span class="material-symbols-outlined text-[15px]">content_copy</span>
                <span id="copy-label">Copiar</span>
              </button>
            </div>
          </div>

          <?php if ($form_resumen_id > 0): ?>
          <!-- Tarjeta 2: Quiz Rápido de Comprensión conectado a MySQL -->
          <div class="w-full bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-6 shadow-sm flex flex-col gap-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#ece7e0]">
              <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[#a54310] text-[20px]">quiz</span>
                <h3 class="font-headline font-bold text-base text-[#12131b]">Comprobación Rápida</h3>
              </div>
              <span class="font-label text-xs font-bold text-[#a54310]">Aciertos: <?= $quiz_aciertos ?> / <?= $quiz_total ?></span>
            </div>
            <p class="font-body text-sm text-[#12131b] font-semibold">
              ¿Qué porcentaje aproximado de las fibras del fascículo corticoespinal decusa en el bulbo raquídeo?
            </p>
            <div class="flex flex-col gap-2 font-body text-xs">
              <label class="flex items-center gap-2 p-2.5 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] cursor-pointer">
                <input form="quiz-lectura-form" name="quiz_lectura_resp" type="radio" value="A" /> A) 50% aproximadamente
              </label>
              <label class="flex items-center gap-2 p-2.5 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] cursor-pointer">
                <input form="quiz-lectura-form" name="quiz_lectura_resp" type="radio" value="B" /> B) Entre el 85% y el 90%
              </label>
              <label class="flex items-center gap-2 p-2.5 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] cursor-pointer">
                <input form="quiz-lectura-form" name="quiz_lectura_resp" type="radio" value="C" /> C) El 100% de las fibras
              </label>
            </div>
            <button class="w-full py-2.5 rounded-xl bg-[#12131b] hover:bg-[#292524] text-white font-label text-xs font-semibold" form="quiz-lectura-form" type="submit">
              Comprobar y Registrar Acierto
            </button>
          </div>
          <?php endif; ?>
        </aside>
      </form>

      <?php if ($form_resumen_id > 0): ?>
        <form action="espacio_de_lectura_y_resumen.php" class="hidden" id="quiz-lectura-form" method="POST">
          <input name="accion" type="hidden" value="registrar_quiz_lectura" />
          <input name="resumen_id" type="hidden" value="<?= (int)$form_resumen_id ?>" />
        </form>
      <?php endif; ?>

      <!-- Historial de Lecturas y Resúmenes Guardados en MySQL -->
      <section class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="font-headline font-bold text-lg text-[#12131b]">Tus Lecturas y Resúmenes Guardados</h2>
          <span class="font-label text-xs text-[#64667a]"><?= count($resumenes_usuario) ?> registro(s)</span>
        </div>

        <?php if (empty($resumenes_usuario)): ?>
          <p class="font-body text-sm text-[#64667a]">Todavía no has guardado resúmenes. Edita el texto superior y presiona "Guardar Lectura y Resumen".</p>
        <?php else: ?>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($resumenes_usuario as $res): ?>
              <div class="p-4 rounded-xl bg-[#f8f6f2] border <?= (int)$res['id'] === (int)$form_resumen_id ? 'border-[#a54310]' : 'border-[#e8e3dc]' ?> flex flex-col justify-between gap-3">
                <div>
                  <div class="flex items-center justify-between gap-2 mb-1">
                    <span class="px-2 py-0.5 rounded bg-[#fdf3ee] text-[#a54310] font-label text-[10px] font-bold uppercase"><?= e($res['asignatura']) ?></span>
                    <span class="font-label text-[11px] text-[#64667a]">Pág. <?= (int)$res['pagina_marcador'] ?></span>
                  </div>
                  <h3 class="font-headline font-bold text-sm text-[#12131b] line-clamp-1"><?= e($res['titulo_lectura']) ?></h3>
                  <p class="font-body text-xs text-[#57534e] line-clamp-2 mt-1"><?= e($res['resumen_generado']) ?></p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-[#e8e3dc] font-label text-xs">
                  <a class="text-[#a54310] font-semibold hover:underline" href="espacio_de_lectura_y_resumen.php?resumen_id=<?= (int)$res['id'] ?>">Abrir</a>
                  <form action="espacio_de_lectura_y_resumen.php" method="POST" onsubmit="return confirm('¿Eliminar esta lectura?');">
                    <input name="accion" type="hidden" value="eliminar_resumen" />
                    <input name="resumen_id" type="hidden" value="<?= (int)$res['id'] ?>" />
                    <button class="text-[#ba1a1a] hover:underline font-semibold" type="submit">Eliminar</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script>
    (function () {
      const splitBtn = document.getElementById('view-mode-split');
      const pdfBtn = document.getElementById('view-mode-pdf');
      const focusBtn = document.getElementById('view-mode-focus');
      const docPane = document.getElementById('pane-document');
      const aiPane = document.getElementById('pane-ai-hub');
      const tabs = [splitBtn, pdfBtn, focusBtn];

      function setTabActive(activeTab) {
        tabs.forEach(t => {
          if (!t) return;
          t.classList.remove('bg-[#a54310]', 'text-white', 'shadow-xs', 'font-semibold');
          t.classList.add('text-[#64667a]', 'font-medium');
        });
        activeTab.classList.add('bg-[#a54310]', 'text-white', 'shadow-xs', 'font-semibold');
        activeTab.classList.remove('text-[#64667a]', 'font-medium');
      }

      splitBtn?.addEventListener('click', () => {
        setTabActive(splitBtn);
        docPane.classList.remove('hidden', 'w-full');
        docPane.classList.add('flex-1');
        aiPane.classList.remove('hidden', 'max-w-3xl', 'mx-auto');
        aiPane.classList.add('lg:w-[430px]');
      });
      pdfBtn?.addEventListener('click', () => {
        setTabActive(pdfBtn);
        docPane.classList.remove('hidden');
        docPane.classList.add('w-full');
        aiPane.classList.add('hidden');
      });
      focusBtn?.addEventListener('click', () => {
        setTabActive(focusBtn);
        docPane.classList.add('hidden');
        aiPane.classList.remove('hidden', 'lg:w-[430px]');
        aiPane.classList.add('w-full', 'max-w-3xl', 'mx-auto');
      });

      // Profundidad
      const depthInput = document.getElementById('input-profundidad');
      document.querySelectorAll('.summary-depth-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          document.querySelectorAll('.summary-depth-btn').forEach(b => {
            b.classList.remove('active', 'bg-[#a54310]', 'text-white', 'shadow-xs', 'font-semibold');
            b.classList.add('text-[#64667a]', 'font-medium');
          });
          btn.classList.add('active', 'bg-[#a54310]', 'text-white', 'shadow-xs', 'font-semibold');
          btn.classList.remove('text-[#64667a]', 'font-medium');
          if (depthInput) depthInput.value = btn.dataset.level;
        });
      });

      // Autogenerar resumen del texto
      document.getElementById('btn-auto-summarize')?.addEventListener('click', () => {
        const orig = document.getElementById('contenido_original')?.value.trim() || '';
        const resBox = document.getElementById('resumen_generado');
        const level = depthInput?.value || 'concise';
        if (!orig || !resBox) return;
        const sentences = orig.split(/(?<=[.!?])\s+/).filter(Boolean);
        const count = level === 'concise' ? 2 : (level === 'exam' ? 4 : 6);
        resBox.value = sentences.slice(0, count).map(s => '• ' + s).join('\n');
      });

      // Extraer selección de texto a notas
      document.getElementById('btn-extract-selection')?.addEventListener('click', () => {
        const ta = document.getElementById('contenido_original');
        const notes = document.getElementById('notas_destacadas');
        if (!ta || !notes) return;
        const sel = ta.value.substring(ta.selectionStart, ta.selectionEnd).trim();
        if (!sel) {
          alert('Selecciona primero un fragmento dentro del texto de estudio.');
          return;
        }
        notes.value = (notes.value ? notes.value + '\n' : '') + '• "' + sel + '"';
      });

      // Zoom
      let zoomCurrent = 100;
      const sheet = document.getElementById('pdf-interactive-sheet');
      const zoomLabel = document.getElementById('zoom-level-label');
      document.getElementById('zoom-in-btn')?.addEventListener('click', () => {
        if (zoomCurrent < 130) { zoomCurrent += 10; sheet.style.fontSize = zoomCurrent + '%'; zoomLabel.textContent = zoomCurrent + '%'; }
      });
      document.getElementById('zoom-out-btn')?.addEventListener('click', () => {
        if (zoomCurrent > 80) { zoomCurrent -= 10; sheet.style.fontSize = zoomCurrent + '%'; zoomLabel.textContent = zoomCurrent + '%'; }
      });

      // Copiar resumen
      document.getElementById('copy-summary-btn')?.addEventListener('click', () => {
        const txt = document.getElementById('resumen_generado')?.value || '';
        navigator.clipboard?.writeText(txt);
        document.getElementById('copy-label').textContent = '¡Copiado!';
        setTimeout(() => { document.getElementById('copy-label').textContent = 'Copiar'; }, 1800);
      });

      // Lectura en voz alta (Web Speech API)
      document.getElementById('tts-summary-btn')?.addEventListener('click', () => {
        if (!('speechSynthesis' in window)) return;
        const label = document.getElementById('tts-label');
        if (window.speechSynthesis.speaking) {
          window.speechSynthesis.cancel();
          label.textContent = 'Escuchar Resumen';
          return;
        }
        const txt = document.getElementById('resumen_generado')?.value || '';
        const utter = new SpeechSynthesisUtterance(txt);
        utter.lang = 'es-ES';
        utter.onend = () => { label.textContent = 'Escuchar Resumen'; };
        label.textContent = 'Detener Audio';
        window.speechSynthesis.speak(utter);
      });
    })();
  </script>
</body>
</html>
