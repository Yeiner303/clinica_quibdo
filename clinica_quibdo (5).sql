-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 30-09-2025 a las 17:01:26
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `clinica_quibdo`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas`
--

CREATE TABLE `citas` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `medico_id` int(11) NOT NULL,
  `especialidad_id` int(11) NOT NULL,
  `fecha_hora` datetime NOT NULL,
  `estado` enum('pendiente','confirmada','completada','cancelada','no_asistio') DEFAULT 'pendiente',
  `motivo_consulta` text DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `citas`
--

INSERT INTO `citas` (`id`, `paciente_id`, `medico_id`, `especialidad_id`, `fecha_hora`, `estado`, `motivo_consulta`, `fecha_creacion`) VALUES
(1, 5, 1, 1, '2025-10-02 00:03:12', 'confirmada', 'Control rutinario', '2025-09-30 00:03:12'),
(2, 6, 2, 2, '2025-10-03 00:03:12', 'completada', 'Fiebre persistente', '2025-09-30 00:03:12'),
(3, 7, 3, 3, '2025-10-05 00:03:12', 'completada', 'Consulta ginecológica', '2025-09-30 00:03:12'),
(4, 5, 1, 1, '2025-09-25 00:03:12', 'completada', 'Dolor de cabeza', '2025-09-30 00:03:12'),
(5, 11, 7, 3, '2025-10-06 10:44:00', 'cancelada', 'Dolor', '2025-09-30 09:43:51'),
(6, 11, 7, 3, '2025-10-06 09:00:00', 'pendiente', 'Dolor', '2025-09-30 09:53:39'),
(7, 11, 7, 3, '2025-10-06 11:00:00', 'completada', 'Dolor dd', '2025-09-30 09:54:51');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `especialidades`
--

CREATE TABLE `especialidades` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `especialidades`
--

INSERT INTO `especialidades` (`id`, `nombre`, `descripcion`) VALUES
(1, 'Medicina General', 'Atención primaria y diagnóstico general'),
(2, 'Pediatría', 'Atención médica para niños y adolescentes'),
(3, 'Ginecología', 'Salud femenina y sistema reproductivo'),
(4, 'Cardiología', 'Enfermedades del corazón y sistema circulatorio'),
(5, 'Dermatología', 'Enfermedades de la piel'),
(6, 'Ortopedia', 'Problemas musculoesqueléticos');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_citas`
--

CREATE TABLE `historial_citas` (
  `id` int(11) NOT NULL,
  `cita_id` int(11) NOT NULL,
  `accion` enum('creacion','confirmacion','cancelacion','modificacion','completada') NOT NULL,
  `fecha_accion` datetime DEFAULT current_timestamp(),
  `usuario_id` int(11) NOT NULL,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `historial_citas`
--

INSERT INTO `historial_citas` (`id`, `cita_id`, `accion`, `fecha_accion`, `usuario_id`, `observaciones`) VALUES
(1, 1, 'creacion', '2025-09-30 00:03:12', 5, 'Cita creada por el paciente'),
(2, 1, 'confirmacion', '2025-09-30 00:03:12', 1, 'Cita confirmada por el médico'),
(3, 2, 'creacion', '2025-09-30 00:03:12', 6, 'Cita creada por el paciente'),
(4, 3, 'creacion', '2025-09-30 00:03:12', 7, 'Cita creada por el paciente'),
(5, 3, 'completada', '2025-09-30 00:03:12', 3, 'Consulta realizada exitosamente'),
(6, 4, 'creacion', '2025-09-30 00:03:12', 5, 'Cita creada por el paciente'),
(7, 4, 'completada', '2025-09-30 00:03:12', 1, 'Consulta realizada exitosamente'),
(8, 2, 'confirmacion', '2025-09-30 01:10:50', 2, NULL),
(9, 2, 'completada', '2025-09-30 01:10:52', 2, NULL),
(10, 5, 'creacion', '2025-09-30 09:43:51', 11, 'Cita creada por el paciente'),
(11, 6, 'creacion', '2025-09-30 09:53:39', 11, 'Cita creada por el paciente'),
(12, 5, 'cancelacion', '2025-09-30 09:54:08', 11, 'Cita cancelada con más de 24h de anticipación'),
(13, 7, 'creacion', '2025-09-30 09:54:51', 11, 'Cita creada por el paciente'),
(14, 7, 'confirmacion', '2025-09-30 09:55:26', 12, 'Cita confirmada por el médico'),
(15, 7, 'completada', '2025-09-30 09:56:55', 12, 'Cita marcada como completada por el médico');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horarios_medicos`
--

CREATE TABLE `horarios_medicos` (
  `id` int(11) NOT NULL,
  `medico_id` int(11) NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado') NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `horarios_medicos`
--

INSERT INTO `horarios_medicos` (`id`, `medico_id`, `dia_semana`, `hora_inicio`, `hora_fin`) VALUES
(1, 1, 'Lunes', '08:00:00', '12:00:00'),
(2, 1, 'Miércoles', '08:00:00', '12:00:00'),
(3, 1, 'Viernes', '08:00:00', '12:00:00'),
(4, 2, 'Martes', '09:00:00', '13:00:00'),
(5, 2, 'Jueves', '09:00:00', '13:00:00'),
(6, 2, 'Sábado', '08:00:00', '11:00:00'),
(7, 3, 'Lunes', '14:00:00', '18:00:00'),
(8, 3, 'Miércoles', '14:00:00', '18:00:00'),
(9, 3, 'Viernes', '14:00:00', '18:00:00'),
(11, 5, 'Lunes', '13:30:00', '19:00:00'),
(12, 7, 'Lunes', '09:00:00', '18:00:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `medicos`
--

CREATE TABLE `medicos` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `especialidad_id` int(11) NOT NULL,
  `licencia_medica` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `medicos`
--

INSERT INTO `medicos` (`id`, `usuario_id`, `especialidad_id`, `licencia_medica`) VALUES
(1, 2, 1, 'LM-00123456'),
(2, 3, 2, 'LM-00123457'),
(3, 4, 3, 'LM-00123458'),
(5, 11, 2, 'LM-AUTO-000011'),
(6, 15, 2, 'LM-AUTO-000015'),
(7, 12, 3, 'LM-AUTO-000012');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `tipo_usuario` enum('paciente','medico','administrador') NOT NULL,
  `numero_documento` varchar(20) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `contraseña` varchar(255) NOT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `especialidad_id` int(11) DEFAULT NULL,
  `fecha_registro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `tipo_usuario`, `numero_documento`, `nombre`, `email`, `contraseña`, `telefono`, `especialidad_id`, `fecha_registro`) VALUES
(1, 'administrador', '123456789', 'Administrador Principal', 'admin@clinicaquibdo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL, '2025-09-30 00:03:12'),
(2, 'medico', '987654321', 'Dr. Carlos Rodríguez', 'crodriguez@clinica.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '3101234567', NULL, '2025-09-30 00:03:12'),
(3, 'medico', '987654322', 'Dra. María González', 'mgonzalez@clinica.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '3101234568', NULL, '2025-09-30 00:03:12'),
(4, 'medico', '987654323', 'Dr. Javier López', 'jlopez@clinica.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '3101234569', NULL, '2025-09-30 00:03:12'),
(5, 'paciente', '100000001', 'Ana García', 'ana.garcia@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '3112345678', NULL, '2025-09-30 00:03:12'),
(6, 'paciente', '100000002', 'Luis Martínez', 'luis.martinez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '3123456789', NULL, '2025-09-30 00:03:12'),
(7, 'paciente', '100000003', 'Carmen Díaz', 'carmen.diaz@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '3134567890', NULL, '2025-09-30 00:03:12'),
(9, 'administrador', '12345678', 'Yeiner Palacios Mena', 'yeinervlogs10@gmail.com', '$2y$10$0SJ72F8fmreSZnb6S1PvMOoQVueCs4W3zRBIw7iaHdqkASNyU7nqu', '3235099959', NULL, '2025-09-30 00:25:43'),
(11, 'paciente', '1234556677', 'Juan Sebastian', 'juan1@gmail.com', '$2y$10$OdQgWHxqA98w/oRhh4/j5ec/mkHeUz8Grh/Xe9hQy89XfgO.QRJLW', '3235089091', 2, '2025-09-30 01:56:53'),
(12, 'medico', '109228380', 'Jilmar Juel', 'jilmar1@gmail.com', '$2y$10$Jul7LTHveg1ivD/AEH4svu89Xk.vEVjToCB24QWHN46szNE63K8Bq', '3113994849', 3, '2025-09-30 03:29:52'),
(13, 'medico', '', 'Luis Alejandro Moreno', 'Luis1@gmail.com', '', '3113994849', NULL, '2025-09-30 04:19:47'),
(15, 'medico', '2195c3bdcf', 'Yeiner Palacios Mena', 'yeiner1@gmail.com', '$2y$10$QHY/xxPMes2VG/osM.ft.OH8fL91mDUkcLLTQpAHTVp5gmpAMNHze', '3102238989', NULL, '2025-09-30 08:59:22');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `medico_id` (`medico_id`),
  ADD KEY `especialidad_id` (`especialidad_id`);

--
-- Indices de la tabla `especialidades`
--
ALTER TABLE `especialidades`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `historial_citas`
--
ALTER TABLE `historial_citas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cita_id` (`cita_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `horarios_medicos`
--
ALTER TABLE `horarios_medicos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `medico_id` (`medico_id`);

--
-- Indices de la tabla `medicos`
--
ALTER TABLE `medicos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `licencia_medica` (`licencia_medica`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `especialidad_id` (`especialidad_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_documento` (`numero_documento`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `citas`
--
ALTER TABLE `citas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `especialidades`
--
ALTER TABLE `especialidades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `historial_citas`
--
ALTER TABLE `historial_citas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `horarios_medicos`
--
ALTER TABLE `horarios_medicos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `medicos`
--
ALTER TABLE `medicos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`medico_id`) REFERENCES `medicos` (`id`),
  ADD CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`especialidad_id`) REFERENCES `especialidades` (`id`);

--
-- Filtros para la tabla `historial_citas`
--
ALTER TABLE `historial_citas`
  ADD CONSTRAINT `historial_citas_ibfk_1` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`),
  ADD CONSTRAINT `historial_citas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `horarios_medicos`
--
ALTER TABLE `horarios_medicos`
  ADD CONSTRAINT `horarios_medicos_ibfk_1` FOREIGN KEY (`medico_id`) REFERENCES `medicos` (`id`);

--
-- Filtros para la tabla `medicos`
--
ALTER TABLE `medicos`
  ADD CONSTRAINT `medicos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `medicos_ibfk_2` FOREIGN KEY (`especialidad_id`) REFERENCES `especialidades` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
