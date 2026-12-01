<?php
/**
 * Módulo Biblioteca de Documentos y Material Académico (mis_documentos_academicos.php).
 * Permite subir archivos reales (PDF, EPUB, TXT, MD) o registrar material académico,
 * listar documentos desde MySQL, filtrar por carpeta/estado, mover a Papelera,
 * restaurar y descargar resúmenes en TXT.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

verificar_sesion();

$usuario_id    = (int)$_SESSION['usuario_id'];
$pagina_activa = 'documentos';
$mensaje_ok    = '';
$mensaje_err   = '';
$ver_papelera  = isset($_GET['papelera']) && $_GET['papelera'] === '1';

// 1. Descarga directa de resumen o contenido en TXT desde MySQL
if (isset($_GET['descargar_resumen'])) {
    $doc_id = (int)$_GET['descargar_resumen'];
    $stmt_d = $conexion->prepare("SELECT d.*, r.resumen_generado, r.capsula_mnemotecnica
                                  FROM documentos_academicos d
                                  LEFT JOIN resumenes_lectura r ON r.documento_id = d.id AND r.usuario_id = d.usuario_id
                                  WHERE d.id = ? AND d.usuario_id = ?
                                  ORDER BY r.fecha_actualizacion DESC LIMIT 1");
    $stmt_d->bind_param("ii", $doc_id, $usuario_id);
    $stmt_d->execute();
    $doc = $stmt_d->get_result()->fetch_assoc();
    $stmt_d->close();

    if ($doc) {
        $nombre_limpio = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($doc['nombre_archivo'], PATHINFO_FILENAME));
        $salida  = "WORQUIZ — Resumen Académico\r\n";
        $salida .= "====================================\r\n";
        $salida .= "Documento: " . $doc['titulo'] . "\r\n";
        $salida .= "Archivo:   " . $doc['nombre_archivo'] . "\r\n";
        $salida .= "Carpeta:   " . $doc['carpeta'] . "\r\n";
        $salida .= "Progreso:  " . $doc['pagina_actual'] . " / " . $doc['paginas_totales'] . " págs (" . $doc['progreso_porcentaje'] . "%)\r\n\r\n";
        if (!empty($doc['resumen_generado'])) {
            $salida .= "--- RESUMEN GUARDADO ---\r\n" . $doc['resumen_generado'] . "\r\n\r\n";
        }
        if (!empty($doc['capsula_mnemotecnica'])) {
            $salida .= "--- CÁPSULA MNEMOTÉCNICA ---\r\n" . $doc['capsula_mnemotecnica'] . "\r\n\r\n";
        }
        if (!empty($doc['contenido_texto'])) {
            $salida .= "--- TEXTO BASE ---\r\n" . $doc['contenido_texto'] . "\r\n";
        }
        if (empty($doc['resumen_generado']) && empty($doc['contenido_texto'])) {
            $salida .= "Este documento aún no tiene texto o resumen generado en el Espacio de Lectura.\r\n";
        }

        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nombre_limpio . '_resumen.txt"');
        echo $salida;
        exit;
    }
}

// 2. Procesar acciones POST (subir, mover a papelera, restaurar, eliminar definitivo)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'subir_documento') {
        $titulo          = trim($_POST['titulo'] ?? '');
        $carpeta         = trim($_POST['carpeta'] ?? 'General');
        $paginas_totales = max(1, (int)($_POST['paginas_totales'] ?? 20));
        $estado          = $_POST['estado'] ?? 'en_estudio';
        $contenido_texto = trim($_POST['contenido_texto'] ?? '');

        $carpetas_validas = ['Medicina', 'Derecho', 'Neurociencia', 'Computación', 'General'];
        if (!in_array($carpeta, $carpetas_validas, true)) {
            $carpeta = 'General';
        }
        if (!in_array($estado, ['en_estudio', 'resumen_listo', 'cuestionario'], true)) {
            $estado = 'en_estudio';
        }

        $nombre_archivo = '';
        $ruta_relativa  = null;
        $tamano_mb      = 0.50;

        if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
            $orig_name = basename($_FILES['archivo']['name']);
            $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
            $exts_permitidas = ['pdf', 'epub', 'txt', 'md'];

            if (!in_array($ext, $exts_permitidas, true)) {
                $mensaje_err = "Formato de archivo no permitido. Usa PDF, EPUB, TXT o MD.";
            } else {
                $dir_usuario = __DIR__ . '/uploads/documentos/' . $usuario_id;
                if (!is_dir($dir_usuario)) {
                    mkdir($dir_usuario, 0755, true);
                }
                $nombre_seguro = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $orig_name);
                $destino_fisico = $dir_usuario . '/' . $nombre_seguro;

                if (move_uploaded_file($_FILES['archivo']['tmp_name'], $destino_fisico)) {
                    $nombre_archivo = $orig_name;
                    $ruta_relativa  = 'uploads/documentos/' . $usuario_id . '/' . $nombre_seguro;
                    $tamano_mb      = max(0.01, round($_FILES['archivo']['size'] / 1048576, 2));

                    if ($titulo === '') {
                        $titulo = pathinfo($orig_name, PATHINFO_FILENAME);
                    }
                    if ($contenido_texto === '' && in_array($ext, ['txt', 'md'], true)) {
                        $contenido_texto = trim((string)file_get_contents($destino_fisico));
                    }
                } else {
                    $mensaje_err = "No se pudo guardar el archivo en el servidor.";
                }
            }
        } else {
            if ($titulo === '') {
                $mensaje_err = "Ingresa un título o selecciona un archivo para registrar.";
            } else {
                $nombre_archivo = preg_replace('/[^a-zA-Z0-9._-]/', '_', $titulo) . '.pdf';
            }
        }

        if ($mensaje_err === '') {
            $sql_ins = "INSERT INTO documentos_academicos
                        (usuario_id, titulo, nombre_archivo, ruta_archivo, carpeta, tamano_mb, paginas_totales, pagina_actual, progreso_porcentaje, estado, contenido_texto)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0, ?, ?)";
            $stmt_ins = $conexion->prepare($sql_ins);
            $stmt_ins->bind_param(
                "issssdiss",
                $usuario_id,
                $titulo,
                $nombre_archivo,
                $ruta_relativa,
                $carpeta,
                $tamano_mb,
                $paginas_totales,
                $estado,
                $contenido_texto
            );
            $stmt_ins->execute();
            $stmt_ins->close();

            header("Location: mis_documentos_academicos.php?msg=subido");
            exit;
        }
    } elseif ($accion === 'mover_papelera') {
        $doc_id = (int)($_POST['doc_id'] ?? 0);
        if ($doc_id > 0) {
            $stmt_mv = $conexion->prepare("UPDATE documentos_academicos SET en_papelera = 1 WHERE id = ? AND usuario_id = ?");
            $stmt_mv->bind_param("ii", $doc_id, $usuario_id);
            $stmt_mv->execute();
            $stmt_mv->close();
            header("Location: mis_documentos_academicos.php?msg=papelera");
            exit;
        }
    } elseif ($accion === 'eliminar_lote') {
        $doc_ids = $_POST['doc_ids'] ?? [];
        if (is_array($doc_ids) && !empty($doc_ids)) {
            $stmt_mv = $conexion->prepare("UPDATE documentos_academicos SET en_papelera = 1 WHERE id = ? AND usuario_id = ?");
            foreach ($doc_ids as $id_raw) {
                $did = (int)$id_raw;
                if ($did > 0) {
                    $stmt_mv->bind_param("ii", $did, $usuario_id);
                    $stmt_mv->execute();
                }
            }
            $stmt_mv->close();
            header("Location: mis_documentos_academicos.php?msg=lote");
            exit;
        }
    } elseif ($accion === 'restaurar') {
        $doc_id = (int)($_POST['doc_id'] ?? 0);
        if ($doc_id > 0) {
            $stmt_res = $conexion->prepare("UPDATE documentos_academicos SET en_papelera = 0 WHERE id = ? AND usuario_id = ?");
            $stmt_res->bind_param("ii", $doc_id, $usuario_id);
            $stmt_res->execute();
            $stmt_res->close();
            header("Location: mis_documentos_academicos.php?papelera=1&msg=restaurado");
            exit;
        }
    } elseif ($accion === 'eliminar_definitivo') {
        $doc_id = (int)($_POST['doc_id'] ?? 0);
        if ($doc_id > 0) {
            $stmt_f = $conexion->prepare("SELECT ruta_archivo FROM documentos_academicos WHERE id = ? AND usuario_id = ? LIMIT 1");
            $stmt_f->bind_param("ii", $doc_id, $usuario_id);
            $stmt_f->execute();
            $row_f = $stmt_f->get_result()->fetch_assoc();
            $stmt_f->close();

            if ($row_f && !empty($row_f['ruta_archivo'])) {
                $ruta_abs = __DIR__ . '/' . $row_f['ruta_archivo'];
                if (is_file($ruta_abs)) {
                    @unlink($ruta_abs);
                }
            }

            $stmt_del = $conexion->prepare("DELETE FROM documentos_academicos WHERE id = ? AND usuario_id = ?");
            $stmt_del->bind_param("ii", $doc_id, $usuario_id);
            $stmt_del->execute();
            $stmt_del->close();
            header("Location: mis_documentos_academicos.php?papelera=1&msg=borrado");
            exit;
        }
    }
}

// 3. Consultar documentos del usuario según vista (activos o papelera)
$flag_papelera = $ver_papelera ? 1 : 0;
$sql_docs = "SELECT d.*,
                    (SELECT COUNT(*) FROM resumenes_lectura r WHERE r.documento_id = d.id AND r.usuario_id = d.usuario_id) AS total_resumenes
             FROM documentos_academicos d
             WHERE d.usuario_id = ? AND d.en_papelera = ?
             ORDER BY d.fecha_subida DESC";
$stmt_docs = $conexion->prepare($sql_docs);
$stmt_docs->bind_param("ii", $usuario_id, $flag_papelera);
$stmt_docs->execute();
$documentos = $stmt_docs->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_docs->close();

// Conteo por carpeta para el filtro y estadísticas
$stmt_cnt = $conexion->prepare("SELECT carpeta, COUNT(*) AS total FROM documentos_academicos WHERE usuario_id = ? AND en_papelera = 0 GROUP BY carpeta");
$stmt_cnt->bind_param("i", $usuario_id);
$stmt_cnt->execute();
$res_cnt = $stmt_cnt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_cnt->close();

$carpetas_conteo = [];
$total_activos = 0;
foreach ($res_cnt as $c) {
    $carpetas_conteo[$c['carpeta']] = (int)$c['total'];
    $total_activos += (int)$c['total'];
}

$stmt_trash = $conexion->prepare("SELECT COUNT(*) AS total FROM documentos_academicos WHERE usuario_id = ? AND en_papelera = 1");
$stmt_trash->bind_param("i", $usuario_id);
$stmt_trash->execute();
$total_papelera = (int)($stmt_trash->get_result()->fetch_assoc()['total'] ?? 0);
$stmt_trash->close();

$mensajes_ok = [
    'subido'     => 'Documento registrado y guardado en MySQL correctamente.',
    'papelera'   => 'Documento movido a la Papelera.',
    'lote'       => 'Documentos seleccionados movidos a la Papelera.',
    'restaurado' => 'Documento restaurado a tu biblioteca activa.',
    'borrado'    => 'Documento eliminado permanentemente.'
];
if (isset($_GET['msg']) && isset($mensajes_ok[$_GET['msg']])) {
    $mensaje_ok = $mensajes_ok[$_GET['msg']];
}
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <meta content="web_standard" name="shell-type" />
  <title>WORQUIZ — Biblioteca de Documentos y Material Académico</title>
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
    <div class="max-w-7xl mx-auto px-6 lg:px-12 py-10 flex flex-col gap-8">
      <!-- Encabezado de Biblioteca -->
      <div
        class="relative overflow-hidden bg-[#ffffff] border border-[#e8e3dc] p-6 sm:p-8 rounded-2xl shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="space-y-2 max-w-3xl relative z-10">
          <div class="flex flex-wrap items-center gap-2 font-label text-xs">
            <span
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] text-[11px] font-bold uppercase tracking-wider">
              <span class="w-1.5 h-1.5 rounded-full bg-[#a54310]"></span>
              Repositorio Inteligente • MySQL Sync
            </span>
            <span class="text-[#64667a] font-medium"><?= $total_activos ?> documento(s) • <?= count($carpetas_conteo) ?> carpeta(s)</span>
          </div>
          <h1 class="font-headline font-bold text-2xl sm:text-3xl md:text-4xl text-[#12131b] tracking-tight">
            Biblioteca de Documentos &amp; Material Académico
          </h1>
          <p class="font-body text-sm sm:text-base text-[#57534e] leading-relaxed">
            Centraliza tus lecturas, sube archivos PDF/EPUB/TXT y conéctalos directamente con el Espacio de Lectura y Resumen IA.
          </p>
        </div>

        <!-- Acciones Rápidas -->
        <div class="flex flex-wrap items-center gap-3 shrink-0 relative z-10">
          <a class="px-4 py-2.5 bg-[#f8f6f2] hover:bg-[#f0ebe3] border border-[#e8e3dc] text-[#12131b] font-label text-xs sm:text-sm font-semibold rounded-xl flex items-center gap-2 transition-all"
            href="mis_documentos_academicos.php<?= $ver_papelera ? '' : '?papelera=1' ?>">
            <span class="material-symbols-outlined text-[18px] text-[#a54310]"><?= $ver_papelera ? 'folder_open' : 'delete' ?></span>
            <span><?= $ver_papelera ? 'Ver Activos (' . $total_activos . ')' : 'Papelera (' . $total_papelera . ')' ?></span>
          </a>
          <button
            class="px-5 py-2.5 bg-[#a54310] hover:bg-[#87340b] text-white font-label text-xs sm:text-sm font-semibold rounded-xl shadow-md flex items-center gap-2 transition-all"
            id="btn-toggle-upload" type="button">
            <span class="material-symbols-outlined text-[18px]">cloud_upload</span>
            <span>Subir / Registrar Documento</span>
          </button>
        </div>

        <div class="absolute -right-8 -top-8 w-44 h-44 rounded-full bg-[#ffdbcd]/35 blur-2xl pointer-events-none"></div>
      </div>

      <?php if ($mensaje_ok !== ''): ?>
        <div class="p-4 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] text-[#7d2d00] font-label text-xs font-semibold flex items-center justify-between gap-2">
          <span class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">check_circle</span><?= e($mensaje_ok) ?></span>
          <button onclick="this.parentElement.remove()" type="button"><span class="material-symbols-outlined text-[16px]">close</span></button>
        </div>
      <?php endif; ?>

      <?php if ($mensaje_err !== ''): ?>
        <div class="p-4 rounded-xl bg-[#ffdad6] border border-[#ba1a1a]/30 text-[#93000a] font-label text-xs font-semibold flex items-center justify-between gap-2">
          <span class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">error</span><?= e($mensaje_err) ?></span>
          <button onclick="this.parentElement.remove()" type="button"><span class="material-symbols-outlined text-[16px]">close</span></button>
        </div>
      <?php endif; ?>

      <!-- Formulario Real de Subida y Registro de Documento -->
      <section class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-6 sm:p-8 shadow-sm relative overflow-hidden" id="upload-panel">
        <form action="mis_documentos_academicos.php" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" enctype="multipart/form-data" method="POST">
          <input name="accion" type="hidden" value="subir_documento" />

          <!-- Caja de Carga -->
          <div class="lg:col-span-5 bg-[#f8f6f2] border-2 border-dashed border-[#ded8cf] hover:border-[#a54310]/60 rounded-2xl p-6 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-[#fdf3ee]/40 transition-all"
            id="dropzone-box">
            <div class="w-12 h-12 rounded-2xl bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] flex items-center justify-center mb-3">
              <span class="material-symbols-outlined text-[26px]">upload_file</span>
            </div>
            <p class="font-headline font-bold text-sm sm:text-base text-[#12131b]" id="dropzone-title">
              Haz clic aquí para adjuntar un archivo (opcional)
            </p>
            <p class="font-body text-xs text-[#57534e] mt-1">
              Soporta PDF, EPUB, TXT o MD. También puedes registrar un documento pegando el texto de estudio.
            </p>
            <input accept=".pdf,.epub,.txt,.md" class="hidden" id="file-input-hidden" name="archivo" type="file" />
            <div class="flex flex-wrap items-center justify-center gap-2 mt-4">
              <span class="px-2.5 py-0.5 rounded-md bg-[#ffffff] border border-[#e8e3dc] font-label text-[11px] font-bold text-[#12131b]">PDF / EPUB</span>
              <span class="px-2.5 py-0.5 rounded-md bg-[#fdf3ee] border border-[#f5d5c6] font-label text-[11px] font-bold text-[#a54310]">TXT / MD</span>
            </div>
          </div>

          <!-- Campos del Documento en MySQL -->
          <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2 flex flex-col gap-1.5">
              <label class="font-label text-xs font-bold text-[#12131b] uppercase tracking-wider" for="doc-title">Título del Documento</label>
              <input class="w-full px-3.5 py-2.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-body text-sm text-[#12131b] focus:outline-none focus:border-[#a54310]"
                id="doc-title" name="titulo" placeholder="Ej. Neuroanatomía Clínica — Fascículo Corticoespinal" type="text" />
            </div>

            <div class="flex flex-col gap-1.5">
              <label class="font-label text-xs font-bold text-[#12131b] uppercase tracking-wider" for="doc-folder">Carpeta / Disciplina</label>
              <select class="w-full px-3.5 py-2.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b] focus:outline-none focus:border-[#a54310]"
                id="doc-folder" name="carpeta">
                <option value="Medicina">Medicina</option>
                <option value="Neurociencia">Neurociencia</option>
                <option value="Derecho">Derecho</option>
                <option value="Computación">Computación</option>
                <option selected value="General">General</option>
              </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div class="flex flex-col gap-1.5">
                <label class="font-label text-xs font-bold text-[#12131b] uppercase tracking-wider" for="doc-pages">Páginas</label>
                <input class="w-full px-3 py-2.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b]"
                  id="doc-pages" min="1" name="paginas_totales" type="number" value="24" />
              </div>
              <div class="flex flex-col gap-1.5">
                <label class="font-label text-xs font-bold text-[#12131b] uppercase tracking-wider" for="doc-state">Estado</label>
                <select class="w-full px-2.5 py-2.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b]"
                  id="doc-state" name="estado">
                  <option value="en_estudio">En Estudio</option>
                  <option value="resumen_listo">Resumen Listo</option>
                  <option value="cuestionario">Cuestionario</option>
                </select>
              </div>
            </div>

            <div class="sm:col-span-2 flex flex-col gap-1.5">
              <label class="font-label text-xs font-bold text-[#12131b] uppercase tracking-wider" for="doc-text">Texto Base para Lectura y Resumen (Opcional)</label>
              <textarea class="w-full px-3.5 py-2.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-body text-xs text-[#12131b] focus:outline-none focus:border-[#a54310]"
                id="doc-text" name="contenido_texto" placeholder="Pega aquí apuntes o fragmentos clave para analizarlos en el Espacio de Lectura..." rows="3"></textarea>
            </div>

            <div class="sm:col-span-2 flex justify-end">
              <button class="px-6 py-2.5 bg-[#a54310] hover:bg-[#87340b] text-white font-label text-xs font-bold uppercase tracking-wider rounded-xl shadow-sm flex items-center gap-2 transition-all" type="submit">
                <span class="material-symbols-outlined text-[18px]">save</span>
                <span>Guardar Documento en MySQL</span>
              </button>
            </div>
          </div>
        </form>
      </section>

      <!-- Barra de Filtros y Búsqueda -->
      <div
        class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-4 sm:p-5 shadow-sm flex flex-col xl:flex-row gap-4 items-center justify-between">
        <div class="relative w-full xl:w-96">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[#64667a] text-[18px]">manage_search</span>
          <input
            class="w-full h-10 pl-9 pr-3 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] text-[#12131b] font-body text-sm placeholder:text-[#64667a] focus:outline-none focus:ring-2 focus:ring-[#a54310] focus:bg-[#ffffff] transition-all"
            id="table-search" placeholder="Buscar por título o asignatura..." type="text" />
        </div>

        <div class="flex flex-wrap items-center gap-3 w-full xl:w-auto justify-start xl:justify-end">
          <div class="flex items-center gap-1.5 bg-[#f8f6f2] border border-[#e8e3dc] px-3 py-1.5 rounded-xl">
            <span class="material-symbols-outlined text-[18px] text-[#64667a]">folder_open</span>
            <select class="bg-transparent border-0 p-0 font-label text-xs font-semibold text-[#12131b] focus:ring-0 cursor-pointer pr-6" id="folder-filter">
              <option value="all">Todas las carpetas (<?= count($documentos) ?>)</option>
              <?php foreach ($carpetas_conteo as $carp => $cnt): ?>
                <option value="<?= e($carp) ?>"><?= e($carp) ?> (<?= $cnt ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="inline-flex flex-wrap p-1 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs gap-1">
            <button class="filter-btn active px-3 py-1.5 rounded-lg bg-[#a54310] text-white font-semibold shadow-xs transition-all" data-filter="all" type="button">Todos</button>
            <button class="filter-btn px-3 py-1.5 rounded-lg text-[#64667a] hover:text-[#12131b] font-medium transition-all" data-filter="resumen_listo" type="button">Resumen Listo</button>
            <button class="filter-btn px-3 py-1.5 rounded-lg text-[#64667a] hover:text-[#12131b] font-medium transition-all" data-filter="cuestionario" type="button">Cuestionario</button>
            <button class="filter-btn px-3 py-1.5 rounded-lg text-[#64667a] hover:text-[#12131b] font-medium transition-all" data-filter="en_estudio" type="button">En Estudio</button>
          </div>
        </div>
      </div>

      <!-- Tabla de Documentos -->
      <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl shadow-sm overflow-hidden">
        <form action="mis_documentos_academicos.php" id="bulk-delete-form" method="POST">
          <input name="accion" type="hidden" value="eliminar_lote" />
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-[#f8f6f2] border-b border-[#e8e3dc] text-[#64667a] font-label text-[11px] font-bold uppercase tracking-wider">
                  <th class="py-3.5 pl-5 pr-2 w-10 text-center">
                    <input class="w-4 h-4 rounded text-[#a54310] accent-[#a54310] cursor-pointer" id="master-checkbox" type="checkbox" />
                  </th>
                  <th class="py-3.5 px-4">Documento &amp; Carpeta</th>
                  <th class="py-3.5 px-4">Progreso Lectura</th>
                  <th class="py-3.5 px-4">Estado</th>
                  <th class="py-3.5 px-4">Resúmenes</th>
                  <th class="py-3.5 px-4 text-right pr-5">Acciones</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[#ece7e0] font-body text-sm text-[#12131b]" id="document-table-body">
                <?php if (empty($documentos)): ?>
                  <tr>
                    <td class="py-10 px-6 text-center text-[#64667a] font-body text-sm" colspan="6">
                      <?= $ver_papelera ? 'La papelera está vacía.' : 'Aún no tienes documentos registrados. Sube un archivo o registra tu primer tema arriba.' ?>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($documentos as $doc):
                      $estado_badge = [
                          'en_estudio'    => ['En Estudio', 'bg-[#f8f6f2] text-[#57534e]'],
                          'resumen_listo' => ['Resumen Listo', 'bg-[#fdf3ee] text-[#a54310]'],
                          'cuestionario'  => ['Cuestionario', 'bg-emerald-50 text-emerald-700']
                      ][$doc['estado']] ?? ['En Estudio', 'bg-[#f8f6f2] text-[#57534e]'];
                  ?>
                    <tr class="doc-row hover:bg-[#f8f6f2]/70 transition-colors"
                      data-folder="<?= e($doc['carpeta']) ?>"
                      data-state="<?= e($doc['estado']) ?>">
                      <td class="py-4 pl-5 pr-2 text-center align-middle">
                        <input class="row-checkbox w-4 h-4 rounded accent-[#a54310] cursor-pointer" name="doc_ids[]" type="checkbox" value="<?= (int)$doc['id'] ?>" />
                      </td>
                      <td class="py-4 px-4">
                        <div class="flex items-center gap-3.5">
                          <div class="w-11 h-14 rounded-lg bg-[#fdf3ee] border border-[#f5d5c6] shrink-0 flex items-center justify-center text-[#a54310]">
                            <span class="material-symbols-outlined text-[24px]">description</span>
                          </div>
                          <div>
                            <div class="flex flex-wrap items-center gap-2">
                              <a class="font-headline font-bold text-xs sm:text-sm text-[#12131b] hover:text-[#a54310] transition-colors"
                                href="espacio_de_lectura_y_resumen.php?doc_id=<?= (int)$doc['id'] ?>">
                                <?= e($doc['titulo']) ?>
                              </a>
                              <span class="px-2 py-0.5 rounded-md font-label text-[11px] bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-bold">
                                <?= e($doc['carpeta']) ?>
                              </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-[#64667a] font-label text-[11px] mt-1">
                              <span><?= e($doc['nombre_archivo']) ?></span>
                              <span>•</span>
                              <span><?= number_format((float)$doc['tamano_mb'], 2) ?> MB</span>
                              <span>•</span>
                              <span><?= e(date('d/m/Y', strtotime($doc['fecha_subida']))) ?></span>
                            </div>
                          </div>
                        </div>
                      </td>
                      <td class="py-4 px-4">
                        <div class="w-36">
                          <div class="flex justify-between font-label text-[11px] text-[#64667a] mb-1">
                            <span>Pág. <?= (int)$doc['pagina_actual'] ?> de <?= (int)$doc['paginas_totales'] ?></span>
                            <span class="font-bold text-[#12131b]"><?= (int)$doc['progreso_porcentaje'] ?>%</span>
                          </div>
                          <div class="w-full bg-[#e8e3dc] h-1.5 rounded-full overflow-hidden">
                            <div class="bg-[#a54310] h-full rounded-full" style="width: <?= (int)$doc['progreso_porcentaje'] ?>%;"></div>
                          </div>
                        </div>
                      </td>
                      <td class="py-4 px-4">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-[#e8e3dc] font-label text-xs font-semibold <?= $estado_badge[1] ?>">
                          <?= e($estado_badge[0]) ?>
                        </span>
                      </td>
                      <td class="py-4 px-4">
                        <span class="font-label text-xs font-semibold text-[#12131b]">
                          <?= (int)$doc['total_resumenes'] ?> resumen(es)
                        </span>
                      </td>
                      <td class="py-4 px-4 pr-5 text-right">
                        <div class="flex items-center justify-end gap-1">
                          <?php if (!$ver_papelera): ?>
                            <a class="p-1.5 rounded-lg hover:bg-[#fdf3ee] text-[#64667a] hover:text-[#a54310] transition-colors"
                              href="espacio_de_lectura_y_resumen.php?doc_id=<?= (int)$doc['id'] ?>" title="Abrir en Espacio de Lectura">
                              <span class="material-symbols-outlined text-[20px]">auto_stories</span>
                            </a>
                            <a class="p-1.5 rounded-lg hover:bg-[#f8f6f2] text-[#64667a] hover:text-[#12131b] transition-colors"
                              href="mis_documentos_academicos.php?descargar_resumen=<?= (int)$doc['id'] ?>" title="Descargar Resumen TXT">
                              <span class="material-symbols-outlined text-[20px]">download</span>
                            </a>
                            <button class="p-1.5 rounded-lg hover:bg-[#ffdad6]/50 text-[#64667a] hover:text-[#ba1a1a] transition-colors"
                              onclick="enviarAccionDoc('mover_papelera', <?= (int)$doc['id'] ?>)" title="Mover a Papelera" type="button">
                              <span class="material-symbols-outlined text-[20px]">delete</span>
                            </button>
                          <?php else: ?>
                            <button class="px-2.5 py-1 rounded-lg bg-[#fdf3ee] text-[#a54310] font-label text-xs font-semibold"
                              onclick="enviarAccionDoc('restaurar', <?= (int)$doc['id'] ?>)" type="button">Restaurar</button>
                            <button class="px-2.5 py-1 rounded-lg bg-[#ffdad6] text-[#93000a] font-label text-xs font-semibold"
                              onclick="if(confirm('¿Eliminar permanentemente?')) enviarAccionDoc('eliminar_definitivo', <?= (int)$doc['id'] ?>)" type="button">Borrar</button>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </form>

        <!-- Pie de Tabla -->
        <div class="px-6 py-3.5 bg-[#f8f6f2] border-t border-[#e8e3dc] flex flex-col sm:flex-row justify-between items-center gap-3">
          <span class="font-label text-xs text-[#64667a]">Mostrando <?= count($documentos) ?> documento(s) en <?= $ver_papelera ? 'Papelera' : 'Biblioteca Activa' ?></span>
        </div>
      </div>

      <!-- Formulario auxiliar para acciones por fila -->
      <form action="mis_documentos_academicos.php" class="hidden" id="doc-row-action-form" method="POST">
        <input id="doc-action-name" name="accion" type="hidden" value="" />
        <input id="doc-action-id" name="doc_id" type="hidden" value="" />
      </form>
    </div>

    <!-- Barra Flotante de Selección Múltiple -->
    <div
      class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-[#12131b] text-white rounded-2xl shadow-2xl px-5 py-3.5 flex flex-wrap items-center gap-4 z-50 transition-all duration-300 transform translate-y-24 opacity-0 pointer-events-none border border-white/10"
      id="bulk-action-bar">
      <div class="flex items-center gap-2">
        <span class="w-6 h-6 rounded-full bg-[#a54310] text-white flex items-center justify-center font-label text-xs font-bold" id="selected-count">0</span>
        <span class="font-label text-xs font-semibold">documentos seleccionados</span>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button class="px-3 py-1.5 rounded-xl bg-[#ba1a1a]/80 hover:bg-[#ba1a1a] text-white font-label text-xs font-semibold flex items-center gap-1.5 transition-all"
          onclick="document.getElementById('bulk-delete-form').submit();" type="button">
          <span class="material-symbols-outlined text-[16px]">delete</span>
          <span>Mover a Papelera</span>
        </button>
      </div>
      <button class="text-white/70 hover:text-white ml-1" id="btn-clear-selection" type="button">
        <span class="material-symbols-outlined text-[18px]">close</span>
      </button>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script>
    function enviarAccionDoc(accion, id) {
      document.getElementById('doc-action-name').value = accion;
      document.getElementById('doc-action-id').value = id;
      document.getElementById('doc-row-action-form').submit();
    }

    (function () {
      const toggleBtn = document.getElementById('btn-toggle-upload');
      const uploadPanel = document.getElementById('upload-panel');
      toggleBtn?.addEventListener('click', () => {
        uploadPanel?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        document.getElementById('doc-title')?.focus();
      });

      const dropzone = document.getElementById('dropzone-box');
      const fileInput = document.getElementById('file-input-hidden');
      const dropTitle = document.getElementById('dropzone-title');
      const docTitle  = document.getElementById('doc-title');

      dropzone?.addEventListener('click', () => fileInput?.click());
      fileInput?.addEventListener('change', () => {
        const f = fileInput.files?.[0];
        if (f) {
          if (dropTitle) dropTitle.textContent = 'Archivo seleccionado: ' + f.name;
          if (docTitle && !docTitle.value.trim()) {
            docTitle.value = f.name.replace(/\.[^/.]+$/, '');
          }
        }
      });

      // Filtros en vivo
      const filterBtns = document.querySelectorAll('.filter-btn');
      const folderFilter = document.getElementById('folder-filter');
      const searchInput = document.getElementById('table-search');

      function applyFilters() {
        const activeBtn = document.querySelector('.filter-btn.active');
        const activeFilter = activeBtn ? activeBtn.dataset.filter : 'all';
        const selectedFolder = folderFilter ? folderFilter.value : 'all';
        const searchQuery = searchInput ? searchInput.value.toLowerCase().trim() : '';

        document.querySelectorAll('.doc-row').forEach(row => {
          const folderMatch = selectedFolder === 'all' || row.dataset.folder === selectedFolder;
          const stateMatch = activeFilter === 'all' || row.dataset.state === activeFilter;
          const textMatch = searchQuery === '' || row.innerText.toLowerCase().includes(searchQuery);
          row.style.display = (folderMatch && stateMatch && textMatch) ? '' : 'none';
        });
      }

      filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
          filterBtns.forEach(b => {
            b.classList.remove('active', 'bg-[#a54310]', 'text-white', 'font-semibold', 'shadow-xs');
            b.classList.add('text-[#64667a]', 'font-medium');
          });
          btn.classList.add('active', 'bg-[#a54310]', 'text-white', 'font-semibold', 'shadow-xs');
          btn.classList.remove('text-[#64667a]', 'font-medium');
          applyFilters();
        });
      });

      folderFilter?.addEventListener('change', applyFilters);
      searchInput?.addEventListener('input', applyFilters);

      // Selección múltiple
      const masterCheck = document.getElementById('master-checkbox');
      const bulkBar = document.getElementById('bulk-action-bar');
      const selectedCountLabel = document.getElementById('selected-count');

      function updateBulkBar() {
        const checks = Array.from(document.querySelectorAll('.row-checkbox'));
        const count = checks.filter(c => c.checked).length;
        if (count > 0) {
          selectedCountLabel.textContent = count;
          bulkBar.classList.remove('translate-y-24', 'opacity-0', 'pointer-events-none');
          bulkBar.classList.add('translate-y-0', 'opacity-100');
        } else {
          bulkBar.classList.add('translate-y-24', 'opacity-0', 'pointer-events-none');
          bulkBar.classList.remove('translate-y-0', 'opacity-100');
        }
      }

      masterCheck?.addEventListener('change', () => {
        document.querySelectorAll('.row-checkbox').forEach(c => c.checked = masterCheck.checked);
        updateBulkBar();
      });

      document.getElementById('document-table-body')?.addEventListener('change', e => {
        if (e.target.classList.contains('row-checkbox')) updateBulkBar();
      });

      document.getElementById('btn-clear-selection')?.addEventListener('click', () => {
        if (masterCheck) masterCheck.checked = false;
        document.querySelectorAll('.row-checkbox').forEach(c => c.checked = false);
        updateBulkBar();
      });
    })();
  </script>
</body>
</html>
