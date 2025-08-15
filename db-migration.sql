-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: localhost
-- Время создания: Авг 15 2025 г., 11:39
-- Версия сервера: 10.11.10-MariaDB-ubu2204
-- Версия PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `coin_exchange`
--

-- --------------------------------------------------------

--
-- Структура таблицы `activitylog`
--

CREATE TABLE `activitylog` (
  `id` int(11) UNSIGNED NOT NULL,
  `user` int(11) UNSIGNED DEFAULT NULL,
  `country` varchar(191) DEFAULT NULL,
  `ua` varchar(191) DEFAULT NULL,
  `platform` varchar(600) DEFAULT NULL,
  `ip` varchar(300) DEFAULT NULL,
  `date` varchar(191) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `aplications`
--

CREATE TABLE `aplications` (
  `id` int(11) UNSIGNED NOT NULL,
  `type` varchar(191) DEFAULT NULL,
  `status` varchar(191) DEFAULT NULL,
  `withdraw` int(10) UNSIGNED DEFAULT NULL,
  `withdraw_user_email` varchar(600) DEFAULT NULL,
  `processed_by_manager` varchar(600) DEFAULT NULL,
  `txid` varchar(600) DEFAULT NULL,
  `notify_cause` varchar(191) DEFAULT NULL,
  `currency` varchar(191) DEFAULT NULL,
  `amount` double NOT NULL,
  `address` varchar(191) DEFAULT NULL,
  `edit` datetime DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `txhash` varchar(191) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `cryptoprice`
--

CREATE TABLE `cryptoprice` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(191) DEFAULT NULL,
  `price_usd` decimal(10,2) DEFAULT NULL,
  `min_price` decimal(10,2) DEFAULT NULL,
  `max_price` decimal(10,2) DEFAULT NULL,
  `percent_change` double DEFAULT NULL,
  `volume_24h` double DEFAULT NULL,
  `market_cap` double DEFAULT NULL,
  `updated` varchar(191) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `log`
--

CREATE TABLE `log` (
  `id` int(11) UNSIGNED NOT NULL,
  `log` text DEFAULT NULL,
  `datetime` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `orders`
--

CREATE TABLE `orders` (
  `id` int(11) UNSIGNED NOT NULL,
  `user` tinyint(3) UNSIGNED DEFAULT NULL,
  `status` varchar(191) DEFAULT NULL,
  `pair` varchar(191) DEFAULT NULL,
  `order_type` varchar(191) DEFAULT NULL,
  `order_market` varchar(191) DEFAULT NULL,
  `order_price` double DEFAULT NULL,
  `order_quantity` double DEFAULT NULL,
  `filled` double DEFAULT NULL,
  `order_value` double DEFAULT NULL,
  `executed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `trades`
--

CREATE TABLE `trades` (
  `id` int(11) UNSIGNED NOT NULL,
  `symbol` varchar(191) DEFAULT NULL,
  `price` double DEFAULT NULL,
  `change24h` double DEFAULT NULL,
  `timestamp` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `tradingpairs`
--

CREATE TABLE `tradingpairs` (
  `id` int(11) UNSIGNED NOT NULL,
  `symbol` varchar(191) DEFAULT NULL,
  `price_usd` double DEFAULT NULL,
  `min_price` double DEFAULT NULL,
  `max_price` double DEFAULT NULL,
  `percent_change` double DEFAULT NULL,
  `volume_24h` double DEFAULT NULL,
  `updated` varchar(191) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) UNSIGNED NOT NULL,
  `user` int(11) NOT NULL,
  `status` varchar(191) DEFAULT NULL,
  `direction` varchar(191) NOT NULL,
  `from` varchar(191) DEFAULT NULL,
  `currency` varchar(191) DEFAULT NULL,
  `currency_code` varchar(191) DEFAULT NULL,
  `amount` double DEFAULT NULL,
  `address` varchar(191) DEFAULT NULL,
  `blockchain_hash` varchar(191) DEFAULT NULL,
  `data` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `txid` varchar(191) DEFAULT NULL,
  `log` varchar(191) DEFAULT NULL,
  `timereceived` tinyint(3) UNSIGNED DEFAULT NULL,
  `virtual_transaction` tinyint(3) UNSIGNED DEFAULT NULL,
  `date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(11) UNSIGNED NOT NULL,
  `email` varchar(191) DEFAULT NULL,
  `auth_via` varchar(191) DEFAULT NULL,
  `password` varchar(191) DEFAULT NULL,
  `confirmed` tinyint(3) UNSIGNED DEFAULT NULL,
  `verified` tinyint(3) UNSIGNED DEFAULT NULL,
  `admin` tinyint(3) UNSIGNED DEFAULT NULL,
  `name` tinyint(3) UNSIGNED DEFAULT NULL,
  `phone` tinyint(3) UNSIGNED DEFAULT NULL,
  `telegram` tinyint(3) UNSIGNED DEFAULT NULL,
  `ref` tinyint(3) UNSIGNED DEFAULT NULL,
  `bonus_balance` tinyint(3) UNSIGNED DEFAULT NULL,
  `ref_balance` tinyint(3) UNSIGNED DEFAULT NULL,
  `wallets` tinyint(3) UNSIGNED DEFAULT NULL,
  `submit_token` varchar(191) DEFAULT NULL,
  `blocked` tinyint(3) UNSIGNED DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `demo_balance` double DEFAULT NULL,
  `oauth` varchar(191) DEFAULT NULL,
  `sponsor` varchar(191) DEFAULT NULL,
  `nickname` tinyint(3) UNSIGNED DEFAULT NULL,
  `is_blocked` tinyint(3) UNSIGNED DEFAULT NULL,
  `tokens` tinyint(3) UNSIGNED DEFAULT NULL,
  `frozen_balance` tinyint(3) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `usersettings`
--

CREATE TABLE `usersettings` (
  `id` int(11) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `order_notification` tinyint(3) UNSIGNED DEFAULT NULL,
  `audio_notification` tinyint(3) UNSIGNED DEFAULT NULL,
  `mask_balance` tinyint(3) UNSIGNED DEFAULT NULL,
  `leaderboard_visibility` tinyint(3) UNSIGNED DEFAULT NULL,
  `contact_platform` varchar(191) DEFAULT NULL,
  `contact_info` varchar(191) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wallets`
--

CREATE TABLE `wallets` (
  `id` int(11) UNSIGNED NOT NULL,
  `user` tinyint(3) UNSIGNED DEFAULT NULL,
  `currency` varchar(191) DEFAULT NULL,
  `address` varchar(191) DEFAULT NULL,
  `dest_tag` varchar(191) DEFAULT NULL,
  `balance` double NOT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `webhooklog`
--

CREATE TABLE `webhooklog` (
  `id` int(11) UNSIGNED NOT NULL,
  `ip` varchar(191) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `json` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `activitylog`
--
ALTER TABLE `activitylog`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `aplications`
--
ALTER TABLE `aplications`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `cryptoprice`
--
ALTER TABLE `cryptoprice`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `log`
--
ALTER TABLE `log`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `trades`
--
ALTER TABLE `trades`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `tradingpairs`
--
ALTER TABLE `tradingpairs`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `usersettings`
--
ALTER TABLE `usersettings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `index_foreignkey_usersettings_user` (`user_id`);

--
-- Индексы таблицы `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `webhooklog`
--
ALTER TABLE `webhooklog`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `activitylog`
--
ALTER TABLE `activitylog`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `aplications`
--
ALTER TABLE `aplications`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `cryptoprice`
--
ALTER TABLE `cryptoprice`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `log`
--
ALTER TABLE `log`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `trades`
--
ALTER TABLE `trades`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `tradingpairs`
--
ALTER TABLE `tradingpairs`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `usersettings`
--
ALTER TABLE `usersettings`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wallets`
--
ALTER TABLE `wallets`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `webhooklog`
--
ALTER TABLE `webhooklog`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
