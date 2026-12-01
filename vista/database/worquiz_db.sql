-- ============================================================================
-- Base de datos: worquiz_db
-- Proyecto: WORQUIZ - Plataforma de Enfoque y Refuerzo Académico
-- Motor: MySQL / MariaDB (XAMPP) | Charset: utf8mb4
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `worquiz_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `worquiz_db`;

-- ----------------------------------------------------------------------------
-- 1. Tabla: usuarios
-- Almacena las cuentas registradas con contraseña cifrada mediante password_hash()
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(120) NOT NULL,
  `correo` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `rol` ENUM('estudiante', 'investigador', 'docente') NOT NULL DEFAULT 'estudiante',
  `fecha_registro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_usuarios_correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabla: ajustes_estudio
-- Guarda las preferencias Pomodoro y políticas anti-distracción por usuario
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ajustes_estudio` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `tiempo_pomodoro` INT NOT NULL DEFAULT 25,
  `sensibilidad_anti_abandono` ENUM('baja', 'media', 'alta') NOT NULL DEFAULT 'media',
  `nivel_alerta` ENUM('suave', 'moderado', 'estricto') NOT NULL DEFAULT 'moderado',
  `nivel_detalle` TINYINT NOT NULL DEFAULT 3,
  `modulacion_dinamica` TINYINT(1) NOT NULL DEFAULT 1,
  `frecuencia_quiz` VARCHAR(30) NOT NULL DEFAULT 'return',
  `fecha_actualizacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ajustes_usuario` (`usuario_id`),
  CONSTRAINT `fk_ajustes_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabla: cuestionarios
-- Catálogo de cuestionarios de refuerzo disponibles en la plataforma
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cuestionarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(30) NOT NULL,
  `titulo` VARCHAR(200) NOT NULL,
  `asignatura` VARCHAR(100) NOT NULL,
  `descripcion` TEXT NOT NULL,
  `demanda` ENUM('Baja', 'Media', 'Alta') NOT NULL DEFAULT 'Media',
  `nivel_dificultad` VARCHAR(60) NOT NULL DEFAULT 'Nivel 3 (Intermedia)',
  `tiempo_estimado_min` INT NOT NULL DEFAULT 4,
  `xp_recompensa` INT NOT NULL DEFAULT 100,
  `segmento` ENUM('pending', 'spaced', 'done') NOT NULL DEFAULT 'pending',
  `destacado` TINYINT(1) NOT NULL DEFAULT 0,
  `creado_por_id` INT UNSIGNED NULL DEFAULT NULL,
  `creado_por_nombre` VARCHAR(120) NULL DEFAULT NULL,
  `fecha_creacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cuestionarios_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabla: preguntas
-- Preguntas de opción múltiple (A, B, C, D) asociadas a cada cuestionario
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `preguntas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cuestionario_id` INT UNSIGNED NOT NULL,
  `orden` INT NOT NULL DEFAULT 1,
  `modulo` VARCHAR(100) NOT NULL,
  `subtema` VARCHAR(150) NOT NULL,
  `enunciado` TEXT NOT NULL,
  `contexto` TEXT NULL,
  `opcion_a` TEXT NOT NULL,
  `opcion_b` TEXT NOT NULL,
  `opcion_c` TEXT NOT NULL,
  `opcion_d` TEXT NOT NULL,
  `respuesta_correcta` ENUM('A', 'B', 'C', 'D') NOT NULL,
  `pista` TEXT NULL,
  `explicacion` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_preguntas_cuestionario` (`cuestionario_id`),
  CONSTRAINT `fk_preguntas_cuestionario`
    FOREIGN KEY (`cuestionario_id`) REFERENCES `cuestionarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabla: tareas_enfoque
-- Tareas y bloques Pomodoro de cada usuario (CRUD completo)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tareas_enfoque` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `titulo` VARCHAR(200) NOT NULL,
  `asignatura` VARCHAR(100) NOT NULL DEFAULT 'General',
  `descripcion` TEXT NULL,
  `demanda_cognitiva` ENUM('Baja', 'Media', 'Alta') NOT NULL DEFAULT 'Media',
  `duracion_minutos` INT NOT NULL DEFAULT 25,
  `bloques_pomodoro` INT NOT NULL DEFAULT 1,
  `cuestionario_id` INT UNSIGNED NULL,
  `cuestionario_codigo` VARCHAR(50) NULL DEFAULT 'QUIZ-AUTO',
  `estado` ENUM('pendiente', 'en_progreso', 'completada') NOT NULL DEFAULT 'pendiente',
  `tipo_origen` ENUM('personal', 'docente') NOT NULL DEFAULT 'personal',
  `asignado_por` VARCHAR(120) NULL DEFAULT NULL,
  `docente_id` INT UNSIGNED NULL DEFAULT NULL,
  `fecha_limite` DATE NULL DEFAULT NULL,
  `fecha_creacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_completada` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tareas_usuario_estado` (`usuario_id`, `estado`),
  CONSTRAINT `fk_tareas_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tareas_cuestionario`
    FOREIGN KEY (`cuestionario_id`) REFERENCES `cuestionarios` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabla: resultados_cuestionarios
-- Registro histórico de calificaciones obtenidas por los usuarios
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `resultados_cuestionarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `cuestionario_id` INT UNSIGNED NOT NULL,
  `total_preguntas` INT NOT NULL,
  `respuestas_correctas` INT NOT NULL,
  `puntaje_porcentaje` DECIMAL(5,2) NOT NULL,
  `tiempo_segundos` INT NOT NULL DEFAULT 0,
  `fecha_realizacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_resultados_usuario` (`usuario_id`),
  KEY `idx_resultados_cuestionario` (`cuestionario_id`),
  CONSTRAINT `fk_resultados_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resultados_cuestionario`
    FOREIGN KEY (`cuestionario_id`) REFERENCES `cuestionarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATOS INICIALES (SEED) PARA CUESTIONARIOS Y PREGUNTAS DE REFUERZO
-- ============================================================================

INSERT INTO `cuestionarios` (`id`, `codigo`, `titulo`, `asignatura`, `descripcion`, `demanda`, `nivel_dificultad`, `tiempo_estimado_min`, `xp_recompensa`, `segmento`, `destacado`) VALUES
(1, 'QUIZ-GRAF-01', 'Teoría de Grafos, Árboles y Conectividad', 'Computación', 'Diseñado para interceptar la caída exponencial de la retención. Pone a prueba las propiedades de grafos conexos, acíclicos y árboles de expansión mínima.', 'Alta', 'Nivel 3 (Óptima)', 4, 150, 'pending', 1),
(2, 'QUIZ-CALC-04', 'Ecuaciones Diferenciales y Modelos de 2º Orden', 'Cálculo II', 'Consolidación de osciladores armónicos amortiguados, transformada de Laplace y resolución analítica de ecuaciones lineales.', 'Alta', 'Nivel 4 (Avanzada)', 5, 120, 'pending', 0),
(3, 'QUIZ-IA-02', 'Arquitectura de Redes Neuronales & Convolución', 'IA Teórica', 'Backpropagation tensorial, campos receptivos y regularización adaptativa contra el desvanecimiento de gradiente.', 'Alta', 'Nivel 4 (Avanzada)', 3, 95, 'pending', 0),
(4, 'QUIZ-FIL-03', 'Filosofía Analítica y Epistemología Crítica', 'Humanidades', 'Verificacionismo lingüístico, problemas de justificación epistémica y el trilema de Münchhausen.', 'Media', 'Nivel 2 (Media)', 4, 80, 'spaced', 0),
(5, 'QUIZ-SIS-05', 'Sistemas Distribuidos y Tolerancia a Fallos', 'Computación', 'Consenso Raft, ordenamiento parcial de Lamport y aislamiento de concurrencia en entornos distribuidos.', 'Alta', 'Nivel 4 (Avanzada)', 5, 130, 'done', 0)
ON DUPLICATE KEY UPDATE `titulo` = VALUES(`titulo`);

INSERT INTO `preguntas` (`cuestionario_id`, `orden`, `modulo`, `subtema`, `enunciado`, `contexto`, `opcion_a`, `opcion_b`, `opcion_c`, `opcion_d`, `respuesta_correcta`, `pista`, `explicacion`) VALUES
-- Cuestionario 1: Teoría de Grafos
(1, 1, 'Estructuras Discretas', 'Vértices aislados y bucles', 'En un grafo simple no dirigido sin bucles ni aristas paralelas, ¿cuál es el grado máximo que puede tener un vértice si el grafo tiene n nodos?', 'Fundamentos de representación matricial y grados de incidencia.', 'n + 1 aristas incidentes como máximo.', 'n - 1 aristas incidentes como máximo.', '2n aristas incidentes en cualquier caso.', 'Exactamente n / 2 aristas.', 'B', 'Un vértice en un grafo simple no puede conectarse consigo mismo ni repetir conexión con otro vértice.', 'Como no existen bucles ni aristas múltiples, un vértice puede conectarse a lo sumo con los otros n - 1 vértices del grafo.'),
(1, 2, 'Estructuras Discretas', 'Teorema de Euler para árboles', '¿Cuál es la propiedad fundamental que garantiza que un árbol con n vértices contenga exactamente n - 1 aristas sin generar ciclos cerrados?', 'Definición canónica de grafos conexos y acíclicos.', 'La existencia de al menos dos caminos simples alternativos conectando cualquier par de nodos.', 'La conectividad global del grafo acíclico donde existe un único camino simple entre cada par de vértices.', 'La condición obligatoria de que el grado de cada vértice intermedio sea proporcional a la raíz.', 'La presencia obligatoria de una matriz de adyacencia asimétrica con diagonal nula.', 'B', 'Añadir una arista a un árbol crea un ciclo único; retirar cualquier arista lo desconecta.', 'Al definir un árbol como un grafo conexo acíclico, la propiedad de camino simple único es equivalente y necesaria.'),
(1, 3, 'Estructuras Discretas', 'Árbol de expansión mínima', 'En un grafo ponderado conexo con pesos de arista todos distintos, ¿qué asegura el algoritmo de Kruskal al seleccionar aristas en orden creciente?', 'Aplicación de propiedades de corte y ciclo en optimización de redes.', 'La obtención de un único árbol de expansión mínima global sin ciclos y de coste total mínimo.', 'La exploración prioritaria en profundidad desde el vértice de mayor grado inicial.', 'La reducción automática de todos los caminos más cortos desde un único nodo origen.', 'La creación de un grafo bipartito completo balanceado en cada iteración.', 'A', 'La arista de menor peso que cruza cualquier partición pertenece al árbol generador mínimo.', 'Cuando todos los pesos son distintos, la propiedad del corte garantiza que Kruskal construye el único árbol de expansión mínima.'),
(1, 4, 'Estructuras Discretas', 'Altura y balanceo en árboles', '¿Cuál es el número máximo de nodos que puede alojar un árbol binario estricto de altura h (considerando la raíz en nivel 0)?', 'Cálculo de capacidad en estructuras jerárquicas binarias.', '2^h nodos en total distribuidos entre hojas y nodos internos.', 'h^2 + 1 nodos, creciendo de forma cuadrática respecto a la profundidad.', '2^(h+1) - 1 nodos, resultado de sumar todos los niveles completos desde 0 hasta h.', '2^h - 1 nodos cuando todos los subárboles izquierdos tienen grado par.', 'C', 'Suma la progresión geométrica de nodos por nivel: 2^0 + 2^1 + ... + 2^h.', 'Cada nivel k contiene hasta 2^k nodos; al sumar desde k = 0 hasta h se obtiene exactamente 2^(h+1) - 1 nodos.'),

-- Cuestionario 2: Cálculo II
(2, 1, 'Cálculo II', 'Ecuaciones características', 'En una ecuación diferencial lineal homogénea de segundo orden ay\'\' + by\' + cy = 0, ¿qué tipo de solución se obtiene cuando el discriminante b^2 - 4ac < 0?', 'Análisis de raíces complejas conjugadas en sistemas oscilatorios.', 'Dos exponenciales reales decrecientes independientes.', 'Una combinación de senos y cosenos multiplicada por un factor exponencial.', 'Un polinomio cuadrático sin término trigonométrico.', 'Una solución constante igual a cero únicamente.', 'B', 'Recuerda la fórmula de Euler: e^(α + iβ)x = e^(αx)(cos βx + i sen βx).', 'Las raíces complejas conjugadas producen soluciones oscilatorias amortiguadas o puras mediante funciones trigonométricas.'),
(2, 2, 'Cálculo II', 'Transformada de Laplace', '¿Cuál es la transformada de Laplace L{e^(at)} para s > a?', 'Operadores integrales para resolución de problemas con valores iniciales.', '1 / (s + a)', 'a / (s^2 + a^2)', '1 / (s - a)', 's / (s^2 - a^2)', 'C', 'Evalúa la integral impropia de 0 a infinito de e^(-(s-a)t) dt.', 'La integral converge para s > a y da como resultado exacto 1 / (s - a).'),
(2, 3, 'Cálculo II', 'Wronskiano e independencia lineal', 'Si dos soluciones y1, y2 de una EDO lineal homogénea de 2º orden tienen un Wronskiano W(y1, y2) distinto de cero en un intervalo, entonces:', 'Criterio fundamental de conjunto fundamental de soluciones.', 'Las funciones son linealmente dependientes en ese intervalo.', 'Las funciones forman un conjunto fundamental linealmente independiente.', 'Una solución es múltiplo constante de la otra.', 'La ecuación no admite condiciones iniciales.', 'B', 'El determinante Wronskiano mide si existen constantes no nulas cuya combinación lineal sea cero.', 'Un Wronskiano no nulo garantiza la independencia lineal de ambas soluciones en el intervalo.'),

-- Cuestionario 3: IA Teórica
(3, 1, 'IA Teórica', 'Desvanecimiento de gradiente', '¿Por qué la función de activación ReLU ayuda a mitigar el problema del desvanecimiento del gradiente frente a la función sigmoide?', 'Entrenamiento de redes neuronales profundas mediante backpropagation.', 'Porque su derivada es 1 para valores positivos, evitando multiplicaciones sucesivas menores a 0.25.', 'Porque acota todas las salidas estrictamente entre -1 y 1.', 'Porque elimina la necesidad de usar descenso de gradiente.', 'Porque convierte las capas ocultas en operaciones lineales puras sin pesos.', 'A', 'Compara el valor máximo de la derivada de sigmoide (0.25) con el de ReLU (x > 0).', 'En redes profundas, multiplicar derivadas pequeñas (< 0.25) hace colapsar el gradiente; ReLU mantiene derivada constante 1 en su zona activa.'),
(3, 2, 'IA Teórica', 'Capas convolucionales', '¿Qué ventaja principal aporta el uso de pesos compartidos en un kernel convolucional 2D?', 'Arquitecturas CNN para visión artificial.', 'Reduce drásticamente el número de parámetros y aporta invariancia parcial a la traslación.', 'Obliga a que todas las imágenes de entrada tengan tamaño 8x8 píxeles.', 'Sustituye completamente el algoritmo de retropropagación.', 'Aumenta exponencialmente el sobreajuste sobre datos de prueba.', 'A', 'Un mismo filtro se desliza sobre toda la matriz de entrada.', 'Compartir los mismos pesos del filtro en toda la imagen reduce parámetros y detecta patrones independientemente de su posición.'),
(3, 3, 'IA Teórica', 'Regularización L2 / Dropout', '¿Cuál es el propósito principal de aplicar Dropout durante el entrenamiento de una red neuronal?', 'Prevención de overfitting y co-adaptación de neuronas.', 'Acelerar la inferencia final duplicando la cantidad de capas.', 'Desactivar aleatoriamente neuronas en entrenamiento para evitar co-adaptación y reducir sobreajuste.', 'Eliminar la función de pérdida al calcular los pesos.', 'Convertir una red recurrente en un perceptrón simple.', 'C', 'Piensa en entrenar un ensamble implícito de sub-redes.', 'Al apagar neuronas de forma aleatoria en cada iteración, la red aprende representaciones más robustas y generalizables.'),

-- Cuestionario 4: Humanidades / Epistemología
(4, 1, 'Humanidades', 'Trilema de Münchhausen', 'Según Hans Albert, ¿cuáles son las tres salidas insatisfactorias que enfrenta todo intento de fundamentación última del conocimiento?', 'Teoría de la justificación epistémica en filosofía analítica.', 'Empirismo, racionalismo y pragmatismo.', 'Regresión al infinito, razonamiento circular (petición de principio) e interrupción dogmática.', 'Deducción, inducción y abducción.', 'Escepticismo, realismo y nominalismo.', 'B', 'Cada justificación exige una nueva justificación previa, salvo que se corte o vuelva sobre sí misma.', 'El trilema de Münchhausen muestra que toda cadena de justificación cae en regreso infinito, circularidad o dogma.'),
(4, 2, 'Humanidades', 'Criterio de falsabilidad', '¿Qué establece el criterio de demarcación propuesto por Karl Popper para distinguir una teoría científica de una pseudociencia?', 'Racionalismo crítico y método hipotético-deductivo.', 'Debe poder verificarse absolutamente mediante inducción infinita.', 'Debe ser susceptible de ser refutada mediante observaciones o experimentos posibles (falsabilidad).', 'Debe contar con aprobación unánime de consenso filosófico.', 'No debe contener términos matemáticos abstractos.', 'B', 'Popper criticó el verificacionismo lógico proponiendo la refutación potencial.', 'Para Popper, una hipótesis es científica solo si formula predicciones arriesgadas que puedan resultar falsas empíricamente.'),
(4, 3, 'Humanidades', 'Verificacionismo', 'En el positivismo lógico del Círculo de Viena, ¿cuándo se consideraba cognitivamente significativo un enunciado no analítico?', 'Filosofía del lenguaje y empirismo lógico.', 'Cuando poseía un método empírico posible para verificar su verdad o falsedad.', 'Cuando expresaba una emoción estética intensa.', 'Cuando pertenecía exclusivamente a la metafísica especulativa.', 'Cuando carecía de referencia observacional.', 'A', 'El significado de una proposición reside en su método de verificación.', 'El principio de verificación exigía contraste empírico (o carácter lógico-analítico) para dotar de sentido cognitivo a un enunciado.'),

-- Cuestionario 5: Sistemas Distribuidos
(5, 1, 'Computación', 'Algoritmo de consenso Raft', 'En el protocolo Raft, ¿qué rol coordina la replicación del log y recibe las peticiones de escritura de los clientes?', 'Tolerancia a fallos y replicación de máquinas de estado.', 'Seguidor (Follower) pasivo.', 'Candidato (Candidate) en elección.', 'Líder (Leader) único del término actual.', 'Observador sin voto.', 'C', 'Raft descompone el consenso en elección de líder y replicación de entradas.', 'Todas las escrituras pasan por el Líder elegido, quien las replica en la mayoría de seguidores antes de confirmarlas.'),
(5, 2, 'Computación', 'Relojes lógicos de Lamport', '¿Qué relación permiten capturar los relojes lógicos de Lamport en un sistema distribuido sin reloj físico global?', 'Ordenamiento causal de eventos concurrentes.', 'La fecha calendario exacta en milisegundos UTC.', 'La relación causal "ocurrió antes que" (happened-before) entre eventos.', 'El ancho de banda disponible entre dos nodos.', 'El consumo energético de la CPU.', 'B', 'Si a -> b, entonces el reloj lógico cumple C(a) < C(b).', 'Los relojes de Lamport garantizan un orden parcial consistente con la causalidad de los mensajes enviados y recibidos.'),
(5, 3, 'Computación', 'Teorema CAP', 'Según el Teorema CAP, ante una partición de red (P) inevitable en un sistema distribuido, ¿entre qué dos garantías debe priorizar el sistema?', 'Compromisos de consistencia y disponibilidad en bases distribuidas.', 'Seguridad y velocidad de disco.', 'Consistencia lineal (C) y Disponibilidad (A).', 'Compresión y cifrado.', 'Latencia cero y almacenamiento infinito.', 'B', 'Cuando ocurre una partición, los nodos aislados no pueden sincronizarse instantáneamente.', 'Ante una partición de red, un sistema debe elegir entre responder con datos potencialmente desactualizados (A) o rechazar peticiones para preservar consistencia (C).');


-- ============================================================================
-- TABLAS ADICIONALES PARA MÓDULOS DE DOCUMENTOS, LECTURA, SALA, HISTORIAL Y EXPORTACIÓN
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 7. Tabla: documentos_academicos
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
  `es_guia_docente` TINYINT(1) NOT NULL DEFAULT 0,
  `publicado_por` VARCHAR(120) NULL DEFAULT NULL,
  `fecha_subida` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_docs_usuario` (`usuario_id`, `en_papelera`),
  CONSTRAINT `fk_docs_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Tabla: resumenes_lectura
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
