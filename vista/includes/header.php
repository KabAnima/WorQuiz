<?php
/**
 * Barra de navegación superior centralizada de WORQUIZ (includes/header.php).
 * Se adapta dinámicamente al rol en $_SESSION['rol'] (estudiante, docente, investigador),
 * mantiene el diseño durazno suave, el punto verde de sesión activa y el popover de perfil alineado a la derecha.
 */

$pagina_activa = $pagina_activa ?? '';
$nav_nombre    = $_SESSION['nombre'] ?? 'Usuario';
$nav_correo    = $_SESSION['correo'] ?? 'usuario@worquiz.edu';
$nav_rol_raw   = $_SESSION['rol'] ?? 'estudiante';

if (function_exists('normalizar_rol_usuario')) {
    $nav_rol = normalizar_rol_usuario($nav_rol_raw);
} else {
    $r_tmp = strtolower(trim((string)$nav_rol_raw));
    $nav_rol = str_contains($r_tmp, 'docente') ? 'docente' : (str_contains($r_tmp, 'investigador') ? 'investigador' : 'estudiante');
}

if (function_exists('etiqueta_rol_usuario')) {
    $nav_rol_label = etiqueta_rol_usuario($nav_rol);
} else {
    $nav_rol_label = $nav_rol === 'docente'
        ? 'Docente / Instructor'
        : ($nav_rol === 'investigador' ? 'Investigador / Posgrado' : 'Estudiante / Aprendiz');
}

// Configuración de enlace principal y menú desplegable por rol
if ($nav_rol === 'docente') {
    $nav_home_href  = 'dashboard_docente.php';
    $nav_home_label = 'Panel Docente';
    $nav_home_keys  = ['dashboard', 'dashboard_docente'];
    $nav_grupos = [
        'gestion' => [
            'label' => 'Gestión Académica',
            'icon'  => 'school',
            'items' => [
                'asignar_tareas' => [
                    'href'  => 'dashboard_docente.php?seccion=tareas#asignar-tareas',
                    'label' => 'Asignar Tareas a Estudiantes',
                    'desc'  => 'Actividades académicas con fecha límite',
                    'icon'  => 'assignment_add',
                ],
                'crear_cuestionario' => [
                    'href'  => 'dashboard_docente.php?seccion=cuestionarios#crear-cuestionario',
                    'label' => 'Crear Cuestionarios',
                    'desc'  => 'Evaluaciones de refuerzo y reactivos',
                    'icon'  => 'quiz',
                ],
                'publicar_guia' => [
                    'href'  => 'dashboard_docente.php?seccion=material#publicar-material',
                    'label' => 'Publicar Material Guía',
                    'desc'  => 'Lecturas oficiales para el grupo',
                    'icon'  => 'menu_book',
                ],
            ],
        ],
        'seguimiento' => [
            'label' => 'Seguimiento',
            'icon'  => 'insights',
            'items' => [
                'rendimiento_grupo' => [
                    'href'  => 'dashboard_docente.php?seccion=rendimiento#rendimiento-grupo',
                    'label' => 'Rendimiento del Grupo',
                    'desc'  => 'Cumplimiento, foco y promedios reales',
                    'icon'  => 'groups',
                ],
                'exportacion' => [
                    'href'  => 'exportacion_de_progreso_y_portabilidad_academica.php',
                    'label' => 'Reportes y Exportación',
                    'desc'  => 'Descargas CSV, JSON y respaldo',
                    'icon'  => 'ios_share',
                ],
            ],
        ],
    ];
} elseif ($nav_rol === 'investigador') {
    $nav_home_href  = 'dashboard_investigador.php';
    $nav_home_label = 'Panel Investigación';
    $nav_home_keys  = ['dashboard', 'dashboard_investigador'];
    $nav_grupos = [
        'analisis' => [
            'label' => 'Análisis y Fuentes',
            'icon'  => 'biotech',
            'items' => [
                'lectura' => [
                    'href'  => 'espacio_de_lectura_y_resumen.php?profundidad=deep',
                    'label' => 'Lectura IA Avanzada',
                    'desc'  => 'Análisis profundo y extracción crítica',
                    'icon'  => 'auto_stories',
                ],
                'documentos' => [
                    'href'  => 'mis_documentos_academicos.php',
                    'label' => 'Repositorio Documental',
                    'desc'  => 'Artículos, PDFs y fuentes indexadas',
                    'icon'  => 'folder_open',
                ],
                'sintesis' => [
                    'href'  => 'dashboard_investigador.php?seccion=sintesis#sintesis-notas',
                    'label' => 'Síntesis y Notas',
                    'desc'  => 'Fichas bibliográficas y anotaciones',
                    'icon'  => 'edit_note',
                ],
            ],
        ],
        'metricas' => [
            'label' => 'Métricas y Datos',
            'icon'  => 'monitoring',
            'items' => [
                'historial' => [
                    'href'  => 'historial_de_sesiones.php',
                    'label' => 'Sesiones de Estudio',
                    'desc'  => 'Bitácora de inmersión y estabilidad',
                    'icon'  => 'history',
                ],
                'exportacion' => [
                    'href'  => 'exportacion_de_progreso_y_portabilidad_academica.php',
                    'label' => 'Exportación de Datos',
                    'desc'  => 'Datasets CSV, JSON y verificación SHA-256',
                    'icon'  => 'ios_share',
                ],
            ],
        ],
    ];
} else {
    $nav_home_href  = 'dashboard_analitica.php';
    $nav_home_label = 'Dashboard';
    $nav_home_keys  = ['dashboard'];
    $nav_grupos = [
        'concentracion' => [
            'label' => 'Concentración',
            'icon'  => 'center_focus_strong',
            'items' => [
                'tareas' => [
                    'href'  => 'tareas_de_enfoque.php',
                    'label' => 'Tareas',
                    'desc'  => 'Tablero Kanban y bloques Pomodoro',
                    'icon'  => 'checklist',
                ],
                'sala' => [
                    'href'  => 'sala_de_enfoque_y_alertas.php',
                    'label' => 'Sala Enfoque',
                    'desc'  => 'Monitor anti-abandono y alertas',
                    'icon'  => 'visibility',
                ],
            ],
        ],
        'estudio' => [
            'label' => 'Estudio',
            'icon'  => 'menu_book',
            'items' => [
                'lectura' => [
                    'href'  => 'espacio_de_lectura_y_resumen.php',
                    'label' => 'Lectura IA',
                    'desc'  => 'Visor de lectura y resúmenes',
                    'icon'  => 'auto_stories',
                ],
                'documentos' => [
                    'href'  => 'mis_documentos_academicos.php',
                    'label' => 'Documentos',
                    'desc'  => 'Biblioteca de PDFs y apuntes',
                    'icon'  => 'folder_open',
                ],
                'cuestionarios' => [
                    'href'  => 'seleccion_cuestionario_refuerzo.php',
                    'label' => 'Cuestionarios',
                    'desc'  => 'Evaluaciones de refuerzo activo',
                    'icon'  => 'quiz',
                ],
            ],
        ],
        'progreso' => [
            'label' => 'Progreso',
            'icon'  => 'monitoring',
            'items' => [
                'historial' => [
                    'href'  => 'historial_de_sesiones.php',
                    'label' => 'Historial',
                    'desc'  => 'Bitácora de sesiones y eficacia',
                    'icon'  => 'history',
                ],
                'exportacion' => [
                    'href'  => 'exportacion_de_progreso_y_portabilidad_academica.php',
                    'label' => 'Exportación',
                    'desc'  => 'Descargas CSV, JSON y Anki',
                    'icon'  => 'ios_share',
                ],
            ],
        ],
    ];
}

if (!function_exists('wq_e')) {
    function wq_e(?string $texto): string
    {
        return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
    }
}
?>
<header
  class="fixed top-0 w-full z-50 bg-[#ffffff]/90 backdrop-blur-xl border-b border-[#e8e3dc] shadow-[0_1px_8px_rgba(18,19,27,0.04)]">
  <div class="h-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 flex items-center justify-between gap-6">
    <!-- Bloque Izquierdo: Logo + Menú Central Adaptado por Rol -->
    <div class="flex items-center gap-6 min-w-0">
      <a class="flex items-center gap-2 shrink-0" href="<?= wq_e($nav_home_href) ?>">
        <span class="font-display text-lg tracking-wider text-[#a54310]">WORQUIZ</span>
        <span
          class="font-label text-xs uppercase px-2 py-0.5 rounded bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-bold tracking-wider">Edu</span>
      </a>

      <!-- Menú Principal de Navegación (Escritorio) -->
      <nav aria-label="Navegación principal" class="hidden xl:flex items-center gap-1.5 font-label text-sm whitespace-nowrap">
        <?php
        $dashboard_activo = in_array($pagina_activa, $nav_home_keys, true);
        $dashboard_clases = $dashboard_activo
            ? 'px-3.5 py-2 rounded-lg bg-[#a54310] text-white font-semibold shadow-sm transition-all flex items-center gap-1.5'
            : 'px-3.5 py-2 rounded-lg text-[#64667a] hover:text-[#12131b] hover:bg-[#f0ebe3] transition-all font-medium flex items-center gap-1.5';
        ?>
        <a <?= $dashboard_activo ? 'aria-current="page"' : '' ?> class="<?= $dashboard_clases ?>" href="<?= wq_e($nav_home_href) ?>">
          <span><?= wq_e($nav_home_label) ?></span>
        </a>

        <?php foreach ($nav_grupos as $grupo_id => $grupo):
            $grupo_activo = array_key_exists($pagina_activa, $grupo['items']);
            $btn_clases = $grupo_activo
                ? 'nav-dropdown-btn px-3.5 py-2 rounded-lg bg-[#a54310] text-white font-semibold shadow-sm transition-all flex items-center gap-1 cursor-pointer'
                : 'nav-dropdown-btn px-3.5 py-2 rounded-lg text-[#64667a] hover:text-[#12131b] hover:bg-[#f0ebe3] transition-all font-medium flex items-center gap-1 cursor-pointer';
        ?>
          <div class="relative nav-dropdown-wrapper" data-dropdown="<?= wq_e($grupo_id) ?>">
            <button aria-expanded="false" aria-haspopup="true" class="<?= $btn_clases ?>" type="button">
              <span><?= wq_e($grupo['label']) ?></span>
              <span class="text-[11px] leading-none opacity-85 transition-transform duration-150 nav-chevron">▾</span>
            </button>

            <!-- Panel Flotante Desplegable -->
            <div
              class="nav-dropdown-panel hidden absolute left-0 top-full pt-2 w-64 z-50"
              role="menu">
              <div class="rounded-2xl bg-[#ffffff] border border-[#e8e3dc] shadow-xl p-2 flex flex-col gap-1">
                <?php foreach ($grupo['items'] as $clave_item => $item):
                    $item_activo = ($pagina_activa === $clave_item);
                    $item_clases = $item_activo
                        ? 'px-3 py-2.5 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-semibold flex items-start gap-2.5 transition-all'
                        : 'px-3 py-2.5 rounded-xl border border-transparent text-[#12131b] hover:bg-[#fdf3ee] hover:text-[#a54310] flex items-start gap-2.5 transition-all';
                ?>
                  <a <?= $item_activo ? 'aria-current="page"' : '' ?> class="<?= $item_clases ?>"
                    href="<?= wq_e($item['href']) ?>" role="menuitem">
                    <span class="material-symbols-outlined text-[18px] mt-0.5 <?= $item_activo ? 'text-[#a54310]' : 'text-[#8a7269]' ?>">
                      <?= wq_e($item['icon']) ?>
                    </span>
                    <div class="min-w-0">
                      <span class="block text-xs font-bold leading-tight"><?= wq_e($item['label']) ?></span>
                      <span class="block font-body text-[11px] text-[#64667a] leading-snug mt-0.5"><?= wq_e($item['desc']) ?></span>
                    </div>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </nav>
    </div>

    <!-- Bloque Derecho del Usuario (shrink-0 y relativo al extremo derecho de la barra superior) -->
    <div class="flex items-center gap-2.5 shrink-0 whitespace-nowrap relative" id="header-user-actions">
      <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#f8f6f2] border border-[#e8e3dc]">
        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
        <span class="font-label text-xs tracking-wide text-[#64667a] font-semibold max-w-[130px] truncate">
          <?= wq_e($nav_nombre) ?>
        </span>
      </div>

      <!-- Botón del Ícono de Perfil -->
      <button aria-expanded="false" aria-haspopup="true"
        class="w-9 h-9 rounded-full bg-[#fdf3ee] hover:bg-[#ffdbcd] border border-[#a54310]/30 flex items-center justify-center text-[#a54310] transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#a54310]/30"
        id="profile-popover-btn" title="Ver perfil de usuario" type="button">
        <span class="material-symbols-outlined text-[19px]">person</span>
      </button>

      <!-- Acceso Directo Cerrar Sesión -->
      <a class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-label text-xs tracking-wide <?= $pagina_activa === 'cierre' ? 'bg-[#a54310] text-white shadow-sm' : 'bg-[#f8f6f2] text-[#292524] hover:bg-[#f0ebe3] hover:text-[#a54310] border border-[#e8e3dc]' ?> transition-all"
        href="cierre_de_sesion.php" title="Cerrar sesión">
        <span class="material-symbols-outlined text-[16px]">logout</span>
        <span class="hidden md:inline font-semibold">Cerrar sesión</span>
      </a>

      <!-- Botón Menú Móvil / Tablet -->
      <button
        class="xl:hidden w-9 h-9 rounded-lg bg-[#f8f6f2] border border-[#e8e3dc] flex items-center justify-center text-[#12131b] hover:bg-[#f0ebe3] transition-colors"
        id="mobile-nav-btn" title="Menú de navegación" type="button">
        <span class="material-symbols-outlined text-[20px]">menu</span>
      </button>

      <!-- Tarjeta Flotante (Popover) alineada al extremo derecho de la barra superior -->
      <div
        class="hidden absolute right-0 top-full mt-2.5 w-72 rounded-2xl bg-[#ffffff] border border-[#e8e3dc] shadow-xl p-4 z-50 whitespace-normal"
        id="profile-popover-card" role="dialog" aria-label="Información del perfil">
        <div class="flex items-center gap-3 pb-3 border-b border-[#ece7e0]">
          <div class="w-11 h-11 rounded-full bg-[#fdf3ee] border border-[#f5d5c6] flex items-center justify-center text-[#a54310] shrink-0">
            <span class="material-symbols-outlined text-[24px]">account_circle</span>
          </div>
          <div class="min-w-0 flex-1">
            <p class="font-headline font-bold text-sm text-[#12131b] truncate"><?= wq_e($nav_nombre) ?></p>
            <p class="font-label text-xs text-[#64667a] truncate"><?= wq_e($nav_correo) ?></p>
            <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-[10px] font-bold uppercase tracking-wider">
              <?= wq_e($nav_rol_label) ?>
            </span>
          </div>
        </div>

        <div class="pt-2.5 flex flex-col gap-1 font-label text-xs">
          <a class="px-3 py-2 rounded-lg <?= $pagina_activa === 'ajustes' ? 'bg-[#fdf3ee] text-[#a54310] font-semibold' : 'text-[#12131b] hover:bg-[#f8f6f2] hover:text-[#a54310]' ?> flex items-center gap-2 transition-colors"
            href="configuracion_y_politicas_anti_distraccion.php">
            <span class="material-symbols-outlined text-[17px] text-[#a54310]">tune</span>
            <span>Ajustes de Estudio</span>
          </a>
          <a class="px-3 py-2 rounded-lg <?= $pagina_activa === 'exportacion' ? 'bg-[#fdf3ee] text-[#a54310] font-semibold' : 'text-[#12131b] hover:bg-[#f8f6f2] hover:text-[#a54310]' ?> flex items-center gap-2 transition-colors"
            href="exportacion_de_progreso_y_portabilidad_academica.php">
            <span class="material-symbols-outlined text-[17px] text-[#a54310]">ios_share</span>
            <span>Portabilidad y Exportación</span>
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Menú Desplegable Móvil / Tablet -->
  <div class="hidden xl:hidden bg-[#ffffff] border-t border-[#e8e3dc] px-4 py-3 shadow-lg" id="mobile-nav-drawer">
    <nav class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 font-label text-xs">
      <a class="flex items-center gap-2 px-3 py-2.5 rounded-xl <?= $dashboard_activo ? 'bg-[#a54310] text-white font-semibold' : 'bg-[#f8f6f2] text-[#12131b] hover:bg-[#fdf3ee] hover:text-[#a54310]' ?> transition-colors"
        href="<?= wq_e($nav_home_href) ?>">
        <span class="material-symbols-outlined text-[16px]">analytics</span>
        <span><?= wq_e($nav_home_label) ?></span>
      </a>
      <?php foreach ($nav_grupos as $grupo): ?>
        <?php foreach ($grupo['items'] as $clave_item => $item):
            $activo = ($pagina_activa === $clave_item);
        ?>
          <a class="flex items-center gap-2 px-3 py-2.5 rounded-xl <?= $activo ? 'bg-[#a54310] text-white font-semibold' : 'bg-[#f8f6f2] text-[#12131b] hover:bg-[#fdf3ee] hover:text-[#a54310]' ?> transition-colors"
            href="<?= wq_e($item['href']) ?>">
            <span class="material-symbols-outlined text-[16px]"><?= wq_e($item['icon']) ?></span>
            <span><?= wq_e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <a class="flex items-center gap-2 px-3 py-2.5 rounded-xl <?= $pagina_activa === 'ajustes' ? 'bg-[#a54310] text-white font-semibold' : 'bg-[#f8f6f2] text-[#12131b] hover:bg-[#fdf3ee] hover:text-[#a54310]' ?> transition-colors"
        href="configuracion_y_politicas_anti_distraccion.php">
        <span class="material-symbols-outlined text-[16px]">tune</span>
        <span>Ajustes</span>
      </a>
    </nav>
  </div>
</header>

<script>
  (function initWorquizHeader() {
    const profileBtn  = document.getElementById('profile-popover-btn');
    const profileCard = document.getElementById('profile-popover-card');
    const mobileBtn   = document.getElementById('mobile-nav-btn');
    const mobileMenu  = document.getElementById('mobile-nav-drawer');
    const dropdownWrappers = document.querySelectorAll('.nav-dropdown-wrapper');

    function closeAllDropdowns(exceptWrapper) {
      dropdownWrappers.forEach(function (wrapper) {
        if (wrapper === exceptWrapper) return;
        const panel = wrapper.querySelector('.nav-dropdown-panel');
        const btn   = wrapper.querySelector('.nav-dropdown-btn');
        if (panel) panel.classList.add('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
      });
    }

    dropdownWrappers.forEach(function (wrapper) {
      const btn   = wrapper.querySelector('.nav-dropdown-btn');
      const panel = wrapper.querySelector('.nav-dropdown-panel');
      let closeTimer = null;

      if (!btn || !panel) return;

      // Abrir al pasar el cursor (hover)
      wrapper.addEventListener('mouseenter', function () {
        if (closeTimer) clearTimeout(closeTimer);
        closeAllDropdowns(wrapper);
        panel.classList.remove('hidden');
        btn.setAttribute('aria-expanded', 'true');
        if (profileCard) profileCard.classList.add('hidden');
      });

      wrapper.addEventListener('mouseleave', function () {
        closeTimer = setTimeout(function () {
          panel.classList.add('hidden');
          btn.setAttribute('aria-expanded', 'false');
        }, 120);
      });

      // Alternar al hacer clic
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        const estabaOculto = panel.classList.contains('hidden');
        closeAllDropdowns(wrapper);
        if (estabaOculto) {
          panel.classList.remove('hidden');
          btn.setAttribute('aria-expanded', 'true');
        } else {
          panel.classList.add('hidden');
          btn.setAttribute('aria-expanded', 'false');
        }
        if (profileCard) profileCard.classList.add('hidden');
        if (mobileMenu) mobileMenu.classList.add('hidden');
      });

      panel.addEventListener('click', function (e) {
        e.stopPropagation();
      });
    });

    if (profileBtn && profileCard) {
      profileBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        closeAllDropdowns(null);
        const isHidden = profileCard.classList.toggle('hidden');
        profileBtn.setAttribute('aria-expanded', String(!isHidden));
        if (mobileMenu) mobileMenu.classList.add('hidden');
      });

      profileCard.addEventListener('click', function (e) {
        e.stopPropagation();
      });
    }

    if (mobileBtn && mobileMenu) {
      mobileBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        closeAllDropdowns(null);
        mobileMenu.classList.toggle('hidden');
        if (profileCard) profileCard.classList.add('hidden');
      });
    }

    document.addEventListener('click', function () {
      closeAllDropdowns(null);
      if (profileCard) profileCard.classList.add('hidden');
      if (profileBtn) profileBtn.setAttribute('aria-expanded', 'false');
      if (mobileMenu) mobileMenu.classList.add('hidden');
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeAllDropdowns(null);
        if (profileCard) profileCard.classList.add('hidden');
        if (profileBtn) profileBtn.setAttribute('aria-expanded', 'false');
        if (mobileMenu) mobileMenu.classList.add('hidden');
      }
    });
  })();
</script>
