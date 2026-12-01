<?php
/**
 * Módulo Historial de Sesiones y Registro Analítico de Foco (historial_de_sesiones.php).
 * Consulta dinámicamente las sesiones registradas en sesiones_enfoque para el usuario
 * autenticado, calcula KPIs reales, permite exportar reportes CSV/JSON (registrándolos en
 * registros_exportacion) y ejecutar purga selectiva en MySQL.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

verificar_sesion();

$usuario_id    = (int)$_SESSION['usuario_id'];
$pagina_activa = 'historial';
$mensaje_ok    = '';

// 1. Descarga de reporte individual o global en CSV / JSON
if (isset($_GET['exportar'])) {
    $formato = strtoupper(trim($_GET['exportar']));
    $sesion_unica_id = (int)($_GET['sesion_id'] ?? 0);

    if ($sesion_unica_id > 0) {
        $stmt_ex = $conexion->prepare("SELECT * FROM sesiones_enfoque WHERE id = ? AND usuario_id = ?");
        $stmt_ex->bind_param("ii", $sesion_unica_id, $usuario_id);
    } else {
        $stmt_ex = $conexion->prepare("SELECT * FROM sesiones_enfoque WHERE usuario_id = ? ORDER BY fecha_inicio DESC");
        $stmt_ex->bind_param("i", $usuario_id);
    }
    $stmt_ex->execute();
    $datos_exp = $stmt_ex->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_ex->close();

    if ($formato === 'JSON') {
        $contenido = json_encode($datos_exp, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $nombre_archivo = 'historial_sesiones_' . date('Ymd_His') . '.json';
        $mime = 'application/json; charset=utf-8';
        $fmt_enum = 'JSON';
    } else {
        $nombre_archivo = 'historial_sesiones_' . date('Ymd_His') . '.csv';
        $mime = 'text/csv; charset=utf-8';
        $fmt_enum = 'CSV';
        $buf = fopen('php://temp', 'r+');
        fprintf($buf, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($buf, ['Codigo', 'Asignatura', 'Documento', 'Duracion_Min', 'Modo', 'Alertas', 'Aciertos', 'Fallos', 'Eficacia_%', 'Estado', 'Fecha_Inicio']);
        foreach ($datos_exp as $row) {
            fputcsv($buf, [
                $row['codigo_sesion'],
                $row['asignatura'],
                $row['documento_nombre'],
                $row['duracion_minutos'],
                $row['modo_operativo'],
                $row['alertas_disparadas'],
                $row['reactivos_acertados'],
                $row['reactivos_fallidos'],
                $row['eficacia_porcentaje'],
                $row['estado'],
                $row['fecha_inicio']
            ]);
        }
        rewind($buf);
        $contenido = stream_get_contents($buf);
        fclose($buf);
    }

    // Registrar auditoría en registros_exportacion
    $hash = hash('sha256', (string)$contenido);
    $tam  = max(1, (int)ceil(strlen((string)$contenido) / 1024)) . ' KB';
    $stmt_log = $conexion->prepare("INSERT INTO registros_exportacion (usuario_id, nombre_archivo, formato, rango_temporal, asignaturas, anonimizado, tamano_texto, hash_sha256)
                                    VALUES (?, ?, ?, 'Historial Sesiones', 'Todas', 0, ?, ?)");
    $stmt_log->bind_param("issss", $usuario_id, $nombre_archivo, $fmt_enum, $tam, $hash);
    $stmt_log->execute();
    $stmt_log->close();

    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
    echo $contenido;
    exit;
}

// 2. Procesar purga selectiva por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'purgar') {
    $alcance = $_POST['purge_scope'] ?? 'today';

    if ($alcance === 'today') {
        $stmt_p = $conexion->prepare("DELETE FROM sesiones_enfoque WHERE usuario_id = ? AND DATE(fecha_inicio) = CURDATE()");
        $stmt_p->bind_param("i", $usuario_id);
    } elseif ($alcance === 'low-efficiency') {
        $stmt_p = $conexion->prepare("DELETE FROM sesiones_enfoque WHERE usuario_id = ? AND eficacia_porcentaje < 70");
        $stmt_p->bind_param("i", $usuario_id);
    } elseif ($alcance === 'all-week') {
        $stmt_p = $conexion->prepare("DELETE FROM sesiones_enfoque WHERE usuario_id = ? AND fecha_inicio >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $stmt_p->bind_param("i", $usuario_id);
    } else {
        $stmt_p = $conexion->prepare("DELETE FROM sesiones_enfoque WHERE usuario_id = ?");
        $stmt_p->bind_param("i", $usuario_id);
    }
    $stmt_p->execute();
    $eliminadas = $stmt_p->affected_rows;
    $stmt_p->close();

    header("Location: historial_de_sesiones.php?purgadas={$eliminadas}");
    exit;
}

if (isset($_GET['purgadas'])) {
    $mensaje_ok = "Purga selectiva completada: se eliminaron " . (int)$_GET['purgadas'] . " sesión(es) de tu bitácora.";
}

// 3. Consultar todas las sesiones del usuario
$stmt_list = $conexion->prepare("SELECT * FROM sesiones_enfoque WHERE usuario_id = ? ORDER BY fecha_inicio DESC");
$stmt_list->bind_param("i", $usuario_id);
$stmt_list->execute();
$sesiones = $stmt_list->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_list->close();

// Calcular KPIs reales
$total_sesiones     = count($sesiones);
$minutos_totales    = 0;
$suma_eficacia      = 0;
$total_alertas      = 0;
$total_acertados    = 0;
$asignaturas_unicas = [];

foreach ($sesiones as $s) {
    $minutos_totales += (int)$s['duracion_minutos'];
    $suma_eficacia   += (float)$s['eficacia_porcentaje'];
    $total_alertas   += (int)$s['alertas_disparadas'];
    $total_acertados += (int)$s['reactivos_acertados'];
    if (!in_array($s['asignatura'], $asignaturas_unicas, true)) {
        $asignaturas_unicas[] = $s['asignatura'];
    }
}

$horas_tot   = intdiv($minutos_totales, 60);
$mins_rest   = $minutos_totales % 60;
$tiempo_lbl  = $horas_tot > 0 ? "{$horas_tot}h {$mins_rest}m" : "{$mins_rest}m";
$eficacia_prom = $total_sesiones > 0 ? round($suma_eficacia / $total_sesiones, 1) : 100.0;
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <meta content="web_standard" name="shell-type" />
  <title>WORQUIZ — Historial de Sesiones y Registro Analítico de Foco</title>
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
      <!-- Encabezado de Página -->
      <div class="relative overflow-hidden bg-[#ffffff] border border-[#e8e3dc] p-6 sm:p-8 rounded-2xl shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex flex-col gap-2 max-w-3xl relative z-10">
          <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-[11px] font-bold uppercase tracking-wider">
              <span class="w-1.5 h-1.5 rounded-full bg-[#a54310]"></span>
              Auditoría &amp; Foco • MySQL Sync
            </span>
            <span class="font-label text-xs text-[#64667a] font-medium">Registro Cronológico de Concentración</span>
          </div>
          <h1 class="font-headline font-bold text-2xl sm:text-3xl md:text-4xl text-[#12131b] tracking-tight">
            Historial de Sesiones &amp; Registro Analítico de Foco
          </h1>
          <p class="font-body text-sm sm:text-base text-[#57534e] max-w-2xl leading-relaxed">
            Auditoría cronológica de tus bloques en Sala de Enfoque, alertas interceptadas y exportación estructurada en CSV o JSON.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0 relative z-10">
          <a class="px-4 py-2.5 rounded-xl bg-[#f8f6f2] hover:bg-[#f0ebe3] border border-[#e8e3dc] text-[#12131b] font-label text-xs sm:text-sm font-semibold transition-all flex items-center gap-1.5"
            href="sala_de_enfoque_y_alertas.php">
            <span class="material-symbols-outlined text-[18px] text-[#a54310]">play_circle</span>
            <span>Ir a Sala de Enfoque</span>
          </a>

          <div class="relative inline-block text-left">
            <button class="px-5 py-2.5 rounded-xl bg-[#a54310] hover:bg-[#87340b] text-white font-label text-xs sm:text-sm font-semibold transition-all flex items-center gap-1.5 shadow-md"
              id="btn-export-main" type="button">
              <span class="material-symbols-outlined text-[18px]">ios_share</span>
              <span>Exportar Reporte</span>
              <span class="material-symbols-outlined text-[16px]">expand_more</span>
            </button>
            <div class="hidden absolute right-0 mt-2 w-56 rounded-xl bg-[#ffffff] border border-[#e8e3dc] shadow-xl py-1.5 z-30" id="export-menu">
              <a class="w-full px-4 py-2.5 font-label text-xs font-semibold text-[#12131b] hover:bg-[#f8f6f2] flex items-center justify-between"
                href="historial_de_sesiones.php?exportar=CSV">
                <span>Formato CSV Tabular</span><span class="text-[#64667a]">.csv</span>
              </a>
              <a class="w-full px-4 py-2.5 font-label text-xs font-semibold text-[#12131b] hover:bg-[#f8f6f2] flex items-center justify-between"
                href="historial_de_sesiones.php?exportar=JSON">
                <span>Snapshot JSON Completo</span><span class="text-[#64667a]">.json</span>
              </a>
            </div>
          </div>
        </div>

        <div class="absolute -right-8 -top-8 w-44 h-44 rounded-full bg-[#ffdbcd]/35 blur-2xl pointer-events-none"></div>
      </div>

      <?php if ($mensaje_ok !== ''): ?>
        <div class="bg-[#fdf3ee] border border-[#f5d5c6] text-[#12131b] px-4 py-3 rounded-xl flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[#a54310] text-[20px]">check_circle</span>
            <span class="font-label text-xs sm:text-sm font-semibold"><?= e($mensaje_ok) ?></span>
          </div>
          <button onclick="this.parentElement.remove()" type="button"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>
      <?php endif; ?>

      <!-- Tarjetas KPI Reales desde MySQL -->
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
        <div class="bg-[#ffffff] border border-[#e8e3dc] p-6 rounded-2xl shadow-sm flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="font-label text-[11px] font-bold uppercase tracking-wider text-[#78716c]">Capacidad Cognitiva</span>
            <span class="material-symbols-outlined text-[18px] text-[#a54310]">timelapse</span>
          </div>
          <div class="my-3">
            <span class="font-headline font-bold text-3xl text-[#12131b]"><?= e($tiempo_lbl) ?></span>
            <p class="font-label text-xs font-semibold text-[#64667a] mt-1">Tiempo Total en Foco</p>
          </div>
          <span class="font-label text-xs text-[#64667a]"><?= $minutos_totales ?> min registrados</span>
        </div>

        <div class="bg-[#ffffff] border border-[#e8e3dc] p-6 rounded-2xl shadow-sm flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="font-label text-[11px] font-bold uppercase tracking-wider text-[#78716c]">Eficacia Media</span>
            <span class="material-symbols-outlined text-[18px] text-emerald-700">psychology</span>
          </div>
          <div class="my-3">
            <span class="font-headline font-bold text-3xl text-[#12131b]"><?= $eficacia_prom ?>%</span>
            <p class="font-label text-xs font-semibold text-[#64667a] mt-1">Índice de Concentración</p>
          </div>
          <span class="font-label text-xs text-[#64667a]"><?= $total_acertados ?> reto(s) superado(s)</span>
        </div>

        <div class="bg-[#ffffff] border border-[#e8e3dc] p-6 rounded-2xl shadow-sm flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="font-label text-[11px] font-bold uppercase tracking-wider text-[#78716c]">Control de Atención</span>
            <span class="material-symbols-outlined text-[18px] text-[#ba1a1a]">flip_camera_ios</span>
          </div>
          <div class="my-3">
            <span class="font-headline font-bold text-3xl text-[#12131b]"><?= $total_alertas ?></span>
            <p class="font-label text-xs font-semibold text-[#64667a] mt-1">Alertas Interceptadas</p>
          </div>
          <span class="font-label text-xs text-[#64667a]">Monitoreo anti-abandono</span>
        </div>

        <div class="bg-[#ffffff] border border-[#e8e3dc] p-6 rounded-2xl shadow-sm flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="font-label text-[11px] font-bold uppercase tracking-wider text-[#78716c]">Sesiones Auditadas</span>
            <span class="material-symbols-outlined text-[18px] text-[#a54310]">rebase_edit</span>
          </div>
          <div class="my-3">
            <span class="font-headline font-bold text-3xl text-[#12131b]"><?= $total_sesiones ?></span>
            <p class="font-label text-xs font-semibold text-[#64667a] mt-1">Bloques en Bitácora</p>
          </div>
          <span class="font-label text-xs text-[#64667a]">Base de datos worquiz_db</span>
        </div>
      </div>

      <!-- Tabla Principal: Bitácora Detallada de Sesiones -->
      <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl shadow-sm overflow-hidden flex flex-col">
        <div class="p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-[#ece7e0]">
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <span class="material-symbols-outlined text-[#a54310] text-[22px]">manage_search</span>
              <h2 class="font-headline font-bold text-lg sm:text-xl text-[#12131b]">Bitácora Detallada de Sesiones</h2>
              <span class="px-2.5 py-0.5 rounded-full bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-[11px] font-bold">
                <?= $total_sesiones ?> Sesión(es)
              </span>
            </div>
            <p class="font-body text-xs sm:text-sm text-[#64667a] mt-1">
              Trazabilidad de alertas, modo operativo y retos mnemotécnicos desde MySQL.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-3">
            <select class="h-10 px-3 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b]" id="filter-discipline">
              <option value="all">Todas las Asignaturas</option>
              <?php foreach ($asignaturas_unicas as $asig): ?>
                <option value="<?= e($asig) ?>"><?= e($asig) ?></option>
              <?php endforeach; ?>
            </select>
            <select class="h-10 px-3 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b]" id="filter-mode">
              <option value="all">Todos los Modos</option>
              <option value="Estricto">Estricto</option>
              <option value="Flexible">Flexible</option>
            </select>
          </div>
        </div>

        <div class="w-full overflow-x-auto">
          <table class="w-full text-left border-collapse" id="sessions-table">
            <thead>
              <tr class="bg-[#f8f6f2] border-b border-[#e8e3dc] font-label text-[11px] font-bold text-[#64667a] uppercase tracking-wider">
                <th class="py-3.5 px-5">Fecha &amp; Código</th>
                <th class="py-3.5 px-5">Asignatura &amp; Documento</th>
                <th class="py-3.5 px-5">Duración</th>
                <th class="py-3.5 px-5">Modo</th>
                <th class="py-3.5 px-5">Alertas</th>
                <th class="py-3.5 px-5">Retos (OK/Err)</th>
                <th class="py-3.5 px-5">Estado</th>
                <th class="py-3.5 px-5 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#ece7e0] font-body text-sm text-[#12131b]">
              <?php if (empty($sesiones)): ?>
                <tr>
                  <td class="py-8 px-5 text-center text-[#64667a]" colspan="8">No tienes sesiones registradas todavía. Inicia una en la Sala de Enfoque.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($sesiones as $s): ?>
                  <tr class="hover:bg-[#f8f6f2]/70 transition-colors session-row" data-discipline="<?= e($s['asignatura']) ?>" data-mode="<?= e($s['modo_operativo']) ?>">
                    <td class="py-3.5 px-5 font-label text-xs">
                      <div class="font-bold text-[#12131b]"><?= e(date('d/m/Y H:i', strtotime($s['fecha_inicio']))) ?></div>
                      <div class="text-[#64667a]"><?= e($s['codigo_sesion']) ?></div>
                    </td>
                    <td class="py-3.5 px-5">
                      <div class="font-headline font-bold text-xs sm:text-sm text-[#12131b]"><?= e($s['asignatura']) ?></div>
                      <div class="text-[#64667a] font-label text-[11px] truncate max-w-xs"><?= e($s['documento_nombre']) ?></div>
                    </td>
                    <td class="py-3.5 px-5 font-label text-xs">
                      <span class="font-bold text-[#a54310]"><?= (int)$s['duracion_minutos'] ?> min</span>
                      <span class="text-[#64667a] block text-[11px]"><?= round((float)$s['eficacia_porcentaje'], 1) ?>% eficacia</span>
                    </td>
                    <td class="py-3.5 px-5">
                      <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#fdf3ee] border border-[#f5d5c6] font-label text-xs text-[#a54310] font-semibold">
                        <?= e($s['modo_operativo']) ?>
                      </span>
                    </td>
                    <td class="py-3.5 px-5 font-label text-xs font-bold">
                      <?= (int)$s['alertas_disparadas'] ?> alerta(s)
                    </td>
                    <td class="py-3.5 px-5 font-label text-xs">
                      <span class="text-emerald-700 font-bold"><?= (int)$s['reactivos_acertados'] ?></span> /
                      <span class="text-[#ba1a1a] font-bold"><?= (int)$s['reactivos_fallidos'] ?></span>
                    </td>
                    <td class="py-3.5 px-5 font-label text-xs font-semibold text-emerald-700">
                      <?= e(ucfirst($s['estado'])) ?>
                    </td>
                    <td class="py-3.5 px-5 text-right">
                      <div class="flex items-center justify-end gap-1">
                        <button class="p-1.5 rounded-lg hover:bg-[#f8f6f2] text-[#64667a] hover:text-[#12131b]"
                          onclick="openDetailsModal('<?= e($s['codigo_sesion']) ?>', '<?= e($s['documento_nombre']) ?>', '<?= round((float)$s['eficacia_porcentaje'], 1) ?>%', '<?= (int)$s['alertas_disparadas'] ?>', '<?= (int)$s['tiempo_fuga_segundos'] ?>s', '<?= e($s['motivo_pausa'] ?? 'Ninguna') ?>')"
                          title="Ver Desglose" type="button">
                          <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </button>
                        <a class="p-1.5 rounded-lg hover:bg-[#fdf3ee] text-[#64667a] hover:text-[#a54310]"
                          href="historial_de_sesiones.php?exportar=CSV&amp;sesion_id=<?= (int)$s['id'] ?>" title="Descargar CSV">
                          <span class="material-symbols-outlined text-[18px]">download</span>
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Gobernanza y Purga Selectiva -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-6 sm:p-8 shadow-sm flex flex-col justify-between gap-4">
          <div>
            <div class="flex items-center gap-2 mb-2">
              <span class="material-symbols-outlined text-[#a54310] text-[22px]">policy</span>
              <h3 class="font-headline font-bold text-lg text-[#12131b]">Gobernanza de Datos &amp; Autonomía del Estudiante</h3>
            </div>
            <p class="font-body text-sm text-[#57534e] leading-relaxed">
              Todos tus registros de concentración pertenecen exclusivamente a tu sesión autenticada. Puedes exportar tu bitácora completa o depurar sesiones atípicas en cualquier momento.
            </p>
          </div>
          <div class="pt-4 border-t border-[#ece7e0] flex flex-wrap items-center justify-between gap-3">
            <span class="font-label text-xs text-[#64667a]">Usuario: <strong class="text-[#12131b]"><?= e($_SESSION['nombre']) ?></strong></span>
            <a class="font-label text-xs font-semibold text-[#a54310] hover:underline flex items-center gap-1"
              href="exportacion_de_progreso_y_portabilidad_academica.php">
              <span>Ir al Centro de Exportación y Portabilidad</span>
              <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
            </a>
          </div>
        </div>

        <form action="historial_de_sesiones.php" class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-6 shadow-sm flex flex-col justify-between gap-4" method="POST" onsubmit="return confirm('¿Confirmas eliminar las sesiones seleccionadas de MySQL?');">
          <input name="accion" type="hidden" value="purgar" />
          <div>
            <div class="flex items-center gap-2 text-[#ba1a1a] mb-2">
              <span class="material-symbols-outlined text-[20px]">delete_sweep</span>
              <h4 class="font-headline font-bold text-base sm:text-lg">Purga Selectiva de Bitácora</h4>
            </div>
            <p class="font-body text-xs sm:text-sm text-[#57534e]">Elimina de MySQL los bloques de estudio según el alcance elegido.</p>
            <div class="mt-4 flex flex-col gap-1.5">
              <label class="font-label text-[11px] font-bold text-[#78716c] uppercase tracking-wider" for="purge-scope">Alcance:</label>
              <select class="w-full h-10 px-3 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b]" id="purge-scope" name="purge_scope">
                <option value="today">Sesiones de hoy únicamente</option>
                <option value="low-efficiency">Sesiones con &lt; 70% de eficacia</option>
                <option value="all-week">Sesiones de los últimos 7 días</option>
                <option value="complete">Eliminar historial completo</option>
              </select>
            </div>
          </div>
          <button class="w-full py-2.5 rounded-xl bg-[#ba1a1a] hover:bg-[#93000a] text-white font-label text-xs font-semibold flex items-center justify-center gap-1.5 shadow-sm" type="submit">
            <span class="material-symbols-outlined text-[18px]">delete_forever</span>
            <span>Confirmar Purga en MySQL</span>
          </button>
        </form>
      </div>
    </div>

    <!-- Modal de Desglose -->
    <div class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" id="session-modal">
      <div class="fixed inset-0 bg-[#12131b]/45 backdrop-blur-xs" onclick="closeDetailsModal()"></div>
      <div class="relative bg-[#ffffff] border border-[#e8e3dc] rounded-2xl max-w-lg w-full p-6 shadow-2xl z-10 flex flex-col gap-4">
        <div class="flex items-center justify-between pb-3 border-b border-[#ece7e0]">
          <div>
            <h3 class="font-headline font-bold text-base text-[#12131b]" id="modal-title">Desglose de Sesión</h3>
            <span class="font-label text-xs text-[#64667a]" id="modal-subtitle"></span>
          </div>
          <button class="p-1.5 rounded-lg hover:bg-[#f8f6f2]" onclick="closeDetailsModal()" type="button">
            <span class="material-symbols-outlined text-[20px]">close</span>
          </button>
        </div>
        <div class="grid grid-cols-3 gap-3 bg-[#f8f6f2] border border-[#e8e3dc] p-4 rounded-xl text-center">
          <div><span class="block font-label text-[11px] text-[#64667a]">Eficacia</span><span class="font-headline font-bold text-lg text-emerald-700" id="m-eff"></span></div>
          <div><span class="block font-label text-[11px] text-[#64667a]">Alertas</span><span class="font-headline font-bold text-lg text-[#12131b]" id="m-alerts"></span></div>
          <div><span class="block font-label text-[11px] text-[#64667a]">Fuga Total</span><span class="font-headline font-bold text-lg text-[#a54310]" id="m-fuga"></span></div>
        </div>
        <div class="p-3.5 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] text-xs font-body text-[#57534e]">
          <strong>Motivo de pausa:</strong> <span id="m-pausa"></span>
        </div>
        <div class="flex justify-end">
          <button class="px-4 py-2 rounded-xl bg-[#a54310] text-white font-label text-xs font-semibold" onclick="closeDetailsModal()" type="button">Cerrar</button>
        </div>
      </div>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script>
    const exportBtn = document.getElementById('btn-export-main');
    const exportMenu = document.getElementById('export-menu');
    if (exportBtn && exportMenu) {
      exportBtn.addEventListener('click', e => { e.stopPropagation(); exportMenu.classList.toggle('hidden'); });
      document.addEventListener('click', () => exportMenu.classList.add('hidden'));
    }

    function openDetailsModal(cod, doc, eff, alerts, fuga, pausa) {
      document.getElementById('modal-title').textContent = 'Desglose de Sesión ' + cod;
      document.getElementById('modal-subtitle').textContent = doc;
      document.getElementById('m-eff').textContent = eff;
      document.getElementById('m-alerts').textContent = alerts;
      document.getElementById('m-fuga').textContent = fuga;
      document.getElementById('m-pausa').textContent = pausa;
      document.getElementById('session-modal').classList.remove('hidden');
    }
    function closeDetailsModal() {
      document.getElementById('session-modal').classList.add('hidden');
    }

    const fDisc = document.getElementById('filter-discipline');
    const fMode = document.getElementById('filter-mode');
    function applyFilters() {
      const dv = fDisc?.value || 'all';
      const mv = fMode?.value || 'all';
      document.querySelectorAll('.session-row').forEach(r => {
        const md = (dv === 'all' || r.dataset.discipline === dv);
        const mm = (mv === 'all' || r.dataset.mode === mv);
        r.style.display = (md && mm) ? '' : 'none';
      });
    }
    fDisc?.addEventListener('change', applyFilters);
    fMode?.addEventListener('change', applyFilters);
  </script>
</body>
</html>
