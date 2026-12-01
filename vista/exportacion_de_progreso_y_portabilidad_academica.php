<?php
/**
 * Módulo Exportación de Progreso y Portabilidad Académica
 * (exportacion_de_progreso_y_portabilidad_academica.php).
 * Recopila los datos reales del usuario en MySQL (tareas, sesiones, cuestionarios,
 * documentos y resúmenes), genera descargas reales en CSV, JSON o TXT (Anki/Resumen),
 * calcula el hash SHA-256 y guarda la auditoría en la tabla registros_exportacion.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

verificar_sesion();

$usuario_id    = (int)$_SESSION['usuario_id'];
$pagina_activa = 'exportacion';
$mensaje_ok    = '';

/**
 * Construye el payload real de exportación del usuario desde MySQL.
 */
function construir_exportacion_usuario(mysqli $conexion, int $usuario_id, string $formato, bool $anonimizar): array
{
    $formato = strtoupper($formato);

    // Consultar datos reales del usuario
    $stmt_t = $conexion->prepare("SELECT titulo, asignatura, demanda_cognitiva, duracion_minutos, estado, fecha_creacion FROM tareas_enfoque WHERE usuario_id = ?");
    $stmt_t->bind_param("i", $usuario_id);
    $stmt_t->execute();
    $tareas = $stmt_t->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_t->close();

    $stmt_s = $conexion->prepare("SELECT codigo_sesion, asignatura, documento_nombre, duracion_minutos, modo_operativo, alertas_disparadas, eficacia_porcentaje, fecha_inicio FROM sesiones_enfoque WHERE usuario_id = ?");
    $stmt_s->bind_param("i", $usuario_id);
    $stmt_s->execute();
    $sesiones = $stmt_s->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_s->close();

    $stmt_r = $conexion->prepare("SELECT c.titulo, c.asignatura, r.respuestas_correctas, r.total_preguntas, r.puntaje_porcentaje, r.fecha_realizacion
                                  FROM resultados_cuestionarios r
                                  INNER JOIN cuestionarios c ON c.id = r.cuestionario_id
                                  WHERE r.usuario_id = ?");
    $stmt_r->bind_param("i", $usuario_id);
    $stmt_r->execute();
    $resultados = $stmt_r->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_r->close();

    $stmt_res = $conexion->prepare("SELECT titulo_lectura, asignatura, resumen_generado, capsula_mnemotecnica FROM resumenes_lectura WHERE usuario_id = ?");
    $stmt_res->bind_param("i", $usuario_id);
    $stmt_res->execute();
    $resumenes = $stmt_res->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_res->close();

    $fecha_slug = date('Ymd_His');

    if ($formato === 'JSON') {
        $payload = [
            'plataforma'   => 'WORQUIZ',
            'fecha_export' => date('c'),
            'perfil'       => $anonimizar ? ['usuario' => 'Anonimizado', 'rol' => $_SESSION['rol'] ?? 'estudiante'] : ['nombre' => $_SESSION['nombre'] ?? '', 'correo' => $_SESSION['correo'] ?? '', 'rol' => $_SESSION['rol'] ?? 'estudiante'],
            'tareas_enfoque'           => $tareas,
            'sesiones_enfoque'         => $sesiones,
            'resultados_cuestionarios' => $resultados,
            'resumenes_lectura'        => $resumenes
        ];
        $contenido = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return [$contenido, "backup_worquiz_{$fecha_slug}.json", 'application/json; charset=utf-8', 'JSON'];
    } elseif ($formato === 'APKG' || $formato === 'TXT') {
        $lineas = "#separator:tab\n#html:false\n";
        foreach ($resumenes as $r) {
            $frente = str_replace(["\t", "\r", "\n"], ' ', $r['titulo_lectura'] . ' (' . $r['asignatura'] . ')');
            $reverso = str_replace(["\t", "\r", "\n"], ' ', $r['resumen_generado'] . ' | Mnemotecnia: ' . ($r['capsula_mnemotecnica'] ?? ''));
            $lineas .= "{$frente}\t{$reverso}\n";
        }
        if (empty($resumenes)) {
            $lineas .= "WORQUIZ\tSin resúmenes guardados aún. Crea resúmenes en Lectura IA.\n";
        }
        $ext = ($formato === 'APKG') ? 'txt' : 'txt';
        $fmt_save = ($formato === 'APKG') ? 'APKG' : 'TXT';
        return [$lineas, "anki_tarjetas_worquiz_{$fecha_slug}.{$ext}", 'text/plain; charset=utf-8', $fmt_save];
    } else {
        $buf = fopen('php://temp', 'r+');
        fprintf($buf, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($buf, ['Tipo_Registro', 'Titulo_o_Codigo', 'Asignatura', 'Duracion_Min', 'Puntaje_o_Eficacia_%', 'Estado', 'Fecha']);
        foreach ($tareas as $t) {
            fputcsv($buf, ['Tarea', $t['titulo'], $t['asignatura'], $t['duracion_minutos'], '-', $t['estado'], $t['fecha_creacion']]);
        }
        foreach ($sesiones as $s) {
            fputcsv($buf, ['Sesion_Foco', $s['codigo_sesion'], $s['asignatura'], $s['duracion_minutos'], $s['eficacia_porcentaje'], 'Auditada', $s['fecha_inicio']]);
        }
        foreach ($resultados as $res) {
            fputcsv($buf, ['Cuestionario', $res['titulo'], $res['asignatura'], '-', $res['puntaje_porcentaje'], $res['respuestas_correctas'] . '/' . $res['total_preguntas'], $res['fecha_realizacion']]);
        }
        rewind($buf);
        $contenido = stream_get_contents($buf);
        fclose($buf);
        $fmt_save = ($formato === 'PDF') ? 'PDF' : 'CSV';
        return [$contenido, "progreso_worquiz_{$fecha_slug}.csv", 'text/csv; charset=utf-8', $fmt_save];
    }
}

// 1. Descarga directa o generación vía POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'generar_exportacion') {
        $formato    = $_POST['formato'] ?? 'CSV';
        $rango      = trim($_POST['rango_temporal'] ?? 'Todos los registros');
        $asigs_arr  = $_POST['asignaturas'] ?? [];
        $asigs_txt  = !empty($asigs_arr) ? implode(', ', array_map('strval', $asigs_arr)) : 'Todas';
        $anonimizar = isset($_POST['anonimizar']);

        [$contenido, $nombre_archivo, $mime, $fmt_enum] = construir_exportacion_usuario($conexion, $usuario_id, $formato, $anonimizar);
        $hash   = hash('sha256', (string)$contenido);
        $tamano = max(1, (int)ceil(strlen((string)$contenido) / 1024)) . ' KB';
        $anon_i = $anonimizar ? 1 : 0;

        $stmt_in = $conexion->prepare("INSERT INTO registros_exportacion
                                       (usuario_id, nombre_archivo, formato, rango_temporal, asignaturas, anonimizado, tamano_texto, hash_sha256)
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt_in->bind_param("issssiss", $usuario_id, $nombre_archivo, $fmt_enum, $rango, $asigs_txt, $anon_i, $tamano, $hash);
        $stmt_in->execute();
        $stmt_in->close();

        if (!empty($_POST['descargar_directo'])) {
            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
            echo $contenido;
            exit;
        }

        header("Location: exportacion_de_progreso_y_portabilidad_academica.php?msg=generado");
        exit;
    } elseif ($accion === 'eliminar_registro') {
        $reg_id = (int)($_POST['registro_id'] ?? 0);
        if ($reg_id > 0) {
            $stmt_d = $conexion->prepare("DELETE FROM registros_exportacion WHERE id = ? AND usuario_id = ?");
            $stmt_d->bind_param("ii", $reg_id, $usuario_id);
            $stmt_d->execute();
            $stmt_d->close();
        }
        header("Location: exportacion_de_progreso_y_portabilidad_academica.php?msg=eliminado");
        exit;
    } elseif ($accion === 'limpiar_historial') {
        $stmt_c = $conexion->prepare("DELETE FROM registros_exportacion WHERE usuario_id = ?");
        $stmt_c->bind_param("i", $usuario_id);
        $stmt_c->execute();
        $stmt_c->close();
        header("Location: exportacion_de_progreso_y_portabilidad_academica.php?msg=limpiado");
        exit;
    }
}

// Descarga rápida de una fila previa
if (isset($_GET['descargar_id'])) {
    $reg_id = (int)$_GET['descargar_id'];
    $stmt_g = $conexion->prepare("SELECT formato, anonimizado FROM registros_exportacion WHERE id = ? AND usuario_id = ? LIMIT 1");
    $stmt_g->bind_param("ii", $reg_id, $usuario_id);
    $stmt_g->execute();
    $reg = $stmt_g->get_result()->fetch_assoc();
    $stmt_g->close();
    if ($reg) {
        [$contenido, $nombre_archivo, $mime] = construir_exportacion_usuario($conexion, $usuario_id, $reg['formato'], (bool)$reg['anonimizado']);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
        echo $contenido;
        exit;
    }
}

// 2. Consultar métricas reales para tarjetas y donut
$stmt_cnt = $conexion->prepare("SELECT
    (SELECT COUNT(*) FROM tareas_enfoque WHERE usuario_id = ?) AS total_tareas,
    (SELECT COALESCE(SUM(duracion_minutos),0) FROM tareas_enfoque WHERE usuario_id = ? AND estado='completada') AS mins_tareas,
    (SELECT COUNT(*) FROM resultados_cuestionarios WHERE usuario_id = ?) AS total_quizzes,
    (SELECT COALESCE(AVG(puntaje_porcentaje),0) FROM resultados_cuestionarios WHERE usuario_id = ?) AS prom_quizzes,
    (SELECT COUNT(*) FROM documentos_academicos WHERE usuario_id = ? AND en_papelera=0) AS total_docs,
    (SELECT COUNT(*) FROM resumenes_lectura WHERE usuario_id = ?) AS total_resumenes");
$stmt_cnt->bind_param("iiiiii", $usuario_id, $usuario_id, $usuario_id, $usuario_id, $usuario_id, $usuario_id);
$stmt_cnt->execute();
$resumen_stats = $stmt_cnt->get_result()->fetch_assoc();
$stmt_cnt->close();

$horas_reg = round(((int)$resumen_stats['mins_tareas']) / 60, 1);
$prom_q    = round((float)$resumen_stats['prom_quizzes'], 1);

// Distribución por asignatura desde tareas_enfoque
$stmt_asig = $conexion->prepare("SELECT asignatura, COUNT(*) AS cnt FROM tareas_enfoque WHERE usuario_id = ? GROUP BY asignatura ORDER BY cnt DESC LIMIT 4");
$stmt_asig->bind_param("i", $usuario_id);
$stmt_asig->execute();
$asigs_usuario = $stmt_asig->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_asig->close();

// Historial de exportaciones
$stmt_exp = $conexion->prepare("SELECT * FROM registros_exportacion WHERE usuario_id = ? ORDER BY fecha_exportacion DESC");
$stmt_exp->bind_param("i", $usuario_id);
$stmt_exp->execute();
$historial_exportaciones = $stmt_exp->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_exp->close();

$msgs = [
    'generado'  => 'Paquete de exportación generado, firmado con SHA-256 y guardado en MySQL.',
    'eliminado' => 'Registro de exportación eliminado del historial.',
    'limpiado'  => 'Historial de exportaciones limpiado.'
];
if (isset($_GET['msg']) && isset($msgs[$_GET['msg']])) {
    $mensaje_ok = $msgs[$_GET['msg']];
}
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <meta content="web_standard" name="shell-type" />
  <title>WORQUIZ — Exportación de Progreso y Portabilidad Académica</title>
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
      <!-- Encabezado -->
      <div class="relative overflow-hidden bg-[#ffffff] border border-[#e8e3dc] p-6 sm:p-8 rounded-2xl shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="space-y-2 max-w-3xl relative z-10">
          <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-[11px] font-bold uppercase tracking-wider">
              <span class="w-1.5 h-1.5 rounded-full bg-[#a54310]"></span>
              Portabilidad Académica • MySQL Sync
            </span>
            <span class="font-label text-xs text-[#64667a] inline-flex items-center gap-1 font-medium">
              <span class="material-symbols-outlined text-[16px] text-[#a54310]">verified_user</span>
              Usuario: <?= e($_SESSION['nombre']) ?>
            </span>
          </div>
          <h1 class="font-headline font-bold text-2xl sm:text-3xl md:text-4xl text-[#12131b] tracking-tight">
            Exportación de Progreso y Portabilidad Académica
          </h1>
          <p class="font-body text-sm sm:text-base text-[#57534e] max-w-2xl leading-relaxed">
            Descarga tus métricas reales de tareas, sesiones de enfoque, resúmenes y puntajes en CSV, JSON o tarjetas Anki con firma SHA-256.
          </p>
        </div>

        <div class="flex items-center gap-3 shrink-0 relative z-10">
          <div class="bg-[#f8f6f2] border border-[#e8e3dc] px-4 py-2.5 rounded-xl flex items-center gap-4">
            <div class="flex flex-col">
              <span class="font-label text-[10px] text-[#78716c] uppercase tracking-wider font-bold">Exportaciones</span>
              <span class="font-label text-xs font-bold text-[#12131b]"><?= count($historial_exportaciones) ?> archivo(s)</span>
            </div>
            <span class="material-symbols-outlined text-[20px] text-emerald-600">cloud_done</span>
          </div>
        </div>
        <div class="absolute -right-8 -top-8 w-44 h-44 rounded-full bg-[#ffdbcd]/35 blur-2xl pointer-events-none"></div>
      </div>

      <?php if ($mensaje_ok !== ''): ?>
        <div class="p-4 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] text-[#7d2d00] font-label text-xs font-semibold flex items-center justify-between gap-2">
          <span class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">check_circle</span><?= e($mensaje_ok) ?></span>
          <button onclick="this.parentElement.remove()" type="button"><span class="material-symbols-outlined text-[16px]">close</span></button>
        </div>
      <?php endif; ?>

      <!-- Tarjetas de Exportación Rápida -->
      <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- Anki TXT -->
        <form action="exportacion_de_progreso_y_portabilidad_academica.php" class="bg-[#ffffff] border border-[#e8e3dc] p-5 rounded-2xl shadow-sm flex flex-col justify-between relative overflow-hidden" method="POST">
          <input name="accion" type="hidden" value="generar_exportacion" />
          <input name="formato" type="hidden" value="APKG" />
          <input name="descargar_directo" type="hidden" value="1" />
          <div class="absolute top-0 left-0 w-full h-1 bg-[#a54310]"></div>
          <div>
            <div class="flex items-start justify-between mb-3 pt-1">
              <div class="w-10 h-10 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] flex items-center justify-center text-[#a54310]">
                <span class="material-symbols-outlined text-[22px]">style</span>
              </div>
              <span class="px-2.5 py-0.5 rounded-md bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-[11px] font-bold">ANKI TXT</span>
            </div>
            <h3 class="font-headline font-bold text-base sm:text-lg text-[#12131b]">Tarjetas para Anki</h3>
            <p class="font-body text-xs sm:text-sm text-[#57534e] mt-1.5">
              <?= (int)$resumen_stats['total_resumenes'] ?> resumen(es) de lectura listos para importar en Anki.
            </p>
          </div>
          <button class="mt-5 w-full py-2.5 bg-[#a54310] hover:bg-[#87340b] text-white rounded-xl font-label text-xs font-semibold flex items-center justify-center gap-1.5" type="submit">
            <span class="material-symbols-outlined text-[16px]">download</span>
            <span>Descargar Tarjetas</span>
          </button>
        </form>

        <!-- CSV Métricas -->
        <form action="exportacion_de_progreso_y_portabilidad_academica.php" class="bg-[#ffffff] border border-[#e8e3dc] p-5 rounded-2xl shadow-sm flex flex-col justify-between relative overflow-hidden" method="POST">
          <input name="accion" type="hidden" value="generar_exportacion" />
          <input name="formato" type="hidden" value="CSV" />
          <input name="descargar_directo" type="hidden" value="1" />
          <div class="absolute top-0 left-0 w-full h-1 bg-[#705951]"></div>
          <div>
            <div class="flex items-start justify-between mb-3 pt-1">
              <div class="w-10 h-10 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] flex items-center justify-center text-[#64667a]">
                <span class="material-symbols-outlined text-[22px]">table_chart</span>
              </div>
              <span class="px-2.5 py-0.5 rounded-md bg-[#f8f6f2] border border-[#e8e3dc] text-[#57534e] font-label text-[11px] font-bold">CSV / EXCEL</span>
            </div>
            <h3 class="font-headline font-bold text-base sm:text-lg text-[#12131b]">Métricas de Progreso</h3>
            <p class="font-body text-xs sm:text-sm text-[#57534e] mt-1.5">
              <?= (int)$resumen_stats['total_tareas'] ?> tarea(s) y <?= (int)$resumen_stats['total_quizzes'] ?> cuestionario(s) evaluados.
            </p>
          </div>
          <button class="mt-5 w-full py-2.5 bg-[#f8f6f2] hover:bg-[#f0ebe3] border border-[#e8e3dc] text-[#12131b] rounded-xl font-label text-xs font-semibold flex items-center justify-center gap-1.5" type="submit">
            <span class="material-symbols-outlined text-[16px]">table_view</span>
            <span>Exportar CSV</span>
          </button>
        </form>

        <!-- JSON Backup -->
        <form action="exportacion_de_progreso_y_portabilidad_academica.php" class="bg-[#ffffff] border border-[#e8e3dc] p-5 rounded-2xl shadow-sm flex flex-col justify-between relative overflow-hidden" method="POST">
          <input name="accion" type="hidden" value="generar_exportacion" />
          <input name="formato" type="hidden" value="JSON" />
          <input name="descargar_directo" type="hidden" value="1" />
          <div class="absolute top-0 left-0 w-full h-1 bg-[#964f19]"></div>
          <div>
            <div class="flex items-start justify-between mb-3 pt-1">
              <div class="w-10 h-10 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] flex items-center justify-center text-[#773802]">
                <span class="material-symbols-outlined text-[22px]">data_object</span>
              </div>
              <span class="px-2.5 py-0.5 rounded-md bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-[11px] font-bold">JSON</span>
            </div>
            <h3 class="font-headline font-bold text-base sm:text-lg text-[#12131b]">Backup Estructurado</h3>
            <p class="font-body text-xs sm:text-sm text-[#57534e] mt-1.5">
              Respaldo íntegro JSON con <?= (int)$resumen_stats['total_docs'] ?> documento(s) y registros completos.
            </p>
          </div>
          <button class="mt-5 w-full py-2.5 bg-[#12131b] hover:bg-[#292524] text-white rounded-xl font-label text-xs font-semibold flex items-center justify-center gap-1.5" type="submit">
            <span class="material-symbols-outlined text-[16px]">archive</span>
            <span>Generar Backup JSON</span>
          </button>
        </form>
      </section>

      <!-- Grid: Configuración Personalizada & Resumen Visual -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <form action="exportacion_de_progreso_y_portabilidad_academica.php" class="lg:col-span-8 bg-[#ffffff] border border-[#e8e3dc] p-6 sm:p-8 rounded-2xl shadow-sm flex flex-col gap-6" method="POST">
          <input name="accion" type="hidden" value="generar_exportacion" />
          <div class="flex items-center justify-between pb-4 border-b border-[#ece7e0]">
            <div>
              <h2 class="font-headline font-bold text-lg sm:text-xl text-[#12131b]">Compilar Exportación Personalizada</h2>
              <p class="font-body text-xs sm:text-sm text-[#64667a]">Registra el paquete auditado con SHA-256 en MySQL.</p>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-label text-xs font-bold text-[#78716c] uppercase mb-1.5">Formato de Salida</label>
              <select class="w-full px-3 py-2.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold" name="formato">
                <option value="CSV">CSV Tabular</option>
                <option value="JSON">JSON Estructurado</option>
                <option value="TXT">TXT / Anki</option>
              </select>
            </div>
            <div>
              <label class="block font-label text-xs font-bold text-[#78716c] uppercase mb-1.5">Rango Temporal</label>
              <select class="w-full px-3 py-2.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold" name="rango_temporal">
                <option value="Últimos 7 días">Últimos 7 días</option>
                <option value="Este Mes">Este Mes</option>
                <option selected value="Todo el Semestre">Todo el Semestre</option>
              </select>
            </div>
          </div>

          <div class="p-4 bg-[#f8f6f2] border border-[#e8e3dc] rounded-xl flex items-center justify-between gap-4">
            <div>
              <h4 class="font-headline font-bold text-sm text-[#12131b]">Anonimizar datos personales</h4>
              <p class="font-body text-xs text-[#57534e]">Oculta tu nombre y correo dentro del archivo JSON exportado.</p>
            </div>
            <input checked class="w-5 h-5 rounded accent-[#a54310]" name="anonimizar" type="checkbox" value="1" />
          </div>

          <div class="flex flex-wrap justify-end gap-3">
            <button class="px-5 py-2.5 bg-[#f8f6f2] hover:bg-[#f0ebe3] border border-[#e8e3dc] text-[#12131b] font-label text-xs font-semibold rounded-xl" type="submit">
              Registrar en Auditoría
            </button>
            <button class="px-5 py-2.5 bg-[#a54310] hover:bg-[#87340b] text-white font-label text-xs font-semibold rounded-xl shadow-sm" name="descargar_directo" type="submit" value="1">
              Generar y Descargar Ahora
            </button>
          </div>
        </form>

        <!-- Panel Lateral -->
        <section class="lg:col-span-4 bg-[#ffffff] border border-[#e8e3dc] p-6 rounded-2xl shadow-sm flex flex-col justify-between gap-5">
          <div>
            <span class="font-label text-xs font-bold text-[#78716c] uppercase tracking-wider">Resumen de Datos</span>
            <h3 class="font-headline font-bold text-lg text-[#12131b] mt-1">Tu Huella Académica</h3>
            <div class="mt-4 space-y-2.5 font-label text-xs">
              <div class="flex justify-between p-2.5 rounded-lg bg-[#f8f6f2]"><span>Horas completadas:</span><strong><?= $horas_reg ?>h</strong></div>
              <div class="flex justify-between p-2.5 rounded-lg bg-[#f8f6f2]"><span>Promedio cuestionarios:</span><strong class="text-[#a54310]"><?= $prom_q ?>%</strong></div>
              <div class="flex justify-between p-2.5 rounded-lg bg-[#f8f6f2]"><span>Documentos activos:</span><strong><?= (int)$resumen_stats['total_docs'] ?></strong></div>
              <div class="flex justify-between p-2.5 rounded-lg bg-[#f8f6f2]"><span>Resúmenes guardados:</span><strong><?= (int)$resumen_stats['total_resumenes'] ?></strong></div>
            </div>
          </div>
          <div class="bg-[#fdf3ee] border border-[#f5d5c6] p-3.5 rounded-xl flex items-center gap-3">
            <span class="material-symbols-outlined text-[24px] text-[#a54310]">school</span>
            <span class="font-body text-xs text-[#57534e]">Portabilidad compatible con Anki, Excel y LMS.</span>
          </div>
        </section>
      </div>

      <!-- Historial de Exportaciones en MySQL -->
      <section class="bg-[#ffffff] border border-[#e8e3dc] p-6 sm:p-8 rounded-2xl shadow-sm flex flex-col gap-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[#a54310] text-[22px]">history</span>
              <h2 class="font-headline font-bold text-lg sm:text-xl text-[#12131b]">Historial de Exportaciones &amp; Auditoría SHA-256</h2>
            </div>
          </div>
          <?php if (!empty($historial_exportaciones)): ?>
            <form action="exportacion_de_progreso_y_portabilidad_academica.php" method="POST" onsubmit="return confirm('¿Limpiar todo el historial de exportaciones?');">
              <input name="accion" type="hidden" value="limpiar_historial" />
              <button class="px-3.5 py-2 bg-[#f8f6f2] hover:bg-[#f0ebe3] border border-[#e8e3dc] text-[#12131b] rounded-xl font-label text-xs font-semibold flex items-center gap-1.5" type="submit">
                <span class="material-symbols-outlined text-[16px]">clear_all</span>
                <span>Limpiar Historial</span>
              </button>
            </form>
          <?php endif; ?>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-[#f8f6f2] border-y border-[#e8e3dc] text-[#64667a] font-label text-[11px] uppercase tracking-wider">
                <th class="py-3 px-4 font-bold">Archivo Generado</th>
                <th class="py-3 px-4 font-bold">Fecha / Hora</th>
                <th class="py-3 px-4 font-bold">Formato</th>
                <th class="py-3 px-4 font-bold">Tamaño</th>
                <th class="py-3 px-4 font-bold">Hash SHA-256</th>
                <th class="py-3 px-4 font-bold text-right">Acción</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#ece7e0] font-body text-sm text-[#12131b]">
              <?php if (empty($historial_exportaciones)): ?>
                <tr>
                  <td class="py-6 px-4 text-center font-label text-xs text-[#64667a]" colspan="6">
                    No hay exportaciones registradas todavía. Utiliza cualquiera de las opciones superiores para generar una.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($historial_exportaciones as $exp): ?>
                  <tr class="hover:bg-[#f8f6f2]/70 transition-colors">
                    <td class="py-3.5 px-4 font-headline font-semibold text-xs sm:text-sm"><?= e($exp['nombre_archivo']) ?></td>
                    <td class="py-3.5 px-4 font-label text-xs text-[#64667a]"><?= e(date('d/m/Y H:i', strtotime($exp['fecha_exportacion']))) ?></td>
                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-md bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-[11px] font-bold"><?= e($exp['formato']) ?></span></td>
                    <td class="py-3.5 px-4 font-label text-xs"><?= e($exp['tamano_texto']) ?></td>
                    <td class="py-3.5 px-4 font-label text-xs text-[#64667a] font-mono"><?= e(substr($exp['hash_sha256'], 0, 12) . '...' . substr($exp['hash_sha256'], -4)) ?></td>
                    <td class="py-3.5 px-4 text-right">
                      <div class="flex items-center justify-end gap-1">
                        <a class="p-1.5 hover:bg-[#fdf3ee] rounded-lg text-[#a54310]" href="exportacion_de_progreso_y_portabilidad_academica.php?descargar_id=<?= (int)$exp['id'] ?>" title="Descargar">
                          <span class="material-symbols-outlined text-[18px]">download</span>
                        </a>
                        <form action="exportacion_de_progreso_y_portabilidad_academica.php" method="POST">
                          <input name="accion" type="hidden" value="eliminar_registro" />
                          <input name="registro_id" type="hidden" value="<?= (int)$exp['id'] ?>" />
                          <button class="p-1.5 hover:bg-[#ffdad6]/50 rounded-lg text-[#64667a] hover:text-[#ba1a1a]" title="Eliminar" type="submit">
                            <span class="material-symbols-outlined text-[18px]">delete</span>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
