<?php
/**
 * Módulo Sala de Enfoque y Alertas Anti-Abandono (sala_de_enfoque_y_alertas.php).
 * Gestiona sesiones de enfoque activas en MySQL (sesiones_enfoque), registra eventos
 * de abandono/cambio de pestaña, valida retos mnemotécnicos en el servidor y
 * guarda políticas de sensibilidad y alerta en ajustes_estudio.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

verificar_sesion();

$usuario_id    = (int)$_SESSION['usuario_id'];
$pagina_activa = 'sala';
$mensaje_ok    = '';
$mensaje_err   = '';

// Cargar ajustes actuales del usuario
$ajustes = [
    'tiempo_pomodoro'            => 25,
    'sensibilidad_anti_abandono' => 'media',
    'nivel_alerta'               => 'moderado'
];
$stmt_aj = $conexion->prepare("SELECT tiempo_pomodoro, sensibilidad_anti_abandono, nivel_alerta FROM ajustes_estudio WHERE usuario_id = ? LIMIT 1");
$stmt_aj->bind_param("i", $usuario_id);
$stmt_aj->execute();
if ($fa = $stmt_aj->get_result()->fetch_assoc()) {
    $ajustes = $fa;
}
$stmt_aj->close();

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'iniciar_sesion') {
        $asignatura     = trim($_POST['asignatura'] ?? 'Neurociencia');
        $documento_nom  = trim($_POST['documento_nombre'] ?? 'Lectura Activa WORQUIZ');
        $modo_operativo = ($_POST['modo_operativo'] ?? 'Estricto') === 'Flexible' ? 'Flexible' : 'Estricto';
        $duracion       = max(5, (int)($_POST['duracion_minutos'] ?? $ajustes['tiempo_pomodoro']));
        $codigo         = 'SES-' . strtoupper(substr(preg_replace('/[^A-Z0-9]/i', '', $asignatura), 0, 5)) . '-' . rand(1000, 9999);
        $sens           = ucfirst($ajustes['sensibilidad_anti_abandono']);

        // Finalizar sesiones previas activas/pausadas del usuario
        $stmt_c = $conexion->prepare("UPDATE sesiones_enfoque SET estado = 'finalizada', fecha_fin = NOW() WHERE usuario_id = ? AND estado IN ('activa','pausada')");
        $stmt_c->bind_param("i", $usuario_id);
        $stmt_c->execute();
        $stmt_c->close();

        $sql_in = "INSERT INTO sesiones_enfoque
                   (usuario_id, codigo_sesion, asignatura, documento_nombre, duracion_minutos, modo_operativo, sensibilidad, estado)
                   VALUES (?, ?, ?, ?, ?, ?, ?, 'activa')";
        $stmt_in = $conexion->prepare($sql_in);
        $stmt_in->bind_param("isssiss", $usuario_id, $codigo, $asignatura, $documento_nom, $duracion, $modo_operativo, $sens);
        $stmt_in->execute();
        $stmt_in->close();

        header("Location: sala_de_enfoque_y_alertas.php?msg=iniciada");
        exit;
    } elseif ($accion === 'registrar_alerta') {
        $sesion_id = (int)($_POST['sesion_id'] ?? 0);
        $seg_fuga  = max(1, (int)($_POST['segundos_fuga'] ?? 5));

        if ($sesion_id > 0) {
            $stmt_al = $conexion->prepare("UPDATE sesiones_enfoque
                                           SET alertas_disparadas = alertas_disparadas + 1,
                                               tiempo_fuga_segundos = tiempo_fuga_segundos + ?,
                                               eficacia_porcentaje = GREATEST(40, 100 - ((alertas_disparadas + 1) * 4))
                                           WHERE id = ? AND usuario_id = ?");
            $stmt_al->bind_param("iii", $seg_fuga, $sesion_id, $usuario_id);
            $stmt_al->execute();
            $stmt_al->close();
        }

        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true]);
            exit;
        }
        header("Location: sala_de_enfoque_y_alertas.php?alerta=1");
        exit;
    } elseif ($accion === 'validar_reto') {
        $sesion_id = (int)($_POST['sesion_id'] ?? 0);
        $elegida   = $_POST['quiz_neuro'] ?? '';

        if ($elegida === 'opt1') {
            if ($sesion_id > 0) {
                $stmt_ok = $conexion->prepare("UPDATE sesiones_enfoque
                                               SET reactivos_acertados = reactivos_acertados + 1,
                                                   estado = 'activa',
                                                   eficacia_porcentaje = LEAST(100, eficacia_porcentaje + 2)
                                               WHERE id = ? AND usuario_id = ?");
                $stmt_ok->bind_param("ii", $sesion_id, $usuario_id);
                $stmt_ok->execute();
                $stmt_ok->close();
            }
            header("Location: sala_de_enfoque_y_alertas.php?msg=reto_ok");
            exit;
        } else {
            if ($sesion_id > 0) {
                $stmt_err = $conexion->prepare("UPDATE sesiones_enfoque
                                                SET reactivos_fallidos = reactivos_fallidos + 1,
                                                    eficacia_porcentaje = GREATEST(30, eficacia_porcentaje - 5)
                                                WHERE id = ? AND usuario_id = ?");
                $stmt_err->bind_param("ii", $sesion_id, $usuario_id);
                $stmt_err->execute();
                $stmt_err->close();
            }
            $mensaje_err = "Respuesta incorrecta. Recuerda: la vía motora somática utiliza Acetilcolina (ACh). Inténtalo de nuevo.";
        }
    } elseif ($accion === 'pausar_justificada') {
        $sesion_id = (int)($_POST['sesion_id'] ?? 0);
        $motivo    = trim($_POST['motivo_pausa'] ?? 'Descanso programado');
        if ($sesion_id > 0) {
            $stmt_p = $conexion->prepare("UPDATE sesiones_enfoque SET estado = 'pausada', motivo_pausa = ? WHERE id = ? AND usuario_id = ?");
            $stmt_p->bind_param("sii", $motivo, $sesion_id, $usuario_id);
            $stmt_p->execute();
            $stmt_p->close();
            header("Location: sala_de_enfoque_y_alertas.php?msg=pausada");
            exit;
        }
    } elseif ($accion === 'finalizar_sesion') {
        $sesion_id   = (int)($_POST['sesion_id'] ?? 0);
        $minutos_fin = max(1, (int)($_POST['duracion_real'] ?? $ajustes['tiempo_pomodoro']));
        if ($sesion_id > 0) {
            $stmt_f = $conexion->prepare("UPDATE sesiones_enfoque SET estado = 'finalizada', duracion_minutos = ?, fecha_fin = NOW() WHERE id = ? AND usuario_id = ?");
            $stmt_f->bind_param("iii", $minutos_fin, $sesion_id, $usuario_id);
            $stmt_f->execute();
            $stmt_f->close();
            header("Location: sala_de_enfoque_y_alertas.php?msg=finalizada");
            exit;
        }
    } elseif ($accion === 'guardar_politica_sala') {
        $sens   = $_POST['sensibilidad_anti_abandono'] ?? 'media';
        $alerta = $_POST['nivel_alerta'] ?? 'moderado';
        if (!in_array($sens, ['baja', 'media', 'alta'], true)) $sens = 'media';
        if (!in_array($alerta, ['suave', 'moderado', 'estricto'], true)) $alerta = 'moderado';

        $stmt_up = $conexion->prepare("INSERT INTO ajustes_estudio (usuario_id, sensibilidad_anti_abandono, nivel_alerta)
                                       VALUES (?, ?, ?)
                                       ON DUPLICATE KEY UPDATE sensibilidad_anti_abandono = VALUES(sensibilidad_anti_abandono), nivel_alerta = VALUES(nivel_alerta)");
        $stmt_up->bind_param("iss", $usuario_id, $sens, $alerta);
        $stmt_up->execute();
        $stmt_up->close();
        header("Location: sala_de_enfoque_y_alertas.php?msg=politica");
        exit;
    }
}

// Consultar sesión activa o pausada actual
$stmt_act = $conexion->prepare("SELECT * FROM sesiones_enfoque WHERE usuario_id = ? AND estado IN ('activa','pausada') ORDER BY fecha_inicio DESC LIMIT 1");
$stmt_act->bind_param("i", $usuario_id);
$stmt_act->execute();
$sesion_activa = $stmt_act->get_result()->fetch_assoc();
$stmt_act->close();

// Consultar documentos del usuario para el selector de inicio de sesión
$stmt_docs = $conexion->prepare("SELECT id, titulo, carpeta FROM documentos_academicos WHERE usuario_id = ? AND en_papelera = 0 ORDER BY fecha_subida DESC LIMIT 10");
$stmt_docs->bind_param("i", $usuario_id);
$stmt_docs->execute();
$docs_disponibles = $stmt_docs->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_docs->close();

// Consultar últimas sesiones registradas para la bitácora inferior
$stmt_rec = $conexion->prepare("SELECT * FROM sesiones_enfoque WHERE usuario_id = ? ORDER BY fecha_inicio DESC LIMIT 8");
$stmt_rec->bind_param("i", $usuario_id);
$stmt_rec->execute();
$sesiones_recientes = $stmt_rec->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_rec->close();

$alerta_activa = isset($_GET['alerta']) && $_GET['alerta'] === '1';

$msgs = [
    'iniciada'   => 'Sesión de enfoque iniciada y monitoreada en MySQL.',
    'reto_ok'    => '¡Reto mnemotécnico superado! Alerta silenciada y sesión restaurada.',
    'pausada'    => 'Pausa justificada registrada correctamente.',
    'finalizada' => 'Sesión finalizada y guardada en tu Historial de Sesiones.',
    'politica'   => 'Políticas anti-distracción actualizadas en MySQL.'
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
  <title>WORQUIZ — Sala de Enfoque y Alertas Anti-Abandono</title>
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
      <!-- Banner de Monitorización Activa -->
      <div class="relative overflow-hidden bg-[#ffffff] border border-[#e8e3dc] rounded-2xl shadow-sm p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 items-center gap-6">
        <div class="absolute -top-12 -right-12 w-64 h-64 bg-[#ffdbcd]/35 rounded-full blur-3xl pointer-events-none"></div>

        <div class="lg:col-span-7 flex items-start gap-4 relative z-10">
          <div class="relative flex-shrink-0 mt-0.5">
            <div class="w-12 h-12 rounded-2xl bg-[#fdf3ee] border border-[#f5d5c6] flex items-center justify-center text-[#a54310]">
              <span class="material-symbols-outlined text-[26px]">visibility</span>
            </div>
            <span class="absolute -bottom-1 -right-1 flex h-3.5 w-3.5">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#a54310] opacity-75"></span>
              <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-[#a54310]"></span>
            </span>
          </div>

          <div class="flex flex-col gap-1.5 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="font-label text-[11px] text-[#a54310] uppercase tracking-wider font-bold">Monitor de Telemetría Bidireccional</span>
              <span class="font-label text-[11px] bg-[#f8f6f2] border border-[#e8e3dc] px-2.5 py-0.5 rounded-full text-[#64667a] font-semibold">
                Sensibilidad: <?= e(ucfirst($ajustes['sensibilidad_anti_abandono'])) ?> • Alerta: <?= e(ucfirst($ajustes['nivel_alerta'])) ?>
              </span>
            </div>
            <h1 class="font-headline font-bold text-2xl sm:text-3xl text-[#12131b] tracking-tight">
              Sistema Anti-Abandono: <span class="text-[#a54310]"><?= $sesion_activa ? strtoupper(e($sesion_activa['estado'])) : 'LISTO PARA INICIAR' ?></span>
            </h1>
            <p class="font-body text-sm text-[#57534e] leading-relaxed max-w-xl">
              <?php if ($sesion_activa): ?>
                Estudiando <strong class="text-[#12131b]"><?= e($sesion_activa['documento_nombre']) ?></strong> (<?= e($sesion_activa['asignatura']) ?>) en modo <?= e($sesion_activa['modo_operativo']) ?>.
              <?php else: ?>
                Inicia una sesión de enfoque para activar el seguimiento por Page-Visibility API y registrar tu tiempo real en MySQL.
              <?php endif; ?>
            </p>
          </div>
        </div>

        <!-- Columna derecha: Telemetría o Inicio Rápido -->
        <div class="lg:col-span-5 bg-[#f8f6f2] border border-[#e8e3dc] p-5 rounded-2xl flex flex-col gap-4 relative z-10">
          <?php if ($sesion_activa): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
              <div class="flex flex-col">
                <span class="font-label text-[11px] font-bold text-[#78716c] uppercase tracking-wider">Cronómetro Foco</span>
                <div class="flex items-baseline gap-1 mt-1">
                  <span class="font-headline font-bold text-2xl text-[#12131b] tracking-tight" id="focus-timer">00:00</span>
                  <span class="font-label text-xs text-[#64667a] font-semibold">/ <?= (int)$sesion_activa['duracion_minutos'] ?>:00</span>
                </div>
              </div>
              <div class="flex flex-col sm:border-l sm:border-[#e8e3dc] sm:pl-4">
                <span class="font-label text-[11px] font-bold text-[#78716c] uppercase tracking-wider">Alertas / Fugas</span>
                <div class="flex items-baseline gap-1.5 mt-1">
                  <span class="font-headline font-bold text-2xl text-[#a54310]" id="alert-counter"><?= (int)$sesion_activa['alertas_disparadas'] ?></span>
                  <span class="font-label text-xs text-[#12131b] font-semibold">evento(s)</span>
                </div>
                <span class="font-label text-[11px] text-emerald-700 font-semibold mt-1">Eficacia: <?= round((float)$sesion_activa['eficacia_porcentaje'], 1) ?>%</span>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
              <form action="sala_de_enfoque_y_alertas.php" method="POST">
                <input name="accion" type="hidden" value="registrar_alerta" />
                <input name="sesion_id" type="hidden" value="<?= (int)$sesion_activa['id'] ?>" />
                <input name="segundos_fuga" type="hidden" value="6" />
                <button class="w-full py-2.5 px-3 rounded-xl bg-[#ffffff] hover:bg-[#a54310] hover:text-white border border-[#e8e3dc] text-[#12131b] font-label text-xs font-semibold flex items-center justify-center gap-1.5 transition-all" type="submit">
                  <span class="material-symbols-outlined text-[16px]">warning</span>
                  <span>Simular Abandono</span>
                </button>
              </form>
              <form action="sala_de_enfoque_y_alertas.php" method="POST">
                <input name="accion" type="hidden" value="finalizar_sesion" />
                <input name="sesion_id" type="hidden" value="<?= (int)$sesion_activa['id'] ?>" />
                <input id="input-duracion-real" name="duracion_real" type="hidden" value="<?= (int)$sesion_activa['duracion_minutos'] ?>" />
                <button class="w-full py-2.5 px-3 rounded-xl bg-[#a54310] hover:bg-[#87340b] text-white font-label text-xs font-semibold flex items-center justify-center gap-1.5 transition-all" type="submit">
                  <span class="material-symbols-outlined text-[16px]">stop_circle</span>
                  <span>Finalizar Sesión</span>
                </button>
              </form>
            </div>
          <?php else: ?>
            <form action="sala_de_enfoque_y_alertas.php" class="flex flex-col gap-3" method="POST">
              <input name="accion" type="hidden" value="iniciar_sesion" />
              <div class="grid grid-cols-2 gap-2">
                <input class="px-3 py-2 rounded-xl bg-[#ffffff] border border-[#e8e3dc] font-label text-xs text-[#12131b]" name="asignatura" placeholder="Asignatura" required type="text" value="Neurociencia" />
                <select class="px-3 py-2 rounded-xl bg-[#ffffff] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b]" name="modo_operativo">
                  <option value="Estricto">Modo Estricto</option>
                  <option value="Flexible">Modo Flexible</option>
                </select>
              </div>
              <input class="px-3 py-2 rounded-xl bg-[#ffffff] border border-[#e8e3dc] font-label text-xs text-[#12131b]" list="docs-list" name="documento_nombre" placeholder="Documento o tema de estudio..." required type="text" value="<?= !empty($docs_disponibles) ? e($docs_disponibles[0]['titulo']) : 'Lectura de Concentración' ?>" />
              <datalist id="docs-list">
                <?php foreach ($docs_disponibles as $d): ?>
                  <option value="<?= e($d['titulo']) ?>"></option>
                <?php endforeach; ?>
              </datalist>
              <button class="w-full py-2.5 px-4 rounded-xl bg-[#a54310] hover:bg-[#87340b] text-white font-label text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-2 shadow-sm transition-all" type="submit">
                <span class="material-symbols-outlined text-[18px]">play_circle</span>
                <span>Iniciar Sesión de Enfoque (<?= (int)$ajustes['tiempo_pomodoro'] ?> min)</span>
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($mensaje_ok !== ''): ?>
        <div class="p-4 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] text-[#7d2d00] font-label text-xs font-semibold flex items-center justify-between gap-2">
          <span class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">check_circle</span><?= e($mensaje_ok) ?></span>
          <button onclick="this.parentElement.remove()" type="button"><span class="material-symbols-outlined text-[16px]">close</span></button>
        </div>
      <?php endif; ?>

      <?php if ($mensaje_err !== ''): ?>
        <div class="p-4 rounded-xl bg-[#ffdad6] border border-[#ba1a1a]/30 text-[#93000a] font-label text-xs font-semibold flex items-center gap-2">
          <span class="material-symbols-outlined text-[18px]">error</span><span><?= e($mensaje_err) ?></span>
        </div>
      <?php endif; ?>

      <!-- Paneles Duales -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Columna Izquierda: Alerta Reactiva (5 cols) -->
        <div class="lg:col-span-5 flex flex-col gap-6">
          <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl shadow-sm p-6 flex flex-col gap-4 relative overflow-hidden transition-all duration-300 <?= $alerta_activa ? 'ring-2 ring-[#a54310]' : '' ?>" id="abandonment-alert-card">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[#a54310] text-[22px] <?= $alerta_activa ? 'animate-pulse' : '' ?>">campaign</span>
                <span class="font-label text-[11px] text-[#a54310] uppercase font-bold tracking-wider">
                  <?= $alerta_activa ? 'Protocolo de Fuga Disparado' : 'Monitor de Estabilidad' ?>
                </span>
              </div>
              <span class="font-label text-[11px] bg-[#f8f6f2] border border-[#e8e3dc] px-2.5 py-0.5 rounded-full text-[#64667a] font-semibold">
                <?= $alerta_activa ? 'Alerta Activa' : 'En Vigilancia' ?>
              </span>
            </div>

            <div class="p-4 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] flex flex-col gap-1.5">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#a54310] <?= $alerta_activa ? 'animate-ping' : '' ?>"></span>
                <h2 class="font-headline font-bold text-base sm:text-lg text-[#12131b]" id="alert-heading">
                  <?= $alerta_activa ? '¡Abandono Detectado!' : 'Ventana Anclada con Éxito' ?>
                </h2>
              </div>
              <p class="font-body text-xs sm:text-sm text-[#57534e] leading-relaxed">
                <?= $alerta_activa ? 'Responde el reto mnemotécnico de la derecha para validar tu regreso y restablecer la sesión.' : 'Cada cambio de pestaña o simulación queda registrado en MySQL en la tabla sesiones_enfoque.' ?>
              </p>
            </div>

            <!-- Visualizador de Onda Sonora -->
            <div class="w-full h-16 bg-[#ffffff] border border-[#e8e3dc] rounded-xl flex items-center justify-center px-4 overflow-hidden relative">
              <svg class="w-full h-12" preserveAspectRatio="xMidYMid meet" viewBox="0 0 360 48">
                <defs>
                  <linearGradient id="waveGradient" x1="0%" x2="100%" y1="0%" y2="0%">
                    <stop offset="0%" stop-color="#f2995d" stop-opacity="0.35"></stop>
                    <stop offset="50%" stop-color="#a54310" stop-opacity="1"></stop>
                    <stop offset="100%" stop-color="#f2995d" stop-opacity="0.35"></stop>
                  </linearGradient>
                </defs>
                <path id="stability-wave-bg"
                  d="M0,24 Q30,18 60,24 T120,24 T180,24 T240,24 T300,24 T360,24"
                  fill="none" stroke="#f2995d" stroke-linecap="round" stroke-opacity="0.35" stroke-width="1.5"></path>
                <path id="stability-wave-path"
                  d="M0,24 Q15,12 30,24 T60,24 T90,24 T120,24 T150,24 T180,24 T210,24 T240,24 T270,24 T300,24 T330,24 T360,24"
                  fill="none" stroke="url(#waveGradient)" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"></path>
              </svg>
            </div>
          </div>

          <!-- Configuración Rápida de Políticas -->
          <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl shadow-sm p-6 flex flex-col gap-4">
            <h3 class="font-headline font-bold text-base text-[#12131b] flex items-center gap-2">
              <span class="material-symbols-outlined text-[#a54310] text-[20px]">tune</span>
              <span>Políticas Rápidas de Sala</span>
            </h3>
            <form action="sala_de_enfoque_y_alertas.php" class="flex flex-col gap-3" method="POST">
              <input name="accion" type="hidden" value="guardar_politica_sala" />
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-label text-[11px] font-bold text-[#64667a] uppercase mb-1">Sensibilidad</label>
                  <select class="w-full px-3 py-2 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold" name="sensibilidad_anti_abandono">
                    <option value="baja" <?= $ajustes['sensibilidad_anti_abandono'] === 'baja' ? 'selected' : '' ?>>Baja</option>
                    <option value="media" <?= $ajustes['sensibilidad_anti_abandono'] === 'media' ? 'selected' : '' ?>>Media</option>
                    <option value="alta" <?= $ajustes['sensibilidad_anti_abandono'] === 'alta' ? 'selected' : '' ?>>Alta</option>
                  </select>
                </div>
                <div>
                  <label class="block font-label text-[11px] font-bold text-[#64667a] uppercase mb-1">Nivel de Alerta</label>
                  <select class="w-full px-3 py-2 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] font-label text-xs font-semibold" name="nivel_alerta">
                    <option value="suave" <?= $ajustes['nivel_alerta'] === 'suave' ? 'selected' : '' ?>>Suave</option>
                    <option value="moderado" <?= $ajustes['nivel_alerta'] === 'moderado' ? 'selected' : '' ?>>Moderado</option>
                    <option value="estricto" <?= $ajustes['nivel_alerta'] === 'estricto' ? 'selected' : '' ?>>Estricto</option>
                  </select>
                </div>
              </div>
              <button class="w-full py-2.5 rounded-xl bg-[#f8f6f2] hover:bg-[#f0ebe3] border border-[#e8e3dc] text-[#12131b] font-label text-xs font-semibold transition-all" type="submit">
                Guardar Política en MySQL
              </button>
            </form>
          </div>
        </div>

        <!-- Columna Derecha: Reto Mnemotécnico + Pausa Justificada (7 cols) -->
        <div class="lg:col-span-7 flex flex-col gap-6">
          <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl shadow-sm p-6 sm:p-8 flex flex-col gap-5" id="mnemonics-card">
            <div class="flex items-center justify-between flex-wrap gap-2">
              <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-[#a54310] text-white flex items-center justify-center font-label text-xs font-bold">Q</span>
                <span class="font-label text-[11px] text-[#a54310] font-bold uppercase tracking-wider">Puerta Cognitiva de Reingreso</span>
              </div>
              <div class="flex items-center gap-1.5 font-label text-xs bg-[#fdf3ee] border border-[#f5d5c6] px-3 py-1 rounded-full text-[#a54310] font-semibold">
                <span class="material-symbols-outlined text-[15px]">lock_reset</span>
                <span>Validación Activa</span>
              </div>
            </div>

            <div class="flex flex-col gap-1.5">
              <h3 class="font-headline font-bold text-lg sm:text-xl text-[#12131b] leading-snug">
                ¿Cuál es el neurotransmisor principal implicado en la transmisión sináptica de la vía motora somática?
              </h3>
              <p class="font-body text-xs sm:text-sm text-[#57534e]">
                Superar este reto suma reactivos acertados y mantiene tu índice de eficacia en MySQL.
              </p>
            </div>

            <form action="sala_de_enfoque_y_alertas.php" class="flex flex-col gap-3" method="POST">
              <input name="accion" type="hidden" value="validar_reto" />
              <input name="sesion_id" type="hidden" value="<?= (int)($sesion_activa['id'] ?? 0) ?>" />

              <label class="cursor-pointer p-4 rounded-xl bg-[#f8f6f2] hover:bg-[#fdf3ee]/60 border border-[#e8e3dc] flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                  <input class="w-4 h-4 text-[#a54310] accent-[#a54310]" name="quiz_neuro" required type="radio" value="opt1" />
                  <div>
                    <span class="font-headline font-bold text-sm text-[#12131b] block">Acetilcolina (ACh)</span>
                    <span class="font-body text-xs text-[#57534e]">Unión neuromuscular en la placa motora terminal</span>
                  </div>
                </div>
                <span class="font-label text-[11px] font-bold text-[#64667a]">Opción A</span>
              </label>

              <label class="cursor-pointer p-4 rounded-xl bg-[#f8f6f2] hover:bg-[#fdf3ee]/60 border border-[#e8e3dc] flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                  <input class="w-4 h-4 text-[#a54310] accent-[#a54310]" name="quiz_neuro" required type="radio" value="opt2" />
                  <div>
                    <span class="font-headline font-bold text-sm text-[#12131b] block">Dopamina (DA)</span>
                    <span class="font-body text-xs text-[#57534e]">Modulador del cuerpo estriado y sustancia negra</span>
                  </div>
                </div>
                <span class="font-label text-[11px] font-bold text-[#64667a]">Opción B</span>
              </label>

              <label class="cursor-pointer p-4 rounded-xl bg-[#f8f6f2] hover:bg-[#fdf3ee]/60 border border-[#e8e3dc] flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                  <input class="w-4 h-4 text-[#a54310] accent-[#a54310]" name="quiz_neuro" required type="radio" value="opt3" />
                  <div>
                    <span class="font-headline font-bold text-sm text-[#12131b] block">Ácido Gamma-aminobutírico (GABA)</span>
                    <span class="font-body text-xs text-[#57534e]">Inhibidor interneuronal medular primario</span>
                  </div>
                </div>
                <span class="font-label text-[11px] font-bold text-[#64667a]">Opción C</span>
              </label>

              <div class="flex justify-end pt-2">
                <button class="px-5 py-2.5 rounded-xl bg-[#a54310] hover:bg-[#87340b] text-white font-label text-xs sm:text-sm font-semibold shadow-md flex items-center gap-2" type="submit">
                  <span>Validar y Continuar Sesión</span>
                  <span class="material-symbols-outlined text-[18px]">check_circle</span>
                </button>
              </div>
            </form>
          </div>

          <?php if ($sesion_activa): ?>
          <!-- Desactivación Temporal Justificada -->
          <form action="sala_de_enfoque_y_alertas.php" class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm" method="POST">
            <input name="accion" type="hidden" value="pausar_justificada" />
            <input name="sesion_id" type="hidden" value="<?= (int)$sesion_activa['id'] ?>" />
            <div class="flex flex-col gap-0.5">
              <div class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px] text-[#a54310]">pause_circle</span>
                <span class="font-headline font-bold text-sm text-[#12131b]">Pausa Justificada</span>
              </div>
              <span class="font-body text-xs text-[#57534e]">Registra el motivo en la bitácora sin penalización.</span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <select class="h-9 px-3 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] text-[#12131b] font-label text-xs font-semibold" name="motivo_pausa">
                <option value="Descanso programado (5 min)">Descanso programado (5 min)</option>
                <option value="Búsqueda bibliográfica">Búsqueda bibliográfica</option>
                <option value="Urgencia académica">Urgencia académica</option>
              </select>
              <button class="px-3.5 py-2 rounded-xl bg-[#f8f6f2] hover:bg-[#f0ebe3] border border-[#e8e3dc] font-label text-xs font-semibold text-[#12131b]" type="submit">Pausar</button>
            </div>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <!-- Sección Inferior: Registro Reciente desde MySQL -->
      <div class="bg-[#ffffff] border border-[#e8e3dc] rounded-2xl shadow-sm p-6 sm:p-8 flex flex-col gap-5">
        <div class="flex items-center justify-between flex-wrap gap-2">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[#a54310] text-[22px]">history_toggle_off</span>
            <h3 class="font-headline font-bold text-base sm:text-lg text-[#12131b]">Sesiones de Enfoque y Eventos Registrados</h3>
          </div>
          <a class="font-label text-xs text-[#a54310] font-semibold hover:underline" href="historial_de_sesiones.php">Ver Historial Completo →</a>
        </div>

        <div class="overflow-x-auto w-full">
          <table class="w-full text-left border-collapse font-body text-sm">
            <thead>
              <tr class="bg-[#f8f6f2] border-b border-[#e8e3dc] text-[#64667a] font-label text-[11px] font-bold uppercase tracking-wider">
                <th class="py-3 px-4">Código / Fecha</th>
                <th class="py-3 px-4">Asignatura &amp; Documento</th>
                <th class="py-3 px-4">Modo</th>
                <th class="py-3 px-4">Alertas</th>
                <th class="py-3 px-4">Retos (OK/Err)</th>
                <th class="py-3 px-4 text-right">Eficacia</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#ece7e0] text-[#12131b]">
              <?php if (empty($sesiones_recientes)): ?>
                <tr>
                  <td class="py-6 px-4 text-center text-[#64667a]" colspan="6">Aún no has iniciado ninguna sesión en la Sala de Enfoque.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($sesiones_recientes as $ses): ?>
                  <tr class="hover:bg-[#f8f6f2]/70 transition-colors">
                    <td class="py-3.5 px-4 font-label text-xs">
                      <div class="font-bold text-[#12131b]"><?= e($ses['codigo_sesion']) ?></div>
                      <div class="text-[#64667a]"><?= e(date('d/m/Y H:i', strtotime($ses['fecha_inicio']))) ?></div>
                    </td>
                    <td class="py-3.5 px-4">
                      <div class="font-headline font-bold text-xs text-[#12131b]"><?= e($ses['asignatura']) ?></div>
                      <div class="font-label text-[11px] text-[#64667a]"><?= e($ses['documento_nombre']) ?></div>
                    </td>
                    <td class="py-3.5 px-4 font-label text-xs font-semibold"><?= e($ses['modo_operativo']) ?></td>
                    <td class="py-3.5 px-4 font-label text-xs"><?= (int)$ses['alertas_disparadas'] ?> alerta(s)</td>
                    <td class="py-3.5 px-4 font-label text-xs">
                      <span class="text-emerald-700 font-bold"><?= (int)$ses['reactivos_acertados'] ?></span> /
                      <span class="text-[#ba1a1a] font-bold"><?= (int)$ses['reactivos_fallidos'] ?></span>
                    </td>
                    <td class="py-3.5 px-4 font-label text-xs text-right font-bold text-[#a54310]">
                      <?= round((float)$ses['eficacia_porcentaje'], 1) ?>%
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <?php if ($sesion_activa): ?>
  <script>
    (function () {
      const timerEl = document.getElementById('focus-timer');
      const duracionEl = document.getElementById('input-duracion-real');
      let totalSeconds = 0;

      setInterval(function () {
        totalSeconds++;
        const mins = Math.floor(totalSeconds / 60);
        const secs = totalSeconds % 60;
        if (timerEl) {
          timerEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
        }
        if (duracionEl && mins >= 1) {
          duracionEl.value = mins;
        }
      }, 1000);

      // Page-Visibility API: registrar alerta real en MySQL si el usuario cambia de pestaña en modo Estricto
      <?php if ($sesion_activa['modo_operativo'] === 'Estricto'): ?>
      document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
          const fd = new FormData();
          fd.append('accion', 'registrar_alerta');
          fd.append('sesion_id', '<?= (int)$sesion_activa['id'] ?>');
          fd.append('segundos_fuga', '5');
          fd.append('ajax', '1');
          navigator.sendBeacon('sala_de_enfoque_y_alertas.php', fd);
          const counter = document.getElementById('alert-counter');
          if (counter) counter.textContent = parseInt(counter.textContent || '0', 10) + 1;
        }
      });
      <?php endif; ?>
    })();
  </script>
  <?php endif; ?>
  <script>
    (function () {
      const waveMain = document.getElementById('stability-wave-path');
      const waveEcho = document.getElementById('stability-wave-bg');
      if (!waveMain) return;

      const width = 360;
      const centerY = 24;
      const isAlert = <?= $alerta_activa ? 'true' : 'false' ?>;
      const maxAmp = isAlert ? 13 : 10.5;
      const speed = isAlert ? 0.085 : 0.045;
      let phase = 0;

      function buildWavePath(p, ampScale, freqShift) {
        let d = '';
        for (let x = 0; x <= width; x += 6) {
          const norm = x / width;
          const envelope = Math.sin(Math.PI * norm);
          const harmonic =
            Math.sin(x * (0.055 + freqShift) - p) * 0.65 +
            Math.sin(x * 0.105 - p * 1.45) * 0.35;
          const y = (centerY + harmonic * envelope * maxAmp * ampScale).toFixed(2);
          d += (x === 0 ? 'M' : ' L') + x + ',' + y;
        }
        return d;
      }

      function animateWave() {
        phase += speed;
        waveMain.setAttribute('d', buildWavePath(phase, 1, 0));
        if (waveEcho) {
          waveEcho.setAttribute('d', buildWavePath(phase * 0.72 + 1.4, 0.62, 0.008));
        }
        requestAnimationFrame(animateWave);
      }

      requestAnimationFrame(animateWave);
    })();
  </script>
</body>
</html>
