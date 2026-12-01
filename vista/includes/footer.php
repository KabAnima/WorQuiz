<?php
/**
 * Pie de página unificado de WORQUIZ (includes/footer.php).
 * Mantiene el diseño en tonos durazno suave y activa los 3 enlaces legales/informativos:
 * - Privacidad Académica
 * - Métricas de Rendimiento
 * - Soporte Tutorial
 */
?>
<footer class="w-full bg-[#ffffff] border-t border-[#e8e3dc] py-12 mt-12">
  <div class="max-w-7xl mx-auto px-6 lg:px-12 flex flex-col md:flex-row items-center justify-between gap-6">
    <div class="flex flex-col gap-1 text-center md:text-left">
      <span class="font-display text-sm tracking-wide text-[#a54310]">WORQUIZ</span>
      <p class="font-body text-xs text-[#64667a]">Plataforma de alta concentración y maestría cognitiva.</p>
    </div>
    <div class="flex flex-wrap items-center justify-center gap-6 font-label text-xs text-[#64667a]">
      <button class="hover:text-[#a54310] transition-colors cursor-pointer font-semibold"
        onclick="openFooterModal('modal-privacidad-academica')" type="button">
        Privacidad Académica
      </button>
      <button class="hover:text-[#a54310] transition-colors cursor-pointer font-semibold"
        onclick="openFooterModal('modal-metricas-rendimiento')" type="button">
        Métricas de Rendimiento
      </button>
      <button class="hover:text-[#a54310] transition-colors cursor-pointer font-semibold"
        onclick="openFooterModal('modal-soporte-tutorial')" type="button">
        Soporte Tutorial
      </button>
    </div>
    <div class="font-label text-xs text-[#64667a]">© 2026 WORQUIZ. Todos los derechos reservados.</div>
  </div>
</footer>

<!-- Modal 1: Privacidad Académica -->
<div class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 footer-info-modal" id="modal-privacidad-academica">
  <div class="fixed inset-0 bg-[#12131b]/45 backdrop-blur-xs" onclick="closeFooterModal('modal-privacidad-academica')"></div>
  <div class="relative bg-[#ffffff] border border-[#e8e3dc] rounded-2xl max-w-lg w-full p-6 sm:p-7 shadow-2xl z-10 flex flex-col gap-4">
    <div class="flex items-center justify-between pb-3 border-b border-[#ece7e0]">
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] flex items-center justify-center text-[#a54310]">
          <span class="material-symbols-outlined text-[20px]">verified_user</span>
        </div>
        <div>
          <h3 class="font-headline font-bold text-base text-[#12131b]">Privacidad Académica &amp; Soberanía</h3>
          <span class="font-label text-[11px] text-[#64667a]">Protección de Datos WORQUIZ</span>
        </div>
      </div>
      <button class="p-1.5 rounded-lg hover:bg-[#f8f6f2] text-[#64667a]" onclick="closeFooterModal('modal-privacidad-academica')" type="button">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <div class="space-y-3 font-body text-sm text-[#57534e] leading-relaxed">
      <p>
        Tus credenciales se almacenan cifradas mediante <strong class="text-[#12131b]">password_hash()</strong> y todas tus vistas están protegidas por sesiones nativas PHP (<code class="font-mono text-xs text-[#a54310]">$_SESSION</code>).
      </p>
      <div class="p-3.5 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] text-xs space-y-1.5 font-label">
        <div class="flex items-center gap-2 text-[#12131b] font-semibold">
          <span class="material-symbols-outlined text-[16px] text-[#a54310]">lock</span>
          <span>Aislamiento por usuario (usuario_id)</span>
        </div>
        <p class="font-body text-[#64667a]">Cada tarea, documento, resumen, sesión y exportación pertenece exclusivamente a tu cuenta.</p>
      </div>
    </div>

    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-[#ece7e0]">
      <a class="px-4 py-2 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-xs font-semibold hover:bg-[#ffdbcd]/50 transition-colors"
        href="exportacion_de_progreso_y_portabilidad_academica.php">Portabilidad de Datos</a>
      <button class="px-4 py-2 rounded-xl bg-[#a54310] text-white font-label text-xs font-semibold"
        onclick="closeFooterModal('modal-privacidad-academica')" type="button">Entendido</button>
    </div>
  </div>
</div>

<!-- Modal 2: Métricas de Rendimiento -->
<div class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 footer-info-modal" id="modal-metricas-rendimiento">
  <div class="fixed inset-0 bg-[#12131b]/45 backdrop-blur-xs" onclick="closeFooterModal('modal-metricas-rendimiento')"></div>
  <div class="relative bg-[#ffffff] border border-[#e8e3dc] rounded-2xl max-w-lg w-full p-6 sm:p-7 shadow-2xl z-10 flex flex-col gap-4">
    <div class="flex items-center justify-between pb-3 border-b border-[#ece7e0]">
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] flex items-center justify-center text-[#a54310]">
          <span class="material-symbols-outlined text-[20px]">monitoring</span>
        </div>
        <div>
          <h3 class="font-headline font-bold text-base text-[#12131b]">Métricas de Rendimiento Cognitivo</h3>
          <span class="font-label text-[11px] text-[#64667a]">Cómo calcula WORQUIZ tu progreso</span>
        </div>
      </div>
      <button class="p-1.5 rounded-lg hover:bg-[#f8f6f2] text-[#64667a]" onclick="closeFooterModal('modal-metricas-rendimiento')" type="button">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <div class="space-y-3 font-body text-sm text-[#57534e]">
      <div class="p-3 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc]">
        <span class="font-label text-xs font-bold text-[#a54310] uppercase">1. Tiempo de Enfoque Neto</span>
        <p class="text-xs mt-0.5">Suma los minutos de tus tareas completadas y bloques registrados en la Sala de Enfoque.</p>
      </div>
      <div class="p-3 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc]">
        <span class="font-label text-xs font-bold text-[#a54310] uppercase">2. Retención en Cuestionarios</span>
        <p class="text-xs mt-0.5">Calcula el promedio real de aciertos sobre tus evaluaciones guardadas en MySQL.</p>
      </div>
      <div class="p-3 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc]">
        <span class="font-label text-xs font-bold text-[#a54310] uppercase">3. Índice de Eficacia Anti-Abandono</span>
        <p class="text-xs mt-0.5">Evalúa la continuidad de tus sesiones frente a cambios de pestaña e interrupciones.</p>
      </div>
    </div>

    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-[#ece7e0]">
      <a class="px-4 py-2 rounded-xl bg-[#f8f6f2] border border-[#e8e3dc] text-[#12131b] font-label text-xs font-semibold hover:bg-[#f0ebe3]"
        href="historial_de_sesiones.php">Ver Historial</a>
      <a class="px-4 py-2 rounded-xl bg-[#a54310] text-white font-label text-xs font-semibold hover:bg-[#87340b]"
        href="dashboard_analitica.php">Ir al Dashboard</a>
    </div>
  </div>
</div>

<!-- Modal 3: Soporte Tutorial -->
<div class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 footer-info-modal" id="modal-soporte-tutorial">
  <div class="fixed inset-0 bg-[#12131b]/45 backdrop-blur-xs" onclick="closeFooterModal('modal-soporte-tutorial')"></div>
  <div class="relative bg-[#ffffff] border border-[#e8e3dc] rounded-2xl max-w-lg w-full p-6 sm:p-7 shadow-2xl z-10 flex flex-col gap-4">
    <div class="flex items-center justify-between pb-3 border-b border-[#ece7e0]">
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] flex items-center justify-center text-[#a54310]">
          <span class="material-symbols-outlined text-[20px]">school</span>
        </div>
        <div>
          <h3 class="font-headline font-bold text-base text-[#12131b]">Soporte Tutorial — Flujo WORQUIZ</h3>
          <span class="font-label text-[11px] text-[#64667a]">Guía rápida de estudio efectivo</span>
        </div>
      </div>
      <button class="p-1.5 rounded-lg hover:bg-[#f8f6f2] text-[#64667a]" onclick="closeFooterModal('modal-soporte-tutorial')" type="button">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <ol class="space-y-2.5 font-body text-xs sm:text-sm text-[#57534e] list-decimal pl-5">
      <li><strong class="text-[#12131b]">Configura tu ritmo:</strong> En <em>Ajustes</em> define tu tiempo Pomodoro y sensibilidad anti-abandono.</li>
      <li><strong class="text-[#12131b]">Sube tu material:</strong> En <em>Documentos</em> carga tus apuntes o PDFs y ábrelos en <em>Lectura IA</em> para generar resúmenes.</li>
      <li><strong class="text-[#12131b]">Estudia sin distracciones:</strong> Planifica bloques en <em>Tareas</em> o entra a la <em>Sala Enfoque</em> con alertas activas.</li>
      <li><strong class="text-[#12131b]">Refuerza y exporta:</strong> Responde <em>Cuestionarios</em> al terminar y descarga tus reportes en <em>Exportación</em>.</li>
    </ol>

    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-[#ece7e0]">
      <a class="px-4 py-2 rounded-xl bg-[#fdf3ee] border border-[#f5d5c6] text-[#a54310] font-label text-xs font-semibold hover:bg-[#ffdbcd]/50"
        href="configuracion_y_politicas_anti_distraccion.php">Configurar Ajustes</a>
      <button class="px-4 py-2 rounded-xl bg-[#a54310] text-white font-label text-xs font-semibold"
        onclick="closeFooterModal('modal-soporte-tutorial')" type="button">Cerrar Guía</button>
    </div>
  </div>
</div>

<script>
  function openFooterModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('hidden');
  }

  function closeFooterModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('hidden');
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.footer-info-modal').forEach(function (m) {
        m.classList.add('hidden');
      });
    }
  });
</script>
