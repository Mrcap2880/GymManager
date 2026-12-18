-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 02-04-2026 a las 00:39:40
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
-- Base de datos: `base`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `taccesosdenegados`
--

CREATE TABLE `taccesosdenegados` (
  `idAccesoDenegado` int(11) NOT NULL,
  `idCliente` int(11) NOT NULL,
  `fechaHoraIntento` datetime NOT NULL,
  `motivo` varchar(60) NOT NULL,
  `idUsuario` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tasistencias`
--

CREATE TABLE `tasistencias` (
  `idAsistencia` int(11) NOT NULL,
  `idCliente` int(11) NOT NULL,
  `idUsuarioEntrada` int(11) NOT NULL,
  `fechaHoraEntrada` datetime NOT NULL,
  `metodoIdentificacion` enum('QR','CODIGO') NOT NULL,
  `id_rutina_asignada` int(11) DEFAULT NULL,
  `observacion` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tauditoriaasistencia`
--

CREATE TABLE `tauditoriaasistencia` (
  `idAuditoria` bigint(20) NOT NULL,
  `tablaAfectada` varchar(60) NOT NULL,
  `accion` varchar(10) NOT NULL,
  `fechaHora` datetime NOT NULL,
  `idUsuario` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tclases`
--

CREATE TABLE `tclases` (
  `idClase` int(11) NOT NULL,
  `nombreClase` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `estado` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tclientes`
--

CREATE TABLE `tclientes` (
  `idCliente` int(11) NOT NULL,
  `idPersona` int(13) NOT NULL,
  `idUsuario` int(11) NOT NULL,
  `fechaRegistro` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado` int(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tdetalleasistencia`
--

CREATE TABLE `tdetalleasistencia` (
  `iddetalleAsistencia` int(11) NOT NULL,
  `idAsistencia` int(11) NOT NULL,
  `idRutina` int(11) NOT NULL,
  `completado` tinyint(1) NOT NULL DEFAULT 0,
  `peso_utilizado` decimal(6,2) DEFAULT NULL,
  `comentario` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tentrenadores`
--

CREATE TABLE `tentrenadores` (
  `idEntrenador` int(11) NOT NULL,
  `idPersona` int(13) NOT NULL,
  `especialidad` varchar(50) DEFAULT NULL,
  `estado` int(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `thorario`
--

CREATE TABLE `thorario` (
  `idHorario` int(11) NOT NULL,
  `idEntrenador` int(11) NOT NULL,
  `idCliente` int(11) NOT NULL,
  `diaSemana` varchar(20) NOT NULL,
  `horaInicio` time NOT NULL,
  `horaFin` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tmedidascorporales`
--

CREATE TABLE `tmedidascorporales` (
  `idMedida` int(11) NOT NULL,
  `idProgreso` int(11) NOT NULL,
  `cinturaCm` decimal(6,2) DEFAULT NULL,
  `pechoCm` decimal(6,2) DEFAULT NULL,
  `brazoCm` decimal(6,2) DEFAULT NULL,
  `piernaCm` decimal(6,2) DEFAULT NULL,
  `caderaCm` decimal(6,2) DEFAULT NULL,
  `cuelloCm` decimal(6,2) DEFAULT NULL,
  `munecaCm` decimal(6,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tmembresias`
--

CREATE TABLE `tmembresias` (
  `idMembresia` int(11) NOT NULL,
  `idTipoMembresia` int(11) NOT NULL,
  `idCliente` int(11) NOT NULL,
  `fechaInicio` date NOT NULL,
  `fechaVencimiento` date NOT NULL,
  `estado` int(1) NOT NULL COMMENT '1: Activa, 2: Vencida'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tobjetivofisico`
--

CREATE TABLE `tobjetivofisico` (
  `idObjetivo` int(11) NOT NULL,
  `idCliente` int(11) NOT NULL,
  `descripcionObjetivo` varchar(255) NOT NULL,
  `pesoObjetivo` decimal(6,2) DEFAULT NULL,
  `grasaObjetivo` decimal(6,2) DEFAULT NULL,
  `fechaInicio` date NOT NULL,
  `fechaFin` date DEFAULT NULL,
  `estadoObjetivo` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tpagos`
--

CREATE TABLE `tpagos` (
  `idPago` int(11) NOT NULL,
  `idMembresia` int(11) NOT NULL,
  `fechaPago` datetime NOT NULL,
  `montoPago` decimal(10,2) NOT NULL,
  `metodoPago` varchar(30) NOT NULL,
  `numeroReferencia` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tpersonas`
--

CREATE TABLE `tpersonas` (
  `idPersona` int(13) NOT NULL,
  `cedula` varchar(20) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `fechaNacimiento` date NOT NULL,
  `genero` enum('M','F') NOT NULL,
  `direccion` text DEFAULT NULL,
  `estado` int(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tpersonas`
--

INSERT INTO `tpersonas` (`idPersona`, `cedula`, `nombre`, `apellidos`, `telefono`, `correo`, `fechaNacimiento`, `genero`, `direccion`, `estado`) VALUES
(1, 'admin', 'admin', 'admin', '', '', '0000-00-00', '', NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tprivilegios`
--

CREATE TABLE `tprivilegios` (
  `idPrivilegio` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `url` varchar(100) NOT NULL,
  `icono` varchar(75) NOT NULL,
  `estado` int(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tprivilegiosusuario`
--

CREATE TABLE `tprivilegiosusuario` (
  `idUsuario` int(11) NOT NULL,
  `idPrivilegio` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tprogresofisico`
--

CREATE TABLE `tprogresofisico` (
  `idProgreso` int(11) NOT NULL,
  `idCliente` int(11) NOT NULL,
  `fechaRegistro` date NOT NULL,
  `pesoKg` decimal(6,2) NOT NULL,
  `alturaCm` decimal(6,2) NOT NULL,
  `imc` decimal(4,2) DEFAULT NULL,
  `observaciones` varchar(200) DEFAULT NULL,
  `fotoProgreso` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `trutina`
--

CREATE TABLE `trutina` (
  `idRutina` int(11) NOT NULL,
  `idGrupoRutina` varchar(30) NOT NULL,
  `idCliente` int(11) NOT NULL,
  `idEntrenador` int(11) NOT NULL,
  `fechaAsignacion` date NOT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  `estado` varchar(20) NOT NULL,
  `ejercicio` varchar(100) NOT NULL,
  `series` int(11) NOT NULL,
  `repeticiones` int(11) NOT NULL,
  `duracionMinutos` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ttiposmembresias`
--

CREATE TABLE `ttiposmembresias` (
  `idTipoMembresia` int(11) NOT NULL,
  `nombre` varchar(30) NOT NULL,
  `beneficios` varchar(150) DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `duracionDias` int(11) NOT NULL,
  `diasAntesRecordatorio` int(11) NOT NULL,
  `estado` int(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tusuarios`
--

CREATE TABLE `tusuarios` (
  `idUsuario` int(11) NOT NULL,
  `idPersona` int(13) NOT NULL,
  `nombreUsuario` varchar(20) NOT NULL,
  `contrasena_hash` varchar(255) NOT NULL,
  `rol` enum('administrador','entrenador','cliente') NOT NULL,
  `token` int(10) DEFAULT NULL,
  `lastIP` varchar(15) DEFAULT NULL,
  `estado` int(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tusuarios`
--

INSERT INTO `tusuarios` (`idUsuario`, `idPersona`, `nombreUsuario`, `contrasena_hash`, `rol`, `token`, `lastIP`, `estado`) VALUES
(1, 1, 'admin', '03ac674216f3e15c761ee1a5e255f067953623c8b388b4459e13f978d7c846f4', 'administrador', 512166, '::1', 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `taccesosdenegados`
--
ALTER TABLE `taccesosdenegados`
  ADD PRIMARY KEY (`idAccesoDenegado`),
  ADD KEY `fk_denegado_cliente_new` (`idCliente`),
  ADD KEY `fk_denegado_usuario_new` (`idUsuario`);

--
-- Indices de la tabla `tasistencias`
--
ALTER TABLE `tasistencias`
  ADD PRIMARY KEY (`idAsistencia`),
  ADD KEY `fk_asist_cliente` (`idCliente`),
  ADD KEY `fk_asist_usuario` (`idUsuarioEntrada`);

--
-- Indices de la tabla `tauditoriaasistencia`
--
ALTER TABLE `tauditoriaasistencia`
  ADD PRIMARY KEY (`idAuditoria`),
  ADD KEY `fk_auditoria_usuario_new` (`idUsuario`);

--
-- Indices de la tabla `tclases`
--
ALTER TABLE `tclases`
  ADD PRIMARY KEY (`idClase`),
  ADD KEY `idx_nombreClase` (`nombreClase`);

--
-- Indices de la tabla `tclientes`
--
ALTER TABLE `tclientes`
  ADD PRIMARY KEY (`idCliente`),
  ADD UNIQUE KEY `idx_cliente_persona` (`idPersona`),
  ADD KEY `fk_cliente_usuario` (`idUsuario`);

--
-- Indices de la tabla `tdetalleasistencia`
--
ALTER TABLE `tdetalleasistencia`
  ADD PRIMARY KEY (`iddetalleAsistencia`),
  ADD KEY `fk_detasistencia_cabecera_update` (`idAsistencia`),
  ADD KEY `fk_detasistencia_rutina_update` (`idRutina`);

--
-- Indices de la tabla `tentrenadores`
--
ALTER TABLE `tentrenadores`
  ADD PRIMARY KEY (`idEntrenador`),
  ADD UNIQUE KEY `idx_entrenador_persona` (`idPersona`);

--
-- Indices de la tabla `thorario`
--
ALTER TABLE `thorario`
  ADD PRIMARY KEY (`idHorario`),
  ADD KEY `fk_horario_cliente_new` (`idCliente`),
  ADD KEY `fk_horario_entrenador_new` (`idEntrenador`);

--
-- Indices de la tabla `tmedidascorporales`
--
ALTER TABLE `tmedidascorporales`
  ADD PRIMARY KEY (`idMedida`),
  ADD KEY `fk_medidas_progreso` (`idProgreso`);

--
-- Indices de la tabla `tmembresias`
--
ALTER TABLE `tmembresias`
  ADD PRIMARY KEY (`idMembresia`),
  ADD KEY `fk_membresia_cliente` (`idCliente`),
  ADD KEY `fk_membresia_tipo` (`idTipoMembresia`);

--
-- Indices de la tabla `tobjetivofisico`
--
ALTER TABLE `tobjetivofisico`
  ADD PRIMARY KEY (`idObjetivo`),
  ADD KEY `fk_objetivo_cliente_new` (`idCliente`);

--
-- Indices de la tabla `tpagos`
--
ALTER TABLE `tpagos`
  ADD PRIMARY KEY (`idPago`),
  ADD UNIQUE KEY `idx_pago_referencia` (`numeroReferencia`),
  ADD KEY `fk_pago_membresia` (`idMembresia`);

--
-- Indices de la tabla `tpersonas`
--
ALTER TABLE `tpersonas`
  ADD PRIMARY KEY (`idPersona`),
  ADD UNIQUE KEY `idx_persona_cedula` (`cedula`),
  ADD UNIQUE KEY `idx_persona_correo` (`correo`);

--
-- Indices de la tabla `tprivilegios`
--
ALTER TABLE `tprivilegios`
  ADD PRIMARY KEY (`idPrivilegio`);

--
-- Indices de la tabla `tprivilegiosusuario`
--
ALTER TABLE `tprivilegiosusuario`
  ADD PRIMARY KEY (`idUsuario`,`idPrivilegio`),
  ADD KEY `fk_priv_lista` (`idPrivilegio`);

--
-- Indices de la tabla `tprogresofisico`
--
ALTER TABLE `tprogresofisico`
  ADD PRIMARY KEY (`idProgreso`),
  ADD KEY `fk_progreso_cliente` (`idCliente`);

--
-- Indices de la tabla `trutina`
--
ALTER TABLE `trutina`
  ADD PRIMARY KEY (`idRutina`),
  ADD KEY `fk_rutina_cliente_new` (`idCliente`),
  ADD KEY `fk_rutina_entrenador_new` (`idEntrenador`);

--
-- Indices de la tabla `ttiposmembresias`
--
ALTER TABLE `ttiposmembresias`
  ADD PRIMARY KEY (`idTipoMembresia`);

--
-- Indices de la tabla `tusuarios`
--
ALTER TABLE `tusuarios`
  ADD PRIMARY KEY (`idUsuario`),
  ADD UNIQUE KEY `idx_usuario_nombre` (`nombreUsuario`),
  ADD KEY `fk_usuario_persona` (`idPersona`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `taccesosdenegados`
--
ALTER TABLE `taccesosdenegados`
  MODIFY `idAccesoDenegado` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tasistencias`
--
ALTER TABLE `tasistencias`
  MODIFY `idAsistencia` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tauditoriaasistencia`
--
ALTER TABLE `tauditoriaasistencia`
  MODIFY `idAuditoria` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tclases`
--
ALTER TABLE `tclases`
  MODIFY `idClase` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tclientes`
--
ALTER TABLE `tclientes`
  MODIFY `idCliente` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tdetalleasistencia`
--
ALTER TABLE `tdetalleasistencia`
  MODIFY `iddetalleAsistencia` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tentrenadores`
--
ALTER TABLE `tentrenadores`
  MODIFY `idEntrenador` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `thorario`
--
ALTER TABLE `thorario`
  MODIFY `idHorario` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tmedidascorporales`
--
ALTER TABLE `tmedidascorporales`
  MODIFY `idMedida` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tmembresias`
--
ALTER TABLE `tmembresias`
  MODIFY `idMembresia` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tobjetivofisico`
--
ALTER TABLE `tobjetivofisico`
  MODIFY `idObjetivo` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tpagos`
--
ALTER TABLE `tpagos`
  MODIFY `idPago` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tpersonas`
--
ALTER TABLE `tpersonas`
  MODIFY `idPersona` int(13) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `tprivilegios`
--
ALTER TABLE `tprivilegios`
  MODIFY `idPrivilegio` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tprogresofisico`
--
ALTER TABLE `tprogresofisico`
  MODIFY `idProgreso` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `trutina`
--
ALTER TABLE `trutina`
  MODIFY `idRutina` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ttiposmembresias`
--
ALTER TABLE `ttiposmembresias`
  MODIFY `idTipoMembresia` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tusuarios`
--
ALTER TABLE `tusuarios`
  MODIFY `idUsuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `taccesosdenegados`
--
ALTER TABLE `taccesosdenegados`
  ADD CONSTRAINT `fk_denegado_cliente_new` FOREIGN KEY (`idCliente`) REFERENCES `tclientes` (`idCliente`),
  ADD CONSTRAINT `fk_denegado_usuario_new` FOREIGN KEY (`idUsuario`) REFERENCES `tusuarios` (`idUsuario`);

--
-- Filtros para la tabla `tasistencias`
--
ALTER TABLE `tasistencias`
  ADD CONSTRAINT `fk_asist_cliente` FOREIGN KEY (`idCliente`) REFERENCES `tclientes` (`idCliente`),
  ADD CONSTRAINT `fk_asist_usuario` FOREIGN KEY (`idUsuarioEntrada`) REFERENCES `tusuarios` (`idUsuario`);

--
-- Filtros para la tabla `tauditoriaasistencia`
--
ALTER TABLE `tauditoriaasistencia`
  ADD CONSTRAINT `fk_auditoria_usuario_new` FOREIGN KEY (`idUsuario`) REFERENCES `tusuarios` (`idUsuario`);

--
-- Filtros para la tabla `tclientes`
--
ALTER TABLE `tclientes`
  ADD CONSTRAINT `fk_cliente_persona` FOREIGN KEY (`idPersona`) REFERENCES `tpersonas` (`idPersona`),
  ADD CONSTRAINT `fk_cliente_usuario` FOREIGN KEY (`idUsuario`) REFERENCES `tusuarios` (`idUsuario`);

--
-- Filtros para la tabla `tdetalleasistencia`
--
ALTER TABLE `tdetalleasistencia`
  ADD CONSTRAINT `fk_detasistencia_cabecera_update` FOREIGN KEY (`idAsistencia`) REFERENCES `tasistencias` (`idAsistencia`),
  ADD CONSTRAINT `fk_detasistencia_rutina_update` FOREIGN KEY (`idRutina`) REFERENCES `trutina` (`idRutina`);

--
-- Filtros para la tabla `tentrenadores`
--
ALTER TABLE `tentrenadores`
  ADD CONSTRAINT `fk_entrenador_persona` FOREIGN KEY (`idPersona`) REFERENCES `tpersonas` (`idPersona`);

--
-- Filtros para la tabla `thorario`
--
ALTER TABLE `thorario`
  ADD CONSTRAINT `fk_horario_cliente_new` FOREIGN KEY (`idCliente`) REFERENCES `tclientes` (`idCliente`),
  ADD CONSTRAINT `fk_horario_entrenador_new` FOREIGN KEY (`idEntrenador`) REFERENCES `tentrenadores` (`idEntrenador`);

--
-- Filtros para la tabla `tmedidascorporales`
--
ALTER TABLE `tmedidascorporales`
  ADD CONSTRAINT `fk_medidas_progreso` FOREIGN KEY (`idProgreso`) REFERENCES `tprogresofisico` (`idProgreso`) ON DELETE CASCADE;

--
-- Filtros para la tabla `tmembresias`
--
ALTER TABLE `tmembresias`
  ADD CONSTRAINT `fk_membresia_cliente` FOREIGN KEY (`idCliente`) REFERENCES `tclientes` (`idCliente`),
  ADD CONSTRAINT `fk_membresia_tipo` FOREIGN KEY (`idTipoMembresia`) REFERENCES `ttiposmembresias` (`idTipoMembresia`);

--
-- Filtros para la tabla `tobjetivofisico`
--
ALTER TABLE `tobjetivofisico`
  ADD CONSTRAINT `fk_objetivo_cliente_new` FOREIGN KEY (`idCliente`) REFERENCES `tclientes` (`idCliente`);

--
-- Filtros para la tabla `tpagos`
--
ALTER TABLE `tpagos`
  ADD CONSTRAINT `fk_pago_membresia` FOREIGN KEY (`idMembresia`) REFERENCES `tmembresias` (`idMembresia`);

--
-- Filtros para la tabla `tprivilegiosusuario`
--
ALTER TABLE `tprivilegiosusuario`
  ADD CONSTRAINT `fk_priv_lista` FOREIGN KEY (`idPrivilegio`) REFERENCES `tprivilegios` (`idPrivilegio`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_priv_usuario` FOREIGN KEY (`idUsuario`) REFERENCES `tusuarios` (`idUsuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `tprogresofisico`
--
ALTER TABLE `tprogresofisico`
  ADD CONSTRAINT `fk_progreso_cliente` FOREIGN KEY (`idCliente`) REFERENCES `tclientes` (`idCliente`);

--
-- Filtros para la tabla `trutina`
--
ALTER TABLE `trutina`
  ADD CONSTRAINT `fk_rutina_cliente_new` FOREIGN KEY (`idCliente`) REFERENCES `tclientes` (`idCliente`),
  ADD CONSTRAINT `fk_rutina_entrenador_new` FOREIGN KEY (`idEntrenador`) REFERENCES `tentrenadores` (`idEntrenador`);

--
-- Filtros para la tabla `tusuarios`
--
ALTER TABLE `tusuarios`
  ADD CONSTRAINT `fk_usuario_persona` FOREIGN KEY (`idPersona`) REFERENCES `tpersonas` (`idPersona`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
