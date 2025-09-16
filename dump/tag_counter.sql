-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Время создания: Сен 16 2025 г., 12:23
-- Версия сервера: 10.4.32-MariaDB
-- Версия PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `tag_counter_counter`
--

-- --------------------------------------------------------

--
-- Структура таблицы `domains`
--

CREATE TABLE `domains` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `domains`
--

INSERT INTO `domains` (`id`, `name`, `created_at`) VALUES
(1, 'colnect.com', '2025-09-16 10:19:12');

-- --------------------------------------------------------

--
-- Структура таблицы `elements`
--

CREATE TABLE `elements` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `elements`
--

INSERT INTO `elements` (`id`, `name`, `created_at`) VALUES
(1, 'img', '2025-09-16 09:58:56'),
(2, 'div', '2025-09-16 09:58:56'),
(3, 'span', '2025-09-16 09:58:56'),
(4, 'a', '2025-09-16 09:58:56'),
(5, 'p', '2025-09-16 09:58:56'),
(6, 'h1', '2025-09-16 09:58:56'),
(7, 'h2', '2025-09-16 09:58:56'),
(8, 'h3', '2025-09-16 09:58:56'),
(9, 'h4', '2025-09-16 09:58:56'),
(10, 'h5', '2025-09-16 09:58:56'),
(11, 'h6', '2025-09-16 09:58:56'),
(12, 'ul', '2025-09-16 09:58:56'),
(13, 'li', '2025-09-16 09:58:56'),
(14, 'table', '2025-09-16 09:58:56'),
(15, 'tr', '2025-09-16 09:58:56'),
(16, 'td', '2025-09-16 09:58:56'),
(17, 'th', '2025-09-16 09:58:56'),
(18, 'form', '2025-09-16 09:58:56'),
(19, 'input', '2025-09-16 09:58:56'),
(20, 'button', '2025-09-16 09:58:56'),
(21, 'script', '2025-09-16 09:58:56'),
(22, 'style', '2025-09-16 09:58:56'),
(23, 'meta', '2025-09-16 09:58:56'),
(24, 'link', '2025-09-16 09:58:56'),
(25, 'title', '2025-09-16 09:58:56'),
(26, 'body', '2025-09-16 09:58:56'),
(27, 'html', '2025-09-16 09:58:56'),
(28, 'head', '2025-09-16 09:58:56');

-- --------------------------------------------------------

--
-- Структура таблицы `rate_limits`
--

CREATE TABLE `rate_limits` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `request_count` int(11) DEFAULT 1,
  `window_start` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `rate_limits`
--

INSERT INTO `rate_limits` (`id`, `ip_address`, `request_count`, `window_start`) VALUES
(1, '::1', 1, '2025-09-16 09:59:51'),
(2, '::1', 1, '2025-09-16 10:00:02'),
(3, '::1', 1, '2025-09-16 10:07:04'),
(4, '::1', 1, '2025-09-16 10:13:43'),
(5, '::1', 1, '2025-09-16 10:13:51'),
(6, '::1', 1, '2025-09-16 10:13:52'),
(7, '::1', 1, '2025-09-16 10:15:30'),
(8, '::1', 1, '2025-09-16 10:16:42'),
(9, '::1', 1, '2025-09-16 10:16:44'),
(10, '::1', 1, '2025-09-16 10:16:48'),
(11, '::1', 1, '2025-09-16 10:16:49'),
(12, '::1', 1, '2025-09-16 10:16:50'),
(13, '::1', 1, '2025-09-16 10:16:50'),
(14, '::1', 1, '2025-09-16 10:18:11'),
(15, '::1', 1, '2025-09-16 10:18:12'),
(16, '::1', 1, '2025-09-16 10:18:13'),
(17, '::1', 1, '2025-09-16 10:19:12'),
(18, '::1', 1, '2025-09-16 10:19:17'),
(19, '::1', 1, '2025-09-16 10:19:18'),
(20, '::1', 1, '2025-09-16 10:19:22'),
(21, '::1', 1, '2025-09-16 10:20:17');

-- --------------------------------------------------------

--
-- Структура таблицы `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `domain_id` int(11) NOT NULL,
  `url_id` int(11) NOT NULL,
  `element_id` int(11) NOT NULL,
  `element_count` int(11) NOT NULL DEFAULT 0,
  `fetch_time_ms` int(11) NOT NULL,
  `response_size` int(11) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `requests`
--

INSERT INTO `requests` (`id`, `domain_id`, `url_id`, `element_id`, `element_count`, `fetch_time_ms`, `response_size`, `error_message`, `created_at`) VALUES
(1, 1, 1, 1, 2, 597, 39078, NULL, '2025-09-16 10:19:12'),
(2, 1, 1, 2, 61, 577, 39078, NULL, '2025-09-16 10:20:17');

-- --------------------------------------------------------

--
-- Структура таблицы `urls`
--

CREATE TABLE `urls` (
  `id` int(11) NOT NULL,
  `domain_id` int(11) NOT NULL,
  `path` text NOT NULL,
  `url_hash` varchar(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `full_url` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `urls`
--

INSERT INTO `urls` (`id`, `domain_id`, `path`, `url_hash`, `created_at`, `full_url`) VALUES
(1, 1, '/en', '', '2025-09-16 10:19:12', 'http://colnect.com/en');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `domains`
--
ALTER TABLE `domains`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `idx_domain_name` (`name`);

--
-- Индексы таблицы `elements`
--
ALTER TABLE `elements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `idx_element_name` (`name`);

--
-- Индексы таблицы `rate_limits`
--
ALTER TABLE `rate_limits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ip_window` (`ip_address`,`window_start`);

--
-- Индексы таблицы `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_domain_time` (`domain_id`,`created_at`),
  ADD KEY `idx_element_domain` (`element_id`,`domain_id`),
  ADD KEY `idx_url_element_time` (`url_id`,`element_id`,`created_at`);

--
-- Индексы таблицы `urls`
--
ALTER TABLE `urls`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `url_hash` (`url_hash`),
  ADD KEY `idx_url_hash` (`url_hash`),
  ADD KEY `idx_domain_id` (`domain_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `domains`
--
ALTER TABLE `domains`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблицы `elements`
--
ALTER TABLE `elements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT для таблицы `rate_limits`
--
ALTER TABLE `rate_limits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT для таблицы `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `urls`
--
ALTER TABLE `urls`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`domain_id`) REFERENCES `domains` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`url_id`) REFERENCES `urls` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `requests_ibfk_3` FOREIGN KEY (`element_id`) REFERENCES `elements` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `urls`
--
ALTER TABLE `urls`
  ADD CONSTRAINT `urls_ibfk_1` FOREIGN KEY (`domain_id`) REFERENCES `domains` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
