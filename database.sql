-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Хост: MySQL-8.4:3306
-- Время создания: Ноя 27 2026 г., 13:06
-- Версия сервера: 8.4.7
-- Версия PHP: 8.5.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `internet_service`
--

-- --------------------------------------------------------

--
-- Структура таблицы `clients`
--

CREATE TABLE `clients` (
  `id_client` int NOT NULL,
  `id_user` int DEFAULT NULL COMMENT 'Связь с учетной записью, если клиент регистрировался сам',
  `fio` varchar(150) NOT NULL,
  `address` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `clients`
--

INSERT INTO `clients` (`id_client`, `id_user`, `fio`, `address`, `phone`, `email`) VALUES
(1, 3, 'Иванов Иван Иванович', 'ул. Ленина, д. 15, кв. 42', '+7 (999) 123-45-67', 'ivanov@mail.ru'),
(2, NULL, 'Петрова Мария Сергеевна', 'пр-т Мира, д. 88, кв. 10', '+7 (999) 234-56-78', 'petrova@yandex.ru'),
(3, NULL, 'Сидоров Андрей Петрович', 'ул. Гагарина, д. 5, кв. 112', '+7 (999) 345-67-89', 'sidorov@gmail.com'),
(4, NULL, 'Козлова Елена Николаевна', 'ул. Пушкина, д. 22, кв. 7', '+7 (999) 456-78-90', 'kozlova@mail.ru'),
(5, NULL, 'Морозов Денис Олегович', 'ул. Садовая, д. 10, кв. 33', '+7 (999) 567-89-01', '');

-- --------------------------------------------------------

--
-- Структура таблицы `employees`
--

CREATE TABLE `employees` (
  `id_employee` int NOT NULL,
  `fio` varchar(150) NOT NULL,
  `login` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','engineer','client') NOT NULL DEFAULT 'client',
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `employees`
--

INSERT INTO `employees` (`id_employee`, `fio`, `login`, `password`, `role`, `phone`, `email`) VALUES
(1, 'Смирнов Алексей Викторович', 'admin', '$2y$10$f.N.W4pG6J.tM7P6j4o8E.Z6e9E6V/3F8w0O6Q7K6Z5A4B3C2D1E0', 'admin', NULL, NULL),
(2, 'Кузнецов Дмитрий Сергеевич', 'master', '$2y$10$f.N.W4pG6J.tM7P6j4o8E.Z6e9E6V/3F8w0O6Q7K6Z5A4B3C2D1E0', 'engineer', NULL, NULL),
(3, 'Иванов Иван Иванович', 'client', '$2y$10$f.N.W4pG6J.tM7P6j4o8E.Z6e9E6V/3F8w0O6Q7K6Z5A4B3C2D1E0', 'client', NULL, NULL),
(4, 'Ахмат Ловкость', 'lechaMagnum', '$2y$12$w8rvRXpM29ltbvUhO3DVnunaiLx.Ev0z5asKvKpUN5trGcdmdgSXi', 'client', NULL, NULL),
(5, 'Дима Билан', 'DimaBilan', '$2y$12$mEIeP8exWeU4490OyuH8SuuSHMVQ70Y/OgeiA/QB5IOE03yIODURm', 'client', NULL, NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `requests`
--

CREATE TABLE `requests` (
  `id_request` int NOT NULL,
  `id_client` int NOT NULL,
  `id_tariff` int NOT NULL,
  `date_create` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `desired_date` date NOT NULL,
  `comment` text,
  `status` enum('Новая','В работе','Подключено','Отменена') NOT NULL DEFAULT 'Новая'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `requests`
--

INSERT INTO `requests` (`id_request`, `id_client`, `id_tariff`, `date_create`, `desired_date`, `comment`, `status`) VALUES
(1, 1, 2, '2026-11-27 09:19:40', '2026-11-26', 'Позвонить за час до приезда монтажника', 'Новая'),
(2, 2, 1, '2026-11-27 09:19:40', '2026-11-25', 'Нужен кабель 15 метров до комнаты', 'В работе'),
(3, 3, 3, '2026-11-27 09:19:40', '2026-11-20', 'Домофон не работает, звонить на мобильный', 'Подключено'),
(4, 4, 2, '2026-11-27 09:19:40', '2026-11-28', 'Подключение строго после 18:00', 'Новая'),
(5, 5, 1, '2026-11-27 09:19:40', '2026-11-22', 'Клиент передумал подключаться', 'Отменена');

-- --------------------------------------------------------

--
-- Структура таблицы `tariffs`
--

CREATE TABLE `tariffs` (
  `id_tariff` int NOT NULL,
  `title` varchar(100) NOT NULL,
  `speed` int NOT NULL COMMENT 'Скорость в Мбит/с',
  `price` decimal(10,2) NOT NULL COMMENT 'Абонентская плата в руб.',
  `description` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `tariffs`
--

INSERT INTO `tariffs` (`id_tariff`, `title`, `speed`, `price`, `description`) VALUES
(1, 'Тариф Эконом', 100, 450.00, 'Оптимальный тариф для серфинга в сети, соцсетей и просмотра видео в HD'),
(2, 'Тариф Комфорт', 300, 650.00, 'Высокая скорость для онлайн-игр, удалённой работы и всей семьи'),
(3, 'Тариф Престиж', 500, 890.00, 'Максимальная пропускная способность, выделенный IP и приоритетная поддержка');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id_client`),
  ADD KEY `id_user` (`id_user`);

--
-- Индексы таблицы `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id_employee`),
  ADD UNIQUE KEY `login` (`login`);

--
-- Индексы таблицы `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id_request`),
  ADD KEY `id_client` (`id_client`),
  ADD KEY `id_tariff` (`id_tariff`);

--
-- Индексы таблицы `tariffs`
--
ALTER TABLE `tariffs`
  ADD PRIMARY KEY (`id_tariff`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `clients`
--
ALTER TABLE `clients`
  MODIFY `id_client` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `employees`
--
ALTER TABLE `employees`
  MODIFY `id_employee` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `requests`
--
ALTER TABLE `requests`
  MODIFY `id_request` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `tariffs`
--
ALTER TABLE `tariffs`
  MODIFY `id_tariff` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `clients`
--
ALTER TABLE `clients`
  ADD CONSTRAINT `clients_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `employees` (`id_employee`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id_client`) ON DELETE RESTRICT,
  ADD CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`id_tariff`) REFERENCES `tariffs` (`id_tariff`) ON DELETE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
