-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-12-2026 a las 18:53:04
-- Versión del servidor: 10.11.19-MariaDB
-- Versión de PHP: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `worquiz_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ajustes_estudio`
--

CREATE TABLE `ajustes_estudio` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `tiempo_pomodoro` int(11) NOT NULL DEFAULT 25,
  `sensibilidad_anti_abandono` enum('baja','media','alta') NOT NULL DEFAULT 'media',
  `nivel_alerta` enum('suave','moderado','estricto') NOT NULL DEFAULT 'moderado',
  `nivel_detalle` tinyint(4) NOT NULL DEFAULT 3,
  `modulacion_dinamica` tinyint(1) NOT NULL DEFAULT 1,
  `frecuencia_quiz` varchar(30) NOT NULL DEFAULT 'return',
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ajustes_estudio`
--

INSERT INTO `ajustes_estudio` (`id`, `usuario_id`, `tiempo_pomodoro`, `sensibilidad_anti_abandono`, `nivel_alerta`, `nivel_detalle`, `modulacion_dinamica`, `frecuencia_quiz`, `fecha_actualizacion`) VALUES
(1, 2, 25, 'media', 'moderado', 3, 1, 'return', '2026-11-30 03:25:16'),
(3, 3, 25, 'media', 'moderado', 3, 1, 'return', '2026-11-30 17:52:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuestionarios`
--

CREATE TABLE `cuestionarios` (
  `id` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(30) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `asignatura` varchar(100) NOT NULL,
  `descripcion` text NOT NULL,
  `demanda` enum('Baja','Media','Alta') NOT NULL DEFAULT 'Media',
  `nivel_dificultad` varchar(60) NOT NULL DEFAULT 'Nivel 3 (Intermedia)',
  `tiempo_estimado_min` int(11) NOT NULL DEFAULT 4,
  `xp_recompensa` int(11) NOT NULL DEFAULT 100,
  `segmento` enum('pending','spaced','done') NOT NULL DEFAULT 'pending',
  `destacado` tinyint(1) NOT NULL DEFAULT 0,
  `creado_por_id` int(10) UNSIGNED DEFAULT NULL,
  `creado_por_nombre` varchar(120) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cuestionarios`
--

INSERT INTO `cuestionarios` (`id`, `codigo`, `titulo`, `asignatura`, `descripcion`, `demanda`, `nivel_dificultad`, `tiempo_estimado_min`, `xp_recompensa`, `segmento`, `destacado`, `creado_por_id`, `creado_por_nombre`, `fecha_creacion`) VALUES
(1, 'QUIZ-GRAF-01', 'Teoría de Grafos, Árboles y Conectividad', 'Computación', 'Diseñado para interceptar la caída exponencial de la retención. Pone a prueba las propiedades de grafos conexos, acíclicos y árboles de expansión mínima.', 'Alta', 'Nivel 3 (Óptima)', 4, 150, 'pending', 1, NULL, NULL, '2026-11-30 03:17:12'),
(2, 'QUIZ-CALC-04', 'Ecuaciones Diferenciales y Modelos de 2º Orden', 'Cálculo II', 'Consolidación de osciladores armónicos amortiguados, transformada de Laplace y resolución analítica de ecuaciones lineales.', 'Alta', 'Nivel 4 (Avanzada)', 5, 120, 'pending', 0, NULL, NULL, '2026-11-30 03:17:12'),
(3, 'QUIZ-IA-02', 'Arquitectura de Redes Neuronales & Convolución', 'IA Teórica', 'Backpropagation tensorial, campos receptivos y regularización adaptativa contra el desvanecimiento de gradiente.', 'Alta', 'Nivel 4 (Avanzada)', 3, 95, 'pending', 0, NULL, NULL, '2026-11-30 03:17:12'),
(4, 'QUIZ-FIL-03', 'Filosofía Analítica y Epistemología Crítica', 'Humanidades', 'Verificacionismo lingüístico, problemas de justificación epistémica y el trilema de Münchhausen.', 'Media', 'Nivel 2 (Media)', 4, 80, 'spaced', 0, NULL, NULL, '2026-11-30 03:17:12'),
(5, 'QUIZ-SIS-05', 'Sistemas Distribuidos y Tolerancia a Fallos', 'Computación', 'Consenso Raft, ordenamiento parcial de Lamport y aislamiento de concurrencia en entornos distribuidos.', 'Alta', 'Nivel 4 (Avanzada)', 5, 130, 'done', 0, NULL, NULL, '2026-11-30 03:17:12');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `documentos_academicos`
--

CREATE TABLE `documentos_academicos` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(220) NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `ruta_archivo` varchar(500) DEFAULT NULL,
  `carpeta` varchar(80) NOT NULL DEFAULT 'General',
  `tamano_mb` decimal(6,2) NOT NULL DEFAULT 1.00,
  `paginas_totales` int(11) NOT NULL DEFAULT 10,
  `pagina_actual` int(11) NOT NULL DEFAULT 1,
  `progreso_porcentaje` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `estado` enum('en_estudio','resumen_listo','cuestionario') NOT NULL DEFAULT 'en_estudio',
  `ocr_precision` decimal(4,1) NOT NULL DEFAULT 99.0,
  `contenido_texto` mediumtext DEFAULT NULL,
  `en_papelera` tinyint(1) NOT NULL DEFAULT 0,
  `es_guia_docente` tinyint(1) NOT NULL DEFAULT 0,
  `publicado_por` varchar(120) DEFAULT NULL,
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `preguntas`
--

CREATE TABLE `preguntas` (
  `id` int(10) UNSIGNED NOT NULL,
  `cuestionario_id` int(10) UNSIGNED NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 1,
  `modulo` varchar(100) NOT NULL,
  `subtema` varchar(150) NOT NULL,
  `enunciado` text NOT NULL,
  `contexto` text DEFAULT NULL,
  `opcion_a` text NOT NULL,
  `opcion_b` text NOT NULL,
  `opcion_c` text NOT NULL,
  `opcion_d` text NOT NULL,
  `respuesta_correcta` enum('A','B','C','D') NOT NULL,
  `pista` text DEFAULT NULL,
  `explicacion` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `preguntas`
--

INSERT INTO `preguntas` (`id`, `cuestionario_id`, `orden`, `modulo`, `subtema`, `enunciado`, `contexto`, `opcion_a`, `opcion_b`, `opcion_c`, `opcion_d`, `respuesta_correcta`, `pista`, `explicacion`) VALUES
(1, 1, 1, 'Estructuras Discretas', 'Vértices aislados y bucles', 'En un grafo simple no dirigido sin bucles ni aristas paralelas, ¿cuál es el grado máximo que puede tener un vértice si el grafo tiene n nodos?', 'Fundamentos de representación matricial y grados de incidencia.', 'n + 1 aristas incidentes como máximo.', 'n - 1 aristas incidentes como máximo.', '2n aristas incidentes en cualquier caso.', 'Exactamente n / 2 aristas.', 'B', 'Un vértice en un grafo simple no puede conectarse consigo mismo ni repetir conexión con otro vértice.', 'Como no existen bucles ni aristas múltiples, un vértice puede conectarse a lo sumo con los otros n - 1 vértices del grafo.'),
(2, 1, 2, 'Estructuras Discretas', 'Teorema de Euler para árboles', '¿Cuál es la propiedad fundamental que garantiza que un árbol con n vértices contenga exactamente n - 1 aristas sin generar ciclos cerrados?', 'Definición canónica de grafos conexos y acíclicos.', 'La existencia de al menos dos caminos simples alternativos conectando cualquier par de nodos.', 'La conectividad global del grafo acíclico donde existe un único camino simple entre cada par de vértices.', 'La condición obligatoria de que el grado de cada vértice intermedio sea proporcional a la raíz.', 'La presencia obligatoria de una matriz de adyacencia asimétrica con diagonal nula.', 'B', 'Añadir una arista a un árbol crea un ciclo único; retirar cualquier arista lo desconecta.', 'Al definir un árbol como un grafo conexo acíclico, la propiedad de camino simple único es equivalente y necesaria.'),
(3, 1, 3, 'Estructuras Discretas', 'Árbol de expansión mínima', 'En un grafo ponderado conexo con pesos de arista todos distintos, ¿qué asegura el algoritmo de Kruskal al seleccionar aristas en orden creciente?', 'Aplicación de propiedades de corte y ciclo en optimización de redes.', 'La obtención de un único árbol de expansión mínima global sin ciclos y de coste total mínimo.', 'La exploración prioritaria en profundidad desde el vértice de mayor grado inicial.', 'La reducción automática de todos los caminos más cortos desde un único nodo origen.', 'La creación de un grafo bipartito completo balanceado en cada iteración.', 'A', 'La arista de menor peso que cruza cualquier partición pertenece al árbol generador mínimo.', 'Cuando todos los pesos son distintos, la propiedad del corte garantiza que Kruskal construye el único árbol de expansión mínima.'),
(4, 1, 4, 'Estructuras Discretas', 'Altura y balanceo en árboles', '¿Cuál es el número máximo de nodos que puede alojar un árbol binario estricto de altura h (considerando la raíz en nivel 0)?', 'Cálculo de capacidad en estructuras jerárquicas binarias.', '2^h nodos en total distribuidos entre hojas y nodos internos.', 'h^2 + 1 nodos, creciendo de forma cuadrática respecto a la profundidad.', '2^(h+1) - 1 nodos, resultado de sumar todos los niveles completos desde 0 hasta h.', '2^h - 1 nodos cuando todos los subárboles izquierdos tienen grado par.', 'C', 'Suma la progresión geométrica de nodos por nivel: 2^0 + 2^1 + ... + 2^h.', 'Cada nivel k contiene hasta 2^k nodos; al sumar desde k = 0 hasta h se obtiene exactamente 2^(h+1) - 1 nodos.'),
(5, 2, 1, 'Cálculo II', 'Ecuaciones características', 'En una ecuación diferencial lineal homogénea de segundo orden ay\'\' + by\' + cy = 0, ¿qué tipo de solución se obtiene cuando el discriminante b^2 - 4ac < 0?', 'Análisis de raíces complejas conjugadas en sistemas oscilatorios.', 'Dos exponenciales reales decrecientes independientes.', 'Una combinación de senos y cosenos multiplicada por un factor exponencial.', 'Un polinomio cuadrático sin término trigonométrico.', 'Una solución constante igual a cero únicamente.', 'B', 'Recuerda la fórmula de Euler: e^(α + iβ)x = e^(αx)(cos βx + i sen βx).', 'Las raíces complejas conjugadas producen soluciones oscilatorias amortiguadas o puras mediante funciones trigonométricas.'),
(6, 2, 2, 'Cálculo II', 'Transformada de Laplace', '¿Cuál es la transformada de Laplace L{e^(at)} para s > a?', 'Operadores integrales para resolución de problemas con valores iniciales.', '1 / (s + a)', 'a / (s^2 + a^2)', '1 / (s - a)', 's / (s^2 - a^2)', 'C', 'Evalúa la integral impropia de 0 a infinito de e^(-(s-a)t) dt.', 'La integral converge para s > a y da como resultado exacto 1 / (s - a).'),
(7, 2, 3, 'Cálculo II', 'Wronskiano e independencia lineal', 'Si dos soluciones y1, y2 de una EDO lineal homogénea de 2º orden tienen un Wronskiano W(y1, y2) distinto de cero en un intervalo, entonces:', 'Criterio fundamental de conjunto fundamental de soluciones.', 'Las funciones son linealmente dependientes en ese intervalo.', 'Las funciones forman un conjunto fundamental linealmente independiente.', 'Una solución es múltiplo constante de la otra.', 'La ecuación no admite condiciones iniciales.', 'B', 'El determinante Wronskiano mide si existen constantes no nulas cuya combinación lineal sea cero.', 'Un Wronskiano no nulo garantiza la independencia lineal de ambas soluciones en el intervalo.'),
(8, 3, 1, 'IA Teórica', 'Desvanecimiento de gradiente', '¿Por qué la función de activación ReLU ayuda a mitigar el problema del desvanecimiento del gradiente frente a la función sigmoide?', 'Entrenamiento de redes neuronales profundas mediante backpropagation.', 'Porque su derivada es 1 para valores positivos, evitando multiplicaciones sucesivas menores a 0.25.', 'Porque acota todas las salidas estrictamente entre -1 y 1.', 'Porque elimina la necesidad de usar descenso de gradiente.', 'Porque convierte las capas ocultas en operaciones lineales puras sin pesos.', 'A', 'Compara el valor máximo de la derivada de sigmoide (0.25) con el de ReLU (x > 0).', 'En redes profundas, multiplicar derivadas pequeñas (< 0.25) hace colapsar el gradiente; ReLU mantiene derivada constante 1 en su zona activa.'),
(9, 3, 2, 'IA Teórica', 'Capas convolucionales', '¿Qué ventaja principal aporta el uso de pesos compartidos en un kernel convolucional 2D?', 'Arquitecturas CNN para visión artificial.', 'Reduce drásticamente el número de parámetros y aporta invariancia parcial a la traslación.', 'Obliga a que todas las imágenes de entrada tengan tamaño 8x8 píxeles.', 'Sustituye completamente el algoritmo de retropropagación.', 'Aumenta exponencialmente el sobreajuste sobre datos de prueba.', 'A', 'Un mismo filtro se desliza sobre toda la matriz de entrada.', 'Compartir los mismos pesos del filtro en toda la imagen reduce parámetros y detecta patrones independientemente de su posición.'),
(10, 3, 3, 'IA Teórica', 'Regularización L2 / Dropout', '¿Cuál es el propósito principal de aplicar Dropout durante el entrenamiento de una red neuronal?', 'Prevención de overfitting y co-adaptación de neuronas.', 'Acelerar la inferencia final duplicando la cantidad de capas.', 'Desactivar aleatoriamente neuronas en entrenamiento para evitar co-adaptación y reducir sobreajuste.', 'Eliminar la función de pérdida al calcular los pesos.', 'Convertir una red recurrente en un perceptrón simple.', 'C', 'Piensa en entrenar un ensamble implícito de sub-redes.', 'Al apagar neuronas de forma aleatoria en cada iteración, la red aprende representaciones más robustas y generalizables.'),
(11, 4, 1, 'Humanidades', 'Trilema de Münchhausen', 'Según Hans Albert, ¿cuáles son las tres salidas insatisfactorias que enfrenta todo intento de fundamentación última del conocimiento?', 'Teoría de la justificación epistémica en filosofía analítica.', 'Empirismo, racionalismo y pragmatismo.', 'Regresión al infinito, razonamiento circular (petición de principio) e interrupción dogmática.', 'Deducción, inducción y abducción.', 'Escepticismo, realismo y nominalismo.', 'B', 'Cada justificación exige una nueva justificación previa, salvo que se corte o vuelva sobre sí misma.', 'El trilema de Münchhausen muestra que toda cadena de justificación cae en regreso infinito, circularidad o dogma.'),
(12, 4, 2, 'Humanidades', 'Criterio de falsabilidad', '¿Qué establece el criterio de demarcación propuesto por Karl Popper para distinguir una teoría científica de una pseudociencia?', 'Racionalismo crítico y método hipotético-deductivo.', 'Debe poder verificarse absolutamente mediante inducción infinita.', 'Debe ser susceptible de ser refutada mediante observaciones o experimentos posibles (falsabilidad).', 'Debe contar con aprobación unánime de consenso filosófico.', 'No debe contener términos matemáticos abstractos.', 'B', 'Popper criticó el verificacionismo lógico proponiendo la refutación potencial.', 'Para Popper, una hipótesis es científica solo si formula predicciones arriesgadas que puedan resultar falsas empíricamente.'),
(13, 4, 3, 'Humanidades', 'Verificacionismo', 'En el positivismo lógico del Círculo de Viena, ¿cuándo se consideraba cognitivamente significativo un enunciado no analítico?', 'Filosofía del lenguaje y empirismo lógico.', 'Cuando poseía un método empírico posible para verificar su verdad o falsedad.', 'Cuando expresaba una emoción estética intensa.', 'Cuando pertenecía exclusivamente a la metafísica especulativa.', 'Cuando carecía de referencia observacional.', 'A', 'El significado de una proposición reside en su método de verificación.', 'El principio de verificación exigía contraste empírico (o carácter lógico-analítico) para dotar de sentido cognitivo a un enunciado.'),
(14, 5, 1, 'Computación', 'Algoritmo de consenso Raft', 'En el protocolo Raft, ¿qué rol coordina la replicación del log y recibe las peticiones de escritura de los clientes?', 'Tolerancia a fallos y replicación de máquinas de estado.', 'Seguidor (Follower) pasivo.', 'Candidato (Candidate) en elección.', 'Líder (Leader) único del término actual.', 'Observador sin voto.', 'C', 'Raft descompone el consenso en elección de líder y replicación de entradas.', 'Todas las escrituras pasan por el Líder elegido, quien las replica en la mayoría de seguidores antes de confirmarlas.'),
(15, 5, 2, 'Computación', 'Relojes lógicos de Lamport', '¿Qué relación permiten capturar los relojes lógicos de Lamport en un sistema distribuido sin reloj físico global?', 'Ordenamiento causal de eventos concurrentes.', 'La fecha calendario exacta en milisegundos UTC.', 'La relación causal \"ocurrió antes que\" (happened-before) entre eventos.', 'El ancho de banda disponible entre dos nodos.', 'El consumo energético de la CPU.', 'B', 'Si a -> b, entonces el reloj lógico cumple C(a) < C(b).', 'Los relojes de Lamport garantizan un orden parcial consistente con la causalidad de los mensajes enviados y recibidos.'),
(16, 5, 3, 'Computación', 'Teorema CAP', 'Según el Teorema CAP, ante una partición de red (P) inevitable en un sistema distribuido, ¿entre qué dos garantías debe priorizar el sistema?', 'Compromisos de consistencia y disponibilidad en bases distribuidas.', 'Seguridad y velocidad de disco.', 'Consistencia lineal (C) y Disponibilidad (A).', 'Compresión y cifrado.', 'Latencia cero y almacenamiento infinito.', 'B', 'Cuando ocurre una partición, los nodos aislados no pueden sincronizarse instantáneamente.', 'Ante una partición de red, un sistema debe elegir entre responder con datos potencialmente desactualizados (A) o rechazar peticiones para preservar consistencia (C).');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `registros_exportacion`
--

CREATE TABLE `registros_exportacion` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `formato` enum('CSV','JSON','PDF','APKG','TXT') NOT NULL DEFAULT 'CSV',
  `rango_temporal` varchar(60) NOT NULL DEFAULT 'Todos los registros',
  `asignaturas` varchar(255) NOT NULL DEFAULT 'Todas',
  `anonimizado` tinyint(1) NOT NULL DEFAULT 1,
  `tamano_texto` varchar(40) NOT NULL DEFAULT '1 KB',
  `hash_sha256` char(64) NOT NULL,
  `fecha_exportacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resultados_cuestionarios`
--

CREATE TABLE `resultados_cuestionarios` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `cuestionario_id` int(10) UNSIGNED NOT NULL,
  `total_preguntas` int(11) NOT NULL,
  `respuestas_correctas` int(11) NOT NULL,
  `puntaje_porcentaje` decimal(5,2) NOT NULL,
  `tiempo_segundos` int(11) NOT NULL DEFAULT 0,
  `fecha_realizacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resumenes_lectura`
--

CREATE TABLE `resumenes_lectura` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `documento_id` int(10) UNSIGNED DEFAULT NULL,
  `titulo_lectura` varchar(220) NOT NULL,
  `asignatura` varchar(100) NOT NULL DEFAULT 'General',
  `profundidad` enum('concise','exam','deep') NOT NULL DEFAULT 'concise',
  `contenido_original` mediumtext DEFAULT NULL,
  `resumen_generado` mediumtext NOT NULL,
  `capsula_mnemotecnica` text DEFAULT NULL,
  `notas_destacadas` text DEFAULT NULL,
  `pagina_marcador` int(11) NOT NULL DEFAULT 1,
  `aciertos_quiz` int(11) NOT NULL DEFAULT 0,
  `total_quiz` int(11) NOT NULL DEFAULT 0,
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones_enfoque`
--

CREATE TABLE `sesiones_enfoque` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `codigo_sesion` varchar(40) NOT NULL,
  `asignatura` varchar(100) NOT NULL DEFAULT 'General',
  `documento_nombre` varchar(220) DEFAULT NULL,
  `duracion_minutos` int(11) NOT NULL DEFAULT 25,
  `modo_operativo` enum('Estricto','Flexible') NOT NULL DEFAULT 'Estricto',
  `sensibilidad` varchar(30) NOT NULL DEFAULT 'Estricta',
  `alertas_disparadas` int(11) NOT NULL DEFAULT 0,
  `tiempo_fuga_segundos` int(11) NOT NULL DEFAULT 0,
  `reactivos_acertados` int(11) NOT NULL DEFAULT 0,
  `reactivos_fallidos` int(11) NOT NULL DEFAULT 0,
  `eficacia_porcentaje` decimal(5,2) NOT NULL DEFAULT 100.00,
  `motivo_pausa` varchar(180) DEFAULT NULL,
  `estado` enum('activa','pausada','finalizada') NOT NULL DEFAULT 'finalizada',
  `fecha_inicio` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_fin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tareas_enfoque`
--

CREATE TABLE `tareas_enfoque` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `asignatura` varchar(100) NOT NULL DEFAULT 'General',
  `descripcion` text DEFAULT NULL,
  `demanda_cognitiva` enum('Baja','Media','Alta') NOT NULL DEFAULT 'Media',
  `duracion_minutos` int(11) NOT NULL DEFAULT 25,
  `bloques_pomodoro` int(11) NOT NULL DEFAULT 1,
  `cuestionario_id` int(10) UNSIGNED DEFAULT NULL,
  `cuestionario_codigo` varchar(50) DEFAULT 'QUIZ-AUTO',
  `estado` enum('pendiente','en_progreso','completada') NOT NULL DEFAULT 'pendiente',
  `tipo_origen` enum('personal','docente') NOT NULL DEFAULT 'personal',
  `asignado_por` varchar(120) DEFAULT NULL,
  `docente_id` int(10) UNSIGNED DEFAULT NULL,
  `fecha_limite` date DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_completada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tareas_enfoque`
--

INSERT INTO `tareas_enfoque` (`id`, `usuario_id`, `titulo`, `asignatura`, `descripcion`, `demanda_cognitiva`, `duracion_minutos`, `bloques_pomodoro`, `cuestionario_id`, `cuestionario_codigo`, `estado`, `tipo_origen`, `asignado_por`, `docente_id`, `fecha_limite`, `fecha_creacion`, `fecha_completada`) VALUES
(1, 1, 'Taller Guiado: AnÃ¡lisis SinÃ¡ptico y Redes Neuronales', 'IA TeÃ³rica', 'Actividad oficial asignada por cÃ¡tedra. Completa el bloque de enfoque y valida tu comprensiÃ³n en el cuestionario de refuerzo.', 'Alta', 45, 2, NULL, 'QUIZ-IA-02', 'pendiente', 'docente', 'Jessica García', 3, '2026-12-04', '2026-11-30 18:01:08', NULL),
(2, 2, 'Taller Guiado: AnÃ¡lisis SinÃ¡ptico y Redes Neuronales', 'IA TeÃ³rica', 'Actividad oficial asignada por cÃ¡tedra. Completa el bloque de enfoque y valida tu comprensiÃ³n en el cuestionario de refuerzo.', 'Alta', 45, 2, NULL, 'QUIZ-IA-02', 'pendiente', 'docente', 'Jessica García', 3, '2026-12-04', '2026-11-30 18:01:08', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('estudiante','investigador','docente') NOT NULL DEFAULT 'estudiante',
  `fecha_registro` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `password_hash`, `rol`, `fecha_registro`) VALUES
(1, 'Francisco Nieto', 'francisco.nieto@edu.co', '$2y$12$HQ4vG6IHdyKuD1Eo/259k./5UadXmuG6T7w0W6KfaMCKQ4u9h9uza', 'estudiante', '2026-11-28 01:15:41'),
(2, 'Francisco Nieto', 'francisco@gmail.com', '$2y$12$HSjFrIBtLZ.DmD7nTmCIAeO3mPK0C5rlvnlLTlgZCsKsQz/i5kvt.', 'estudiante', '2026-11-30 03:25:16'),
(3, 'Jessica García', 'jessi26@gmail.com', '$2y$12$pjBEMaZrXy751X2ZRGY9fuYLWW7.suH0rHiPMihWugWprxZW/6QAO', 'docente', '2026-11-30 17:52:44');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `ajustes_estudio`
--
ALTER TABLE `ajustes_estudio`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_ajustes_usuario` (`usuario_id`);

--
-- Indices de la tabla `cuestionarios`
--
ALTER TABLE `cuestionarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_cuestionarios_codigo` (`codigo`);

--
-- Indices de la tabla `documentos_academicos`
--
ALTER TABLE `documentos_academicos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_docs_usuario` (`usuario_id`,`en_papelera`);

--
-- Indices de la tabla `preguntas`
--
ALTER TABLE `preguntas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_preguntas_cuestionario` (`cuestionario_id`);

--
-- Indices de la tabla `registros_exportacion`
--
ALTER TABLE `registros_exportacion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exportaciones_usuario` (`usuario_id`);

--
-- Indices de la tabla `resultados_cuestionarios`
--
ALTER TABLE `resultados_cuestionarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resultados_usuario` (`usuario_id`),
  ADD KEY `idx_resultados_cuestionario` (`cuestionario_id`);

--
-- Indices de la tabla `resumenes_lectura`
--
ALTER TABLE `resumenes_lectura`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resumenes_usuario` (`usuario_id`),
  ADD KEY `idx_resumenes_documento` (`documento_id`);

--
-- Indices de la tabla `sesiones_enfoque`
--
ALTER TABLE `sesiones_enfoque`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sesiones_usuario_estado` (`usuario_id`,`estado`);

--
-- Indices de la tabla `tareas_enfoque`
--
ALTER TABLE `tareas_enfoque`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tareas_usuario_estado` (`usuario_id`,`estado`),
  ADD KEY `fk_tareas_cuestionario` (`cuestionario_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `ajustes_estudio`
--
ALTER TABLE `ajustes_estudio`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `cuestionarios`
--
ALTER TABLE `cuestionarios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `documentos_academicos`
--
ALTER TABLE `documentos_academicos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `preguntas`
--
ALTER TABLE `preguntas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `registros_exportacion`
--
ALTER TABLE `registros_exportacion`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `resultados_cuestionarios`
--
ALTER TABLE `resultados_cuestionarios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `resumenes_lectura`
--
ALTER TABLE `resumenes_lectura`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sesiones_enfoque`
--
ALTER TABLE `sesiones_enfoque`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tareas_enfoque`
--
ALTER TABLE `tareas_enfoque`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `ajustes_estudio`
--
ALTER TABLE `ajustes_estudio`
  ADD CONSTRAINT `fk_ajustes_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `documentos_academicos`
--
ALTER TABLE `documentos_academicos`
  ADD CONSTRAINT `fk_docs_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `preguntas`
--
ALTER TABLE `preguntas`
  ADD CONSTRAINT `fk_preguntas_cuestionario` FOREIGN KEY (`cuestionario_id`) REFERENCES `cuestionarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `registros_exportacion`
--
ALTER TABLE `registros_exportacion`
  ADD CONSTRAINT `fk_exportaciones_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `resultados_cuestionarios`
--
ALTER TABLE `resultados_cuestionarios`
  ADD CONSTRAINT `fk_resultados_cuestionario` FOREIGN KEY (`cuestionario_id`) REFERENCES `cuestionarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resultados_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `resumenes_lectura`
--
ALTER TABLE `resumenes_lectura`
  ADD CONSTRAINT `fk_resumenes_documento` FOREIGN KEY (`documento_id`) REFERENCES `documentos_academicos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resumenes_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `sesiones_enfoque`
--
ALTER TABLE `sesiones_enfoque`
  ADD CONSTRAINT `fk_sesiones_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `tareas_enfoque`
--
ALTER TABLE `tareas_enfoque`
  ADD CONSTRAINT `fk_tareas_cuestionario` FOREIGN KEY (`cuestionario_id`) REFERENCES `cuestionarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tareas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
