<?php
/**
 * Módulo de Acceso / Inicio de Sesión (login.php).
 * Valida credenciales contra MySQL usando password_verify() e inicia la sesión nativa $_SESSION.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

// Si el usuario ya tiene sesión iniciada, enviarlo directamente al portal de su rol
if (!empty($_SESSION['usuario_id'])) {
    header("Location: " . ruta_inicio_por_rol());
    exit;
}

$error_login = "";
$mensaje_info = "";
$email_previo = "";

// Mensajes informativos recibidos por URL (redirecciones desde registro, cierre o vistas protegidas)
if (isset($_GET['registro']) && $_GET['registro'] === 'exitoso') {
    $mensaje_info = "Cuenta creada correctamente. Ya puedes iniciar sesión con tus credenciales.";
} elseif (isset($_GET['cerrado']) && $_GET['cerrado'] === '1') {
    $mensaje_info = "Tu sesión se ha cerrado de forma segura.";
} elseif (isset($_GET['error']) && $_GET['error'] === 'sesion') {
    $error_login = "Debes iniciar sesión para acceder a las vistas internas de WORQUIZ.";
}

// Procesar envío del formulario de inicio de sesión
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_previo = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email_previo === '' || $password === '') {
        $error_login = "Por favor, ingresa tu correo electrónico y contraseña.";
    } else {
        // Consulta preparada para buscar al usuario por su correo único
        $sql = "SELECT id, nombre, correo, password_hash, rol FROM usuarios WHERE correo = ? LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $email_previo);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($fila = $resultado->fetch_assoc()) {
            // Verificar la contraseña encriptada con password_verify()
            if (password_verify($password, $fila['password_hash'])) {
                // Regenerar el ID de sesión para prevenir fijación de sesión
                session_regenerate_id(true);

                // Guardar los datos esenciales del usuario en la sesión nativa
                $_SESSION['usuario_id'] = (int)$fila['id'];
                $_SESSION['nombre']     = $fila['nombre'];
                $_SESSION['correo']     = $fila['correo'];
                $_SESSION['rol']        = normalizar_rol_usuario($fila['rol']);

                $stmt->close();
                header("Location: " . ruta_inicio_por_rol($_SESSION['rol']));
                exit;
            } else {
                $error_login = "Correo electrónico o contraseña incorrectos.";
            }
        } else {
            $error_login = "Correo electrónico o contraseña incorrectos.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>WORQUIZ — Acceso, Registro y Gestión de Sesión</title>
  <link href="https://fonts.googleapis.com" rel="preconnect" />
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect" />
  <link
    href="https://fonts.googleapis.com/css2?family=Climate+Crisis&amp;family=Vollkorn:ital,wght@0,400;0,600;0,700;1,400&amp;family=Chivo:wght@400;500;600;700&amp;display=swap"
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
            "secondary-container": "#f8d9ce",
            "inverse-primary": "#ffb597",
            "surface-variant": "#e4e2df",
            "on-secondary-container": "#755d55",
            "on-primary-container": "#ffd4c4",
            "surface-container-highest": "#e4e2df",
            "error-container": "#ffdad6",
            "on-error-container": "#93000a",
            "on-primary": "#ffffff",
            "surface-dim": "#dbdad7",
            secondary: "#705951",
            "surface-bright": "#fbf9f6",
            "inverse-surface": "#30312f",
            error: "#ba1a1a",
            "tertiary-fixed-dim": "#ffb688",
            "tertiary-fixed": "#ffdbc7",
            "on-primary-fixed": "#360f00",
            "on-secondary-fixed": "#281811",
            "on-secondary-fixed-variant": "#57423a",
            "on-primary-fixed-variant": "#7d2d00",
            "on-surface": "#1b1c1a",
            "on-secondary": "#ffffff",
            "terracotta-deep": "#7d2d00",
            "surface-tint": "#a1400c",
            "on-tertiary-fixed-variant": "#733600",
            background: "#fbf9f6",
            "surface-container": "#efeeeb",
            "surface-container-lowest": "#ffffff",
            "primary-fixed-dim": "#ffb597",
            surface: "#fbf9f6",
            "on-background": "#1b1c1a",
            "secondary-fixed-dim": "#dec0b5",
            "outline-variant": "#dec0b6",
            "surface-container-high": "#eae8e5",
            "surface-container-low": "#f5f3f0",
            outline: "#8a7269",
            "terracotta-accent": "#a54310",
            "secondary-fixed": "#fbdcd1",
            "on-tertiary-container": "#ffd5bd",
            "ink-muted": "#6b5d56",
            "tertiary-container": "#954f1a",
            "on-tertiary": "#ffffff",
            "ivory-surface": "#fbf8f4",
            "on-surface-variant": "#57423a",
            primary: "#822f00",
            "inverse-on-surface": "#f2f0ed",
            "on-error": "#ffffff",
            "primary-fixed": "#ffdbcd",
            "primary-container": "#a54310",
            "parchment-border": "#ded5cb",
            "on-tertiary-fixed": "#311300",
            tertiary: "#773802",
            "ink-primary": "#1f1a17"
          },
          borderRadius: {
            DEFAULT: "0.125rem",
            lg: "0.25rem",
            xl: "0.5rem",
            full: "0.75rem"
          },
          fontFamily: {
            headline: ["Chivo", "sans-serif"],
            body: ["Vollkorn", "serif"],
            label: ["Chivo", "sans-serif"],
            display: ["Climate Crisis", "sans-serif"]
          }
        }
      }
    }
  </script>
</head>

<body
  class="bg-[#fbf9f6] font-body text-[#1f1a17] antialiased min-h-screen flex flex-col justify-between selection:bg-secondary-container selection:text-primary">
  <!-- Top Navigation Header (Público / Sin menú interno expuesto) -->
  <header
    class="fixed top-0 w-full z-50 bg-[#ffffff]/90 backdrop-blur-md border-b border-[#ded8cf] shadow-[0_1px_6px_rgba(31,26,23,0.03)]">
    <div class="h-20 max-w-7xl mx-auto px-6 md:px-12 flex items-center justify-between">
      <a class="flex items-center gap-2.5" href="login.php">
        <span class="font-display text-lg md:text-xl text-[#a54310] tracking-wider">WORQUIZ</span>
        <span
          class="font-label text-xs uppercase px-2 py-0.5 rounded bg-[#f8d9ce] text-[#a54310] font-bold tracking-wider">Edu</span>
      </a>
      <div class="flex items-center gap-3">
        <span
          class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#f5f3f0] border border-[#ded8cf] font-label text-xs text-[#6b5d56] font-semibold">
          <span class="w-2 h-2 rounded-full bg-[#a54310]"></span>
          Portal de Autenticación
        </span>
        <div
          class="w-9 h-9 rounded-full bg-[#f8d9ce] border border-[#ded8cf] flex items-center justify-center text-[#a54310]">
          <span class="material-symbols-outlined text-[19px]">lock_person</span>
        </div>
      </div>
    </div>
  </header>

  <main class="w-full pt-20 bg-[#fbf9f6] flex-grow flex flex-col">
    <div class="w-full max-w-7xl mx-auto px-6 md:px-12 py-10 md:py-14">
      <!-- Encabezado Editorial -->
      <div
        class="w-full flex flex-col md:flex-row md:items-end justify-between gap-6 pb-6 mb-8 border-b border-[#ded8cf]">
        <div class="flex flex-col max-w-2xl">
          <div
            class="flex items-center gap-2 text-[#a54310] font-label text-xs uppercase tracking-widest mb-2 font-bold">
            <span class="inline-block w-2.5 h-2.5 rounded-full bg-[#a54310] animate-pulse"></span>
            <span>Módulo RF-M01 • Acceso y Gestión de Sesión</span>
          </div>
          <h1 class="font-headline text-2xl md:text-3xl font-bold text-[#1f1a17] tracking-tight leading-snug">
            Acceso al Entorno de Enfoque &amp; Control de Sesión
          </h1>
          <p class="font-body text-base md:text-lg text-[#6b5d56] mt-2 leading-relaxed">
            Inicia sesión con tu cuenta institucional o crea un perfil nuevo para sincronizar tus bloques Pomodoro,
            analíticas de concentración y cuestionarios de refuerzo.
          </p>
        </div>
        <!-- Chip de estado -->
        <div
          class="flex items-center gap-3 bg-[#ffffff] border border-[#ded8cf] px-4 py-2.5 rounded-full self-start md:self-auto shadow-sm">
          <span class="material-symbols-outlined text-[#a54310] text-[20px]">verified_user</span>
          <div class="flex flex-col text-left">
            <span class="font-label text-xs text-[#1f1a17] font-bold uppercase tracking-wide">Sesión Cifrada</span>
            <span class="font-label text-[11px] text-[#6b5d56] font-normal">Entorno Académico WORQUIZ</span>
          </div>
        </div>
      </div>

      <!-- Grid Principal 12 Columnas -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- COLUMNA IZQUIERDA: RF-M01-01 / RF-M01-02 Login y Registro (7 Cols) -->
        <div
          class="lg:col-span-7 flex flex-col bg-[#ffffff] border border-[#ded8cf] p-6 md:p-8 rounded-xl shadow-sm relative overflow-hidden">
          <div class="absolute -top-24 -right-24 w-64 h-64 rounded-full bg-[#f8d9ce]/40 blur-3xl pointer-events-none">
          </div>

          <div class="flex flex-col gap-2 mb-6">
            <div class="flex items-center justify-between border-b border-[#e8e3dc] pb-2.5">
              <span class="font-label text-xs font-bold text-[#6b5d56] uppercase tracking-wider">RF-M01-01 •
                Autenticación</span>
              <span class="font-label text-xs text-[#705951] font-semibold">Periodo Académico 2026</span>
            </div>
            <h2 class="font-headline text-xl font-bold text-[#1f1a17] tracking-tight mt-1" id="auth-heading">
              Iniciar Sesión
            </h2>
            <p class="font-body text-sm md:text-base text-[#6b5d56]" id="auth-subtitle">
              Ingresa tus credenciales registradas para retomar tus sesiones de estudio y evaluaciones.
            </p>
          </div>

          <?php if ($error_login !== ""): ?>
            <div class="mb-5 p-3.5 rounded-lg bg-[#ffdad6] border border-[#ba1a1a]/30 text-[#93000a] font-label text-xs font-semibold flex items-center gap-2">
              <span class="material-symbols-outlined text-[18px]">error</span>
              <span><?= e($error_login) ?></span>
            </div>
          <?php endif; ?>

          <?php if ($mensaje_info !== ""): ?>
            <div class="mb-5 p-3.5 rounded-lg bg-[#faede6] border border-[#a54310]/30 text-[#7d2d00] font-label text-xs font-semibold flex items-center gap-2">
              <span class="material-symbols-outlined text-[18px]">check_circle</span>
              <span><?= e($mensaje_info) ?></span>
            </div>
          <?php endif; ?>

          <!-- Selector de Pestañas: Iniciar Sesión / Crear Cuenta -->
          <div class="grid grid-cols-2 p-1.5 bg-[#f5f3f0] border border-[#e8e3dc] rounded-lg mb-6">
            <button
              class="flex items-center justify-center gap-2 py-2 px-3 rounded-md bg-[#ffffff] text-[#a54310] shadow-sm font-label text-xs font-bold transition-all border border-[#ded8cf]"
              id="tab-login" onclick="switchAuthTab('login')" type="button">
              <span class="material-symbols-outlined text-[17px]">login</span>
              <span>Iniciar Sesión</span>
            </button>
            <button
              class="flex items-center justify-center gap-2 py-2 px-3 rounded-md text-[#6b5d56] hover:text-[#1f1a17] font-label text-xs font-semibold transition-all"
              id="tab-register" onclick="switchAuthTab('register')" type="button">
              <span class="material-symbols-outlined text-[17px]">person_add</span>
              <span>Crear Cuenta</span>
            </button>
          </div>

          <!-- Formulario de Inicio de Sesión -->
          <form action="login.php" class="flex flex-col gap-4" id="form-login" method="POST">
            <div class="flex flex-col gap-1.5">
              <label class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider flex justify-between"
                for="login-email">
                <span>Correo Electrónico</span>
                <span class="font-body text-xs text-[#6b5d56] font-normal normal-case">ej.
                  usuario@correo.edu.co</span>
              </label>
              <div class="relative flex items-center">
                <span
                  class="material-symbols-outlined absolute left-3.5 text-[#8a7269] text-[20px]">alternate_email</span>
                <input
                  class="w-full pl-11 pr-4 py-3 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg font-label text-sm text-[#1f1a17] placeholder:text-[#6b5d56]/50 focus:bg-[#ffffff] focus:outline-none focus:ring-2 focus:ring-[#a54310]/30 focus:border-[#a54310] transition-all"
                  id="login-email" name="email" placeholder="Ingresa tu correo institucional o personal" required
                  type="email" value="<?= e($email_previo) ?>" />
              </div>
            </div>

            <div class="flex flex-col gap-1.5">
              <div class="flex items-center justify-between">
                <label class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider" for="login-pass">
                  Contraseña
                </label>
                <a class="font-label text-xs text-[#a54310] hover:text-[#7d2d00] font-semibold transition-colors"
                  href="registro.php">
                  ¿Aún no tienes cuenta?
                </a>
              </div>
              <div class="relative flex items-center">
                <span class="material-symbols-outlined absolute left-3.5 text-[#8a7269] text-[20px]">lock</span>
                <input
                  class="w-full pl-11 pr-12 py-3 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg font-label text-sm text-[#1f1a17] placeholder:text-[#6b5d56]/50 focus:bg-[#ffffff] focus:outline-none focus:ring-2 focus:ring-[#a54310]/30 focus:border-[#a54310] transition-all"
                  id="login-pass" name="password" placeholder="••••••••••••" required type="password" />
                <button class="absolute right-3.5 p-1 text-[#8a7269] hover:text-[#1f1a17] transition-colors"
                  onclick="togglePasswordVisibility('login-pass', 'eye-icon-login')"
                  title="Mostrar u ocultar contraseña" type="button">
                  <span class="material-symbols-outlined text-[20px]" id="eye-icon-login">visibility</span>
                </button>
              </div>
            </div>

            <div class="flex items-center justify-between pt-1">
              <label class="flex items-center gap-2 cursor-pointer group">
                <input checked
                  class="w-4 h-4 rounded border-[#ded8cf] text-[#a54310] accent-[#a54310] cursor-pointer focus:ring-[#a54310]/30"
                  id="remember-device" name="remember" type="checkbox" />
                <span class="font-body text-sm text-[#6b5d56] group-hover:text-[#1f1a17] transition-colors select-none">
                  Mantener sesión iniciada en este equipo
                </span>
              </label>
              <span class="font-label text-xs text-[#705951] font-semibold hidden sm:inline-block">TTL: 14 días</span>
            </div>

            <button
              class="mt-2 w-full py-3.5 px-6 bg-[#a54310] text-[#ffffff] font-label text-sm uppercase tracking-wider font-bold rounded-lg shadow hover:bg-[#822f00] active:scale-[0.99] transition-all duration-150 flex items-center justify-center gap-2 group"
              type="submit">
              <span>Ingresar a WORQUIZ</span>
              <span
                class="material-symbols-outlined text-[18px] transition-transform duration-150 group-hover:translate-x-1">arrow_forward</span>
            </button>
          </form>

          <!-- Formulario de Registro (Oculto por defecto, envía a registro.php) -->
          <form action="registro.php" class="hidden flex-col gap-4" id="form-register" method="POST">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="flex flex-col gap-1.5">
                <label class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider" for="reg-name">
                  Nombre Completo
                </label>
                <div class="relative flex items-center">
                  <span class="material-symbols-outlined absolute left-3.5 text-[#8a7269] text-[20px]">person</span>
                  <input
                    class="w-full pl-11 pr-4 py-3 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg font-label text-sm text-[#1f1a17] placeholder:text-[#6b5d56]/50 focus:bg-[#ffffff] focus:outline-none focus:ring-2 focus:ring-[#a54310]/30 focus:border-[#a54310] transition-all"
                    id="reg-name" name="nombre" placeholder="Ej. Laura Gómez" required type="text" />
                </div>
              </div>

              <div class="flex flex-col gap-1.5">
                <label class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider" for="reg-role">
                  Perfil Académico
                </label>
                <select
                  class="w-full px-3.5 py-3 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg font-label text-sm text-[#1f1a17] focus:bg-[#ffffff] focus:outline-none focus:ring-2 focus:ring-[#a54310]/30 focus:border-[#a54310] transition-all"
                  id="reg-role" name="rol">
                  <option value="estudiante">Estudiante / Aprendiz</option>
                  <option value="investigador">Investigador / Posgrado</option>
                  <option value="docente">Docente / Instructor</option>
                </select>
              </div>
            </div>

            <div class="flex flex-col gap-1.5">
              <label class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider" for="reg-email">
                Correo Electrónico
              </label>
              <div class="relative flex items-center">
                <span
                  class="material-symbols-outlined absolute left-3.5 text-[#8a7269] text-[20px]">alternate_email</span>
                <input
                  class="w-full pl-11 pr-4 py-3 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg font-label text-sm text-[#1f1a17] placeholder:text-[#6b5d56]/50 focus:bg-[#ffffff] focus:outline-none focus:ring-2 focus:ring-[#a54310]/30 focus:border-[#a54310] transition-all"
                  id="reg-email" name="email" placeholder="nombre@correo.edu.co" required type="email" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="flex flex-col gap-1.5">
                <label class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider" for="reg-pass">
                  Contraseña
                </label>
                <div class="relative flex items-center">
                  <span class="material-symbols-outlined absolute left-3.5 text-[#8a7269] text-[20px]">lock</span>
                  <input
                    class="w-full pl-11 pr-10 py-3 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg font-label text-sm text-[#1f1a17] placeholder:text-[#6b5d56]/50 focus:bg-[#ffffff] focus:outline-none focus:ring-2 focus:ring-[#a54310]/30 focus:border-[#a54310] transition-all"
                    id="reg-pass" minlength="8" name="password" placeholder="Mínimo 8 caracteres" required
                    type="password" />
                  <button class="absolute right-3 p-1 text-[#8a7269] hover:text-[#1f1a17] transition-colors"
                    onclick="togglePasswordVisibility('reg-pass', 'eye-icon-reg')" type="button">
                    <span class="material-symbols-outlined text-[19px]" id="eye-icon-reg">visibility</span>
                  </button>
                </div>
              </div>

              <div class="flex flex-col gap-1.5">
                <label class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider"
                  for="reg-pass-confirm">
                  Confirmar Contraseña
                </label>
                <div class="relative flex items-center">
                  <span class="material-symbols-outlined absolute left-3.5 text-[#8a7269] text-[20px]">lock_reset</span>
                  <input
                    class="w-full pl-11 pr-4 py-3 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg font-label text-sm text-[#1f1a17] placeholder:text-[#6b5d56]/50 focus:bg-[#ffffff] focus:outline-none focus:ring-2 focus:ring-[#a54310]/30 focus:border-[#a54310] transition-all"
                    id="reg-pass-confirm" minlength="8" name="password_confirm" placeholder="Repite tu contraseña"
                    required type="password" />
                </div>
              </div>
            </div>

            <button
              class="mt-2 w-full py-3.5 px-6 bg-[#a54310] text-[#ffffff] font-label text-sm uppercase tracking-wider font-bold rounded-lg shadow hover:bg-[#822f00] active:scale-[0.99] transition-all duration-150 flex items-center justify-center gap-2 group"
              type="submit">
              <span>Registrar Cuenta y Comenzar</span>
              <span
                class="material-symbols-outlined text-[18px] transition-transform duration-150 group-hover:translate-x-1">how_to_reg</span>
            </button>
          </form>

          <!-- Pie informativo -->
          <div
            class="mt-8 pt-4 border-t border-[#e8e3dc] flex flex-col sm:flex-row sm:items-center justify-between gap-2 font-label text-xs text-[#6b5d56]">
            <div class="flex items-center gap-1.5">
              <span class="material-symbols-outlined text-[#a54310] text-[16px]">verified</span>
              <span>Autenticación Segura WORQUIZ</span>
            </div>
            <div class="flex items-center gap-3">
              <span>RF-M01-01</span>
              <span>•</span>
              <span class="text-[#a54310] font-semibold">Privacidad Académica</span>
            </div>
          </div>
        </div>

        <!-- COLUMNA DERECHA: RF-M01-03 Gestión de Sesión Previa (5 Cols) -->
        <div class="lg:col-span-5 flex flex-col gap-6">
          <div
            class="bg-[#ffffff] border border-[#ded8cf] rounded-xl p-6 shadow-sm flex flex-col relative transition-all duration-300"
            id="session-card">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#e8e3dc]">
              <div class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[#a54310] text-[18px]">history</span>
                <span class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider">RF-M01-03 • Control
                  de Sesión</span>
              </div>
              <span
                class="px-2.5 py-1 rounded-full bg-[#f8d9ce] text-[#7d2d00] font-label text-[11px] font-bold tracking-wide flex items-center gap-1.5"
                id="session-badge">
                <span class="w-1.5 h-1.5 rounded-full bg-[#a54310] animate-ping"></span>
                En Espera
              </span>
            </div>

            <!-- Perfil de sesión previa con ícono local -->
            <div class="flex items-center gap-4 mb-4">
              <div class="relative shrink-0">
                <div
                  class="w-14 h-14 rounded-full bg-[#f8d9ce] border-2 border-[#ded8cf] shadow-sm flex items-center justify-center text-[#a54310]">
                  <span class="material-symbols-outlined text-[28px]">person</span>
                </div>
                <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-[#a54310] ring-2 ring-[#ffffff]"
                  title="Equipo Reconocido"></span>
              </div>
              <div class="flex flex-col min-w-0">
                <h3 class="font-headline text-lg font-bold text-[#1f1a17] tracking-tight truncate">
                  Entorno Académico
                </h3>
                <p class="font-label text-xs text-[#a54310] font-bold tracking-wide uppercase">
                  Autenticación MySQL + $_SESSION
                </p>
                <span class="font-label text-xs text-[#6b5d56]">
                  Protegido con password_hash()
                </span>
              </div>
            </div>

            <!-- Bloque de estudio informativo -->
            <div class="p-4 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg mb-4 flex flex-col gap-1.5">
              <div class="flex items-center justify-between">
                <span class="font-label text-[11px] font-bold text-[#6b5d56] uppercase tracking-wider">Estado de Acceso
                  Interno</span>
                <span class="font-label text-xs text-[#705951] font-semibold">Vistas protegidas</span>
              </div>
              <div class="flex items-center gap-2 text-[#1f1a17] font-body text-base font-semibold mt-0.5">
                <span class="material-symbols-outlined text-[#a54310] text-[20px]">neurology</span>
                <span>Dashboard, Tareas, Cuestionarios y Ajustes</span>
              </div>
              <div class="w-full bg-[#e8e3dc] h-2 rounded-full mt-2 overflow-hidden">
                <div class="bg-[#a54310] h-full rounded-full w-2/3"></div>
              </div>
            </div>

            <!-- Metadatos de sesión -->
            <div class="grid grid-cols-2 gap-2.5 mb-5 text-left">
              <div class="flex flex-col p-2.5 bg-[#f5f3f0] border border-[#ded8cf] rounded">
                <span class="font-label text-[11px] text-[#6b5d56] uppercase">Base de Datos</span>
                <span class="font-label text-xs text-[#1f1a17] font-semibold mt-0.5">worquiz_db (utf8mb4)</span>
              </div>
              <div class="flex flex-col p-2.5 bg-[#f5f3f0] border border-[#ded8cf] rounded">
                <span class="font-label text-[11px] text-[#6b5d56] uppercase">Dirección IP</span>
                <span class="font-label text-xs text-[#1f1a17] font-semibold mt-0.5"><?= e($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') ?></span>
              </div>
              <div class="flex flex-col p-2.5 bg-[#f5f3f0] border border-[#ded8cf] col-span-2 rounded">
                <span class="font-label text-[11px] text-[#6b5d56] uppercase">Seguridad de Sesión</span>
                <div class="flex items-center gap-1.5 text-[#1f1a17] font-label text-xs font-semibold mt-0.5">
                  <span class="material-symbols-outlined text-[16px] text-[#8a7269]">verified_user</span>
                  <span>Sesión Nativa PHP • Verificación obligatoria</span>
                </div>
              </div>
            </div>

            <!-- Enfocar inicio de sesión -->
            <button class="w-full py-3 px-4 bg-[#f5f3f0] hover:bg-[#eae8e5] text-[#1f1a17] border border-[#ded8cf] rounded-lg font-label text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-2 transition-all mb-3 shadow-sm"
              onclick="switchAuthTab('login'); document.getElementById('login-email').focus();" type="button">
              <span class="material-symbols-outlined text-[#a54310] text-[20px]">play_circle</span>
              <span>Iniciar Sesión para Continuar</span>
            </button>

            <!-- Descartar sesión local (RF-M01-03) -->
            <div class="flex flex-col gap-2 pt-1">
              <button
                class="w-full py-3 px-4 bg-[#ffffff] hover:bg-[#ffdad6]/40 text-[#ba1a1a] border border-[#ffdad6] rounded-lg font-label text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-2 transition-all shadow-sm"
                onclick="discardLocalSession()" type="button">
                <span class="material-symbols-outlined text-[18px]">delete_sweep</span>
                <span>Limpiar Datos Temporales del Navegador</span>
              </button>
              <p class="font-body text-xs text-[#6b5d56] px-1 text-center leading-relaxed">
                Al limpiar, se eliminarán de inmediato los datos temporales almacenados localmente en este navegador.
              </p>
            </div>
          </div>

          <!-- Guía de seguridad en equipos compartidos -->
          <div class="bg-[#ffffff] border border-[#ded8cf] rounded-xl p-5 md:p-6 flex flex-col gap-2 shadow-sm">
            <div class="flex items-center gap-2 text-[#705951]">
              <span class="material-symbols-outlined text-[20px]">policy</span>
              <span class="font-label text-xs uppercase font-bold tracking-wider">Uso en Equipos Compartidos</span>
            </div>
            <p class="font-body text-sm text-[#6b5d56] leading-relaxed">
              Si utilizas un computador de sala de estudio o biblioteca, cierra siempre tu sesión antes de
              retirarte para proteger tu historial académico.
            </p>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer class="w-full bg-[#ffffff] border-t border-[#ded8cf] py-8">
    <div
      class="max-w-7xl mx-auto px-6 md:px-12 flex flex-col md:flex-row items-center justify-between gap-4 text-center md:text-left">
      <div class="flex flex-col gap-1">
        <span class="font-display text-sm text-[#a54310] tracking-wider">WORQUIZ</span>
        <span class="font-body text-xs text-[#6b5d56]">© 2026 Plataforma de Alta Concentración y Refuerzo
          Académico.</span>
      </div>
      <div class="flex flex-wrap items-center justify-center gap-4 font-label text-xs text-[#6b5d56]">
        <span>Privacidad Académica</span>
        <span class="text-[#ded8cf]">•</span>
        <span>Gestión de Sesión RF-M01</span>
      </div>
    </div>
  </footer>

  <script>
    function switchAuthTab(type) {
      const loginTab = document.getElementById('tab-login');
      const registerTab = document.getElementById('tab-register');
      const loginForm = document.getElementById('form-login');
      const registerForm = document.getElementById('form-register');
      const heading = document.getElementById('auth-heading');
      const subtitle = document.getElementById('auth-subtitle');

      if (type === 'login') {
        loginTab.className = "flex items-center justify-center gap-2 py-2 px-3 rounded-md bg-[#ffffff] text-[#a54310] shadow-sm font-label text-xs font-bold transition-all border border-[#ded8cf]";
        registerTab.className = "flex items-center justify-center gap-2 py-2 px-3 rounded-md text-[#6b5d56] hover:text-[#1f1a17] font-label text-xs font-semibold transition-all";
        loginForm.classList.remove('hidden');
        registerForm.classList.add('hidden');
        registerForm.classList.remove('flex');
        heading.textContent = 'Iniciar Sesión';
        subtitle.textContent = 'Ingresa tus credenciales registradas para retomar tus sesiones de estudio y evaluaciones.';
      } else {
        registerTab.className = "flex items-center justify-center gap-2 py-2 px-3 rounded-md bg-[#ffffff] text-[#a54310] shadow-sm font-label text-xs font-bold transition-all border border-[#ded8cf]";
        loginTab.className = "flex items-center justify-center gap-2 py-2 px-3 rounded-md text-[#6b5d56] hover:text-[#1f1a17] font-label text-xs font-semibold transition-all";
        loginForm.classList.add('hidden');
        registerForm.classList.remove('hidden');
        registerForm.classList.add('flex');
        heading.textContent = 'Crear Cuenta Nueva';
        subtitle.textContent = 'Registra tus datos para comenzar a medir tu tiempo de enfoque y consolidar tu aprendizaje.';
      }
    }

    function togglePasswordVisibility(inputId, iconId) {
      const passInput = document.getElementById(inputId);
      const eyeIcon = document.getElementById(iconId);
      if (passInput.type === 'password') {
        passInput.type = 'text';
        eyeIcon.textContent = 'visibility_off';
      } else {
        passInput.type = 'password';
        eyeIcon.textContent = 'visibility';
      }
    }

    function discardLocalSession() {
      try { localStorage.clear(); sessionStorage.clear(); } catch (e) {}
      const sessionCard = document.getElementById('session-card');
      if (sessionCard) {
        sessionCard.style.opacity = '0.4';
        sessionCard.style.pointerEvents = 'none';
        setTimeout(() => {
          sessionCard.innerHTML = `
            <div class="p-6 flex flex-col items-center justify-center text-center gap-3">
              <span class="material-symbols-outlined text-[#a54310] text-[44px]">check_circle</span>
              <h4 class="font-headline text-base font-bold text-[#1f1a17]">Datos Locales Limpiados</h4>
              <p class="font-body text-sm text-[#6b5d56] max-w-sm">
                Se han eliminado los datos temporales almacenados en este navegador.
              </p>
              <button onclick="location.reload()" class="mt-2 font-label text-xs font-bold text-[#a54310] underline" type="button">
                Restaurar vista
              </button>
            </div>
          `;
          sessionCard.style.opacity = '1';
          sessionCard.style.pointerEvents = 'auto';
        }, 300);
      }
    }
  </script>
</body>

</html>
