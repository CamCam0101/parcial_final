-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 04-12-2026 a las 19:29:29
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
-- Base de datos: `ms_auth_db`
--
CREATE DATABASE IF NOT EXISTS `ms_auth_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ms_auth_db`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `rol` enum('administrador','logistica','operador') NOT NULL,
  `token` varchar(255) DEFAULT NULL,
  `sesion_activa` tinyint(1) DEFAULT 0,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `usuario`, `contrasena`, `rol`, `token`, `sesion_activa`, `estado`, `created_at`, `updated_at`) VALUES
(1, 'Administrador General', 'admin@logitrans.com', 'admin', 'admin123', 'administrador', 'c987c865756897e96b21d8ed8cc46f6b9f0964f968282cf35938a74a5c5c4b6e', 1, 'activo', '2026-11-29 01:17:59', '2026-12-05 00:04:56'),
(2, 'Operador Logistico', 'logistica@logitrans.com', 'logistica', 'logistica123', 'logistica', NULL, 0, 'activo', '2026-11-29 01:17:59', '2026-11-29 01:17:59');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
--
-- Base de datos: `ms_conductores_db`
--
CREATE DATABASE IF NOT EXISTS `ms_conductores_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ms_conductores_db`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `conductores`
--

CREATE TABLE `conductores` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `documento` varchar(30) NOT NULL,
  `telefono` varchar(30) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `numero_licencia` varchar(50) NOT NULL,
  `categoria_licencia` varchar(20) NOT NULL,
  `fecha_vencimiento_licencia` date NOT NULL,
  `estado` enum('disponible','en_ruta','inactivo') DEFAULT 'disponible',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `conductores`
--

INSERT INTO `conductores` (`id`, `nombres`, `apellidos`, `documento`, `telefono`, `correo`, `numero_licencia`, `categoria_licencia`, `fecha_vencimiento_licencia`, `estado`, `created_at`, `updated_at`) VALUES
(1, 'Carlos', 'Ramirez', '1000123456', '3001234567', 'carlos@logitrans.com', 'LIC-1001', 'C2', '2027-05-10', 'en_ruta', '2026-11-30 03:28:06', '2026-12-05 00:05:33'),
(2, 'Andres', 'Martinez', '1000789456', '3014567890', 'andres@logitrans.com', 'LIC-1002', 'C3', '2026-12-15', 'en_ruta', '2026-11-30 03:28:06', '2026-12-05 00:06:05'),
(3, 'Luis', 'Gomez', '1000555111', '3205551111', 'luis@logitrans.com', 'LIC-1003', 'C2', '2028-01-20', 'disponible', '2026-12-03 10:32:07', '2026-12-03 10:32:07'),
(4, 'Camila', 'Moreno', '1002538737', '3180304444', 'queen@cin.com', 'LIC-1004', 'C3', '2027-06-23', 'en_ruta', '2026-12-04 01:03:21', '2026-12-05 00:05:58');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `conductores`
--
ALTER TABLE `conductores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `documento` (`documento`),
  ADD UNIQUE KEY `correo` (`correo`),
  ADD UNIQUE KEY `numero_licencia` (`numero_licencia`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `conductores`
--
ALTER TABLE `conductores`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
--
-- Base de datos: `ms_rutas_db`
--
CREATE DATABASE IF NOT EXISTS `ms_rutas_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ms_rutas_db`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `programaciones_viajes`
--

CREATE TABLE `programaciones_viajes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conductor_id` bigint(20) UNSIGNED NOT NULL,
  `vehiculo_id` bigint(20) UNSIGNED NOT NULL,
  `ruta_id` bigint(20) UNSIGNED NOT NULL,
  `fecha_salida` date NOT NULL,
  `hora_salida` time NOT NULL,
  `fecha_estimada_llegada` date NOT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('programado','en_transito','retrasado','finalizado','cancelado') DEFAULT 'programado',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `programaciones_viajes`
--

INSERT INTO `programaciones_viajes` (`id`, `conductor_id`, `vehiculo_id`, `ruta_id`, `fecha_salida`, `hora_salida`, `fecha_estimada_llegada`, `observaciones`, `estado`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, '2026-06-15', '06:00:00', '2026-06-15', 'Carga de alimentos', 'finalizado', '2026-12-03 04:50:51', '2026-12-03 11:05:11'),
(2, 2, 2, 1, '2026-07-01', '05:30:00', '2026-07-01', 'Carga refrigerada', 'en_transito', '2026-12-03 11:04:51', '2026-12-05 00:06:05'),
(3, 4, 4, 4, '2026-12-03', '20:04:00', '2026-12-03', 'Puede demorarse', 'en_transito', '2026-12-04 01:04:35', '2026-12-05 00:06:50'),
(4, 2, 2, 2, '2026-12-08', '08:56:00', '2026-12-09', '', 'finalizado', '2026-12-04 02:57:02', '2026-12-04 23:21:11'),
(5, 1, 3, 5, '2026-12-03', '19:05:00', '2026-12-03', '', 'en_transito', '2026-12-04 03:05:24', '2026-12-05 00:05:33');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rutas`
--

CREATE TABLE `rutas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ciudad_origen` varchar(100) NOT NULL,
  `ciudad_destino` varchar(100) NOT NULL,
  `distancia` decimal(10,2) NOT NULL,
  `tiempo_estimado` varchar(50) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `rutas`
--

INSERT INTO `rutas` (`id`, `ciudad_origen`, `ciudad_destino`, `distancia`, `tiempo_estimado`, `observaciones`, `created_at`, `updated_at`) VALUES
(1, 'Bogota', 'Medellin', 420.00, '8 horas', 'Ruta principal nacional', '2026-12-03 04:50:51', '2026-12-03 04:50:51'),
(2, 'Tunja', 'Bogota', 150.00, '3 horas', 'Ruta regional', '2026-12-03 04:50:51', '2026-12-03 04:50:51'),
(3, 'Bogota', 'Cali', 460.00, '9 horas', 'Via La Linea', '2026-12-03 11:04:40', '2026-12-03 11:04:40'),
(4, 'Paipa', 'Bogotá', 64.00, '4', 'Va retardado', '2026-12-04 01:03:57', '2026-12-04 01:03:57'),
(5, 'Duitama', 'Paipa', 10.00, '1', '', '2026-12-04 03:04:56', '2026-12-04 03:04:56');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `programaciones_viajes`
--
ALTER TABLE `programaciones_viajes`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `rutas`
--
ALTER TABLE `rutas`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `programaciones_viajes`
--
ALTER TABLE `programaciones_viajes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `rutas`
--
ALTER TABLE `rutas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
--
-- Base de datos: `ms_vehiculos_db`
--
CREATE DATABASE IF NOT EXISTS `ms_vehiculos_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ms_vehiculos_db`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vehiculos`
--

CREATE TABLE `vehiculos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `placa` varchar(20) NOT NULL,
  `tipo_vehiculo` varchar(100) NOT NULL,
  `capacidad_carga` decimal(10,2) NOT NULL,
  `modelo` varchar(100) NOT NULL,
  `marca` varchar(100) NOT NULL,
  `estado` enum('disponible','en_ruta','mantenimiento','inactivo') DEFAULT 'disponible',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `vehiculos`
--

INSERT INTO `vehiculos` (`id`, `placa`, `tipo_vehiculo`, `capacidad_carga`, `modelo`, `marca`, `estado`, `created_at`, `updated_at`) VALUES
(1, 'ABC123', 'Camion', 5000.00, '2022', 'Chevrolet', 'mantenimiento', '2026-12-03 04:14:36', '2026-12-04 23:48:41'),
(2, 'XYZ789', 'Furgon', 2500.00, '2021', 'Renault', 'en_ruta', '2026-12-03 04:14:36', '2026-12-05 00:06:05'),
(3, 'DEF456', 'Tractomula', 12000.00, '2023', 'Kenworth', 'en_ruta', '2026-12-03 10:47:26', '2026-12-05 00:05:33'),
(4, 'DUE134', 'Carro', 1000.00, '2024', 'Tesla', 'en_ruta', '2026-12-04 01:03:32', '2026-12-04 23:49:14');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `placa` (`placa`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
--
-- Base de datos: `ms_viajes_db`
--
CREATE DATABASE IF NOT EXISTS `ms_viajes_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ms_viajes_db`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `seguimientos_viajes`
--

CREATE TABLE `seguimientos_viajes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `programacion_viaje_id` bigint(20) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `estado` enum('programado','en_transito','retrasado','finalizado','cancelado') NOT NULL,
  `novedad` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `seguimientos_viajes`
--

INSERT INTO `seguimientos_viajes` (`id`, `programacion_viaje_id`, `fecha`, `hora`, `estado`, `novedad`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-06-15', '06:00:00', 'en_transito', 'Vehiculo inicia recorrido hacia Medellin', '2026-12-03 04:51:11', '2026-12-03 04:51:11'),
(2, 1, '2026-06-15', '10:30:00', 'retrasado', 'Retraso por trafico en carretera', '2026-12-03 04:51:11', '2026-12-03 04:51:11'),
(3, 1, '2026-06-15', '15:00:00', 'finalizado', 'Entrega completada sin novedad en Medellin', '2026-12-03 11:05:11', '2026-12-03 11:05:11'),
(4, 3, '2026-12-04', '02:05:00', 'retrasado', 'Accidente', '2026-12-04 01:05:22', '2026-12-04 01:05:22'),
(5, 5, '2026-12-03', '20:06:00', 'finalizado', 'Lllego', '2026-12-04 03:07:20', '2026-12-04 03:07:20'),
(6, 3, '2026-12-10', '00:27:00', 'finalizado', 'LLego', '2026-12-04 23:26:04', '2026-12-04 23:26:04');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `seguimientos_viajes`
--
ALTER TABLE `seguimientos_viajes`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `seguimientos_viajes`
--
ALTER TABLE `seguimientos_viajes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
