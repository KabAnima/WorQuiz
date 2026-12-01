-- ============================================================================
-- Script independiente para phpMyAdmin: nuevas_tablas.sql
-- Agrega únicamente las 4 tablas nuevas necesarias para los 5 módulos adicionales
-- sin modificar las 6 tablas existentes de worquiz_db.
-- ============================================================================

USE `worquiz_db`;

-- ----------------------------------------------------------------------------
-- 7. Tabla: documentos_academicos
-- Almacena archivos y material académico subido o indexado por el usuario
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `documentos_academicos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `titulo` VARCHAR(220) NOT NULL,
  `nombre_archivo` VARCHAR(255) NOT NULL,
  `ruta_archivo` VARCHAR(500) NULL DEFAULT NULL,
  `carpeta` VARCHAR(80) NOT NULL DEFAULT 'General',
  `tamano_mb` DECIMAL(6,2) NOT NULL DEFAULT 1.00,
  `paginas_totales` INT NOT NULL DEFAULT 10,
  `pagina_actual` INT NOT NULL DEFAULT 1,
  `progreso_porcentaje` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `estado` ENUM('en_estudio', 'resumen_listo', 'cuestionario') NOT NULL DEFAULT 'en_estudio',
  `ocr_precision` DECIMAL(4,1) NOT NULL DEFAULT 99.0,
  `contenido_texto` MEDIUMTEXT NULL,
  `en_papelera` TINYINT(1) NOT NULL DEFAULT 0,
  `fecha_subida` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_docs_usuario` (`usuario_id`, `en_papelera`),
  CONSTRAINT `fk_docs_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Tabla: resumenes_lectura
-- Guarda lecturas, resúmenes adaptativos, cápsulas mnemotécnicas y notas
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `resumenes_lectura` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `documento_id` INT UNSIGNED NULL DEFAULT NULL,
  `titulo_lectura` VARCHAR(220) NOT NULL,
  `asignatura` VARCHAR(100) NOT NULL DEFAULT 'General',
  `profundidad` ENUM('concise', 'exam', 'deep') NOT NULL DEFAULT 'concise',
  `contenido_original` MEDIUMTEXT NULL,
  `resumen_generado` MEDIUMTEXT NOT NULL,
  `capsula_mnemotecnica` TEXT NULL,
  `notas_destacadas` TEXT NULL,
  `pagina_marcador` INT NOT NULL DEFAULT 1,
  `aciertos_quiz` INT NOT NULL DEFAULT 0,
  `total_quiz` INT NOT NULL DEFAULT 0,
  `fecha_actualizacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_resumenes_usuario` (`usuario_id`),
  KEY `idx_resumenes_documento` (`documento_id`),
  CONSTRAINT `fk_resumenes_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resumenes_documento`
    FOREIGN KEY (`documento_id`) REFERENCES `documentos_academicos` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Tabla: sesiones_enfoque
-- Registra sesiones de enfoque, modo operativo, alertas anti-abandono y retos
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sesiones_enfoque` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `codigo_sesion` VARCHAR(40) NOT NULL,
  `asignatura` VARCHAR(100) NOT NULL DEFAULT 'General',
  `documento_nombre` VARCHAR(220) NULL DEFAULT NULL,
  `duracion_minutos` INT NOT NULL DEFAULT 25,
  `modo_operativo` ENUM('Estricto', 'Flexible') NOT NULL DEFAULT 'Estricto',
  `sensibilidad` VARCHAR(30) NOT NULL DEFAULT 'Estricta',
  `alertas_disparadas` INT NOT NULL DEFAULT 0,
  `tiempo_fuga_segundos` INT NOT NULL DEFAULT 0,
  `reactivos_acertados` INT NOT NULL DEFAULT 0,
  `reactivos_fallidos` INT NOT NULL DEFAULT 0,
  `eficacia_porcentaje` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  `motivo_pausa` VARCHAR(180) NULL DEFAULT NULL,
  `estado` ENUM('activa', 'pausada', 'finalizada') NOT NULL DEFAULT 'finalizada',
  `fecha_inicio` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_fin` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sesiones_usuario_estado` (`usuario_id`, `estado`),
  CONSTRAINT `fk_sesiones_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Tabla: registros_exportacion
-- Auditoría de archivos exportados (CSV, JSON, PDF, APKG, TXT) con hash SHA-256
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `registros_exportacion` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `nombre_archivo` VARCHAR(255) NOT NULL,
  `formato` ENUM('CSV', 'JSON', 'PDF', 'APKG', 'TXT') NOT NULL DEFAULT 'CSV',
  `rango_temporal` VARCHAR(60) NOT NULL DEFAULT 'Todos los registros',
  `asignaturas` VARCHAR(255) NOT NULL DEFAULT 'Todas',
  `anonimizado` TINYINT(1) NOT NULL DEFAULT 1,
  `tamano_texto` VARCHAR(40) NOT NULL DEFAULT '1 KB',
  `hash_sha256` CHAR(64) NOT NULL,
  `fecha_exportacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exportaciones_usuario` (`usuario_id`),
  CONSTRAINT `fk_exportaciones_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
