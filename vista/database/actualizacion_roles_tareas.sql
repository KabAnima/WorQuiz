-- ============================================================================
-- Script SQL Seguro de Actualización por Roles y Tareas Asignadas
-- Base de datos: worquiz_db (MariaDB / MySQL)
-- ============================================================================

USE `worquiz_db`;

-- 1. Columnas para diferenciar tareas personales vs. asignadas por docente
ALTER TABLE `tareas_enfoque`
  ADD COLUMN IF NOT EXISTS `tipo_origen` ENUM('personal', 'docente') NOT NULL DEFAULT 'personal' AFTER `estado`,
  ADD COLUMN IF NOT EXISTS `asignado_por` VARCHAR(120) NULL DEFAULT NULL AFTER `tipo_origen`,
  ADD COLUMN IF NOT EXISTS `docente_id` INT UNSIGNED NULL DEFAULT NULL AFTER `asignado_por`,
  ADD COLUMN IF NOT EXISTS `fecha_limite` DATE NULL DEFAULT NULL AFTER `docente_id`;

-- 2. Columnas para material guía publicado por docentes en documentos_academicos
ALTER TABLE `documentos_academicos`
  ADD COLUMN IF NOT EXISTS `es_guia_docente` TINYINT(1) NOT NULL DEFAULT 0 AFTER `en_papelera`,
  ADD COLUMN IF NOT EXISTS `publicado_por` VARCHAR(120) NULL DEFAULT NULL AFTER `es_guia_docente`;

-- 3. Columnas de autoría docente en cuestionarios
ALTER TABLE `cuestionarios`
  ADD COLUMN IF NOT EXISTS `creado_por_id` INT UNSIGNED NULL DEFAULT NULL AFTER `destacado`,
  ADD COLUMN IF NOT EXISTS `creado_por_nombre` VARCHAR(120) NULL DEFAULT NULL AFTER `creado_por_id`;

-- 4. Semilla inicial idempotente de ejemplo: si un estudiante no tiene tareas de docente aún,
-- asignar una actividad académica de ejemplo vinculada al docente registrado (o 'Prof. Jessica García')
INSERT INTO `tareas_enfoque`
  (`usuario_id`, `titulo`, `asignatura`, `descripcion`, `demanda_cognitiva`, `duracion_minutos`, `bloques_pomodoro`, `cuestionario_codigo`, `estado`, `tipo_origen`, `asignado_por`, `docente_id`, `fecha_limite`)
SELECT
  u.id,
  'Taller Guiado: Análisis Sináptico y Redes Neuronales',
  'IA Teórica',
  'Actividad oficial asignada por cátedra. Completa el bloque de enfoque y valida tu comprensión en el cuestionario de refuerzo.',
  'Alta',
  45,
  2,
  'QUIZ-IA-02',
  'pendiente',
  'docente',
  COALESCE((SELECT d.nombre FROM usuarios d WHERE d.rol = 'docente' ORDER BY d.id ASC LIMIT 1), 'Jessica García'),
  (SELECT d.id FROM usuarios d WHERE d.rol = 'docente' ORDER BY d.id ASC LIMIT 1),
  DATE_ADD(CURDATE(), INTERVAL 4 DAY)
FROM `usuarios` u
WHERE u.rol = 'estudiante'
  AND NOT EXISTS (
    SELECT 1 FROM `tareas_enfoque` t
    WHERE t.usuario_id = u.id AND t.tipo_origen = 'docente'
  );
