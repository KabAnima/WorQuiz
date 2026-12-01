<?php
/**
 * Módulo de Registro de Usuarios (registro.php).
 * Procesa el formulario de registro, valida correo único, encripta la contraseña
 * con password_hash() y redirige a login.php al completarse exitosamente.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

// Si ya hay sesión iniciada, redirigir al portal correspondiente al rol
if (!empty($_SESSION['usuario_id'])) {
    header("Location: " . ruta_inicio_por_rol());
    exit;
}

$error_registro = "";
$nombre = "";
$correo = "";
$rol = "estudiante";

// Procesar petición POST del formulario de registro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre           = trim($_POST['nombre'] ?? '');
    $rol              = trim($_POST['rol'] ?? 'estudiante');
    $correo           = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // Validar que el rol pertenezca a los valores permitidos
    $roles_permitidos = ['estudiante', 'investigador', 'docente'];
    if (!in_array($rol, $roles_permitidos, true)) {
        $rol = 'estudiante';
    }

    // Validaciones básicas de campos
    if ($nombre === '' || $correo === '' || $password === '' || $password_confirm === '') {
        $error_registro = "Todos los campos obligatorios deben completarse.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error_registro = "El formato del correo electrónico no es válido.";
    } elseif (strlen($password) < 8) {
        $error_registro = "La contraseña debe tener al menos 8 caracteres.";
    } elseif ($password !== $password_confirm) {
        $error_registro = "Las contraseñas ingresadas no coinciden.";
    } else {
        // 1. Verificar que el correo electrónico sea único en la tabla usuarios
        $sql_verificar = "SELECT id FROM usuarios WHERE correo = ? LIMIT 1";
        $stmt_verificar = $conexion->prepare($sql_verificar);
        $stmt_verificar->bind_param("s", $correo);
        $stmt_verificar->execute();
        $stmt_verificar->store_result();

        if ($stmt_verificar->num_rows > 0) {
            $error_registro = "El correo electrónico ya está registrado. Intenta iniciar sesión.";
            $stmt_verificar->close();
        } else {
            $stmt_verificar->close();

            // 2. Encriptar la contraseña de forma segura usando password_hash()
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // 3. Insertar el nuevo usuario en la tabla usuarios
            $sql_insertar = "INSERT INTO usuarios (nombre, correo, password_hash, rol) VALUES (?, ?, ?, ?)";
            $stmt_insertar = $conexion->prepare($sql_insertar);
            $stmt_insertar->bind_param("ssss", $nombre, $correo, $password_hash, $rol);

            if ($stmt_insertar->execute()) {
                $nuevo_usuario_id = $stmt_insertar->insert_id;
                $stmt_insertar->close();

                // 4. Crear configuración de estudio inicial por defecto para el nuevo usuario
                $sql_ajustes = "INSERT INTO ajustes_estudio (usuario_id, tiempo_pomodoro, sensibilidad_anti_abandono, nivel_alerta, nivel_detalle, modulacion_dinamica, frecuencia_quiz)
                                VALUES (?, 25, 'media', 'moderado', 3, 1, 'return')";
                $stmt_ajustes = $conexion->prepare($sql_ajustes);
                $stmt_ajustes->bind_param("i", $nuevo_usuario_id);
                $stmt_ajustes->execute();
                $stmt_ajustes->close();

                // 5. Redirigir al login con mensaje de confirmación
                header("Location: login.php?registro=exitoso");
                exit;
            } else {
                $error_registro = "No se pudo completar el registro. Intenta nuevamente.";
                $stmt_insertar->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>WORQUIZ — Registro de Cuenta</title>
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
          Portal de Registro
        </span>
        <div
          class="w-9 h-9 rounded-full bg-[#f8d9ce] border border-[#ded8cf] flex items-center justify-center text-[#a54310]">
          <span class="material-symbols-outlined text-[19px]">person_add</span>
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
            Registro de Cuenta Académica &amp; Control de Sesión
          </h1>
          <p class="font-body text-base md:text-lg text-[#6b5d56] mt-2 leading-relaxed">
            Crea tu perfil en WORQUIZ para sincronizar tus bloques Pomodoro, analíticas de concentración y cuestionarios de refuerzo.
          </p>
        </div>
        <div
          class="flex items-center gap-3 bg-[#ffffff] border border-[#ded8cf] px-4 py-2.5 rounded-full self-start md:self-auto shadow-sm">
          <span class="material-symbols-outlined text-[#a54310] text-[20px]">verified_user</span>
          <div class="flex flex-col text-left">
            <span class="font-label text-xs text-[#1f1a17] font-bold uppercase tracking-wide">Contraseña Cifrada</span>
            <span class="font-label text-[11px] text-[#6b5d56] font-normal">Hash Seguro PHP</span>
          </div>
        </div>
      </div>

      <!-- Grid Principal 12 Columnas -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- COLUMNA IZQUIERDA (7 Cols) -->
        <div
          class="lg:col-span-7 flex flex-col bg-[#ffffff] border border-[#ded8cf] p-6 md:p-8 rounded-xl shadow-sm relative overflow-hidden">
          <div class="absolute -top-24 -right-24 w-64 h-64 rounded-full bg-[#f8d9ce]/40 blur-3xl pointer-events-none">
          </div>

          <div class="flex flex-col gap-2 mb-6">
            <div class="flex items-center justify-between border-b border-[#e8e3dc] pb-2.5">
              <span class="font-label text-xs font-bold text-[#6b5d56] uppercase tracking-wider">RF-M01-02 •
                Registro de Usuario</span>
              <span class="font-label text-xs text-[#705951] font-semibold">Periodo Académico 2026</span>
            </div>
            <h2 class="font-headline text-xl font-bold text-[#1f1a17] tracking-tight mt-1" id="auth-heading">
              Crear Cuenta Nueva
            </h2>
            <p class="font-body text-sm md:text-base text-[#6b5d56]" id="auth-subtitle">
              Registra tus datos para comenzar a medir tu tiempo de enfoque y consolidar tu aprendizaje.
            </p>
          </div>

          <?php if ($error_registro !== ""): ?>
            <div class="mb-5 p-3.5 rounded-lg bg-[#ffdad6] border border-[#ba1a1a]/30 text-[#93000a] font-label text-xs font-semibold flex items-center gap-2">
              <span class="material-symbols-outlined text-[18px]">error</span>
              <span><?= e($error_registro) ?></span>
            </div>
          <?php endif; ?>

          <!-- Selector de Pestañas -->
          <div class="grid grid-cols-2 p-1.5 bg-[#f5f3f0] border border-[#e8e3dc] rounded-lg mb-6">
            <a class="flex items-center justify-center gap-2 py-2 px-3 rounded-md text-[#6b5d56] hover:text-[#1f1a17] font-label text-xs font-semibold transition-all"
              href="login.php">
              <span class="material-symbols-outlined text-[17px]">login</span>
              <span>Iniciar Sesión</span>
            </a>
            <span
              class="flex items-center justify-center gap-2 py-2 px-3 rounded-md bg-[#ffffff] text-[#a54310] shadow-sm font-label text-xs font-bold transition-all border border-[#ded8cf]">
              <span class="material-symbols-outlined text-[17px]">person_add</span>
              <span>Crear Cuenta</span>
            </span>
          </div>

          <!-- Formulario de Registro -->
          <form action="registro.php" class="flex flex-col gap-4" id="form-register" method="POST">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="flex flex-col gap-1.5">
                <label class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider" for="reg-name">
                  Nombre Completo
                </label>
                <div class="relative flex items-center">
                  <span class="material-symbols-outlined absolute left-3.5 text-[#8a7269] text-[20px]">person</span>
                  <input
                    class="w-full pl-11 pr-4 py-3 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg font-label text-sm text-[#1f1a17] placeholder:text-[#6b5d56]/50 focus:bg-[#ffffff] focus:outline-none focus:ring-2 focus:ring-[#a54310]/30 focus:border-[#a54310] transition-all"
                    id="reg-name" name="nombre" placeholder="Ej. Laura Gómez" required type="text"
                    value="<?= e($nombre) ?>" />
                </div>
              </div>

              <div class="flex flex-col gap-1.5">
                <label class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider" for="reg-role">
                  Perfil Académico
                </label>
                <select
                  class="w-full px-3.5 py-3 bg-[#fcfbf9] border border-[#ded8cf] rounded-lg font-label text-sm text-[#1f1a17] focus:bg-[#ffffff] focus:outline-none focus:ring-2 focus:ring-[#a54310]/30 focus:border-[#a54310] transition-all"
                  id="reg-role" name="rol">
                  <option value="estudiante" <?= $rol === 'estudiante' ? 'selected' : '' ?>>Estudiante / Aprendiz</option>
                  <option value="investigador" <?= $rol === 'investigador' ? 'selected' : '' ?>>Investigador / Posgrado</option>
                  <option value="docente" <?= $rol === 'docente' ? 'selected' : '' ?>>Docente / Instructor</option>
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
                  id="reg-email" name="email" placeholder="nombre@correo.edu.co" required type="email"
                  value="<?= e($correo) ?>" />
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
              <span>RF-M01-02</span>
              <span>•</span>
              <span class="text-[#a54310] font-semibold">Correo Único Verificado</span>
            </div>
          </div>
        </div>

        <!-- COLUMNA DERECHA (5 Cols) -->
        <div class="lg:col-span-5 flex flex-col gap-6">
          <div class="bg-[#ffffff] border border-[#ded8cf] rounded-xl p-6 shadow-sm flex flex-col gap-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#e8e3dc]">
              <div class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[#a54310] text-[18px]">shield_lock</span>
                <span class="font-label text-xs font-bold text-[#1f1a17] uppercase tracking-wider">Beneficios del Perfil</span>
              </div>
              <span class="px-2.5 py-1 rounded-full bg-[#f8d9ce] text-[#7d2d00] font-label text-[11px] font-bold">MySQL Sync</span>
            </div>
            <p class="font-body text-sm text-[#6b5d56] leading-relaxed">
              Al crear tu cuenta, WORQUIZ inicializa automáticamente tus políticas Pomodoro y de concentración en la base de datos para guardar tus tareas, tiempos de enfoque y resultados de cuestionarios.
            </p>
            <a class="w-full py-3 px-4 bg-[#f5f3f0] hover:bg-[#eae8e5] text-[#1f1a17] border border-[#ded8cf] rounded-lg font-label text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-2 transition-all shadow-sm"
              href="login.php">
              <span class="material-symbols-outlined text-[#a54310] text-[20px]">login</span>
              <span>¿Ya tienes cuenta? Inicia Sesión</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </main>

  <footer class="w-full bg-[#ffffff] border-t border-[#ded8cf] py-8">
    <div
      class="max-w-7xl mx-auto px-6 md:px-12 flex flex-col md:flex-row items-center justify-between gap-4 text-center md:text-left">
      <div class="flex flex-col gap-1">
        <span class="font-display text-sm text-[#a54310] tracking-wider">WORQUIZ</span>
        <span class="font-body text-xs text-[#6b5d56]">© 2026 Plataforma de Alta Concentración y Refuerzo Académico.</span>
      </div>
      <div class="flex flex-wrap items-center justify-center gap-4 font-label text-xs text-[#6b5d56]">
        <span>Privacidad Académica</span>
        <span class="text-[#ded8cf]">•</span>
        <span>Gestión de Sesión RF-M01</span>
      </div>
    </div>
  </footer>

  <script>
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
  </script>
</body>

</html>
