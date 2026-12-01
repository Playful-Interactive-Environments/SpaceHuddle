-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Erstellungszeit: 23. Apr 2025 um 14:24
-- Server-Version: 10.4.32-MariaDB
-- PHP-Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Datenbank: `spacehuddle`
--
CREATE DATABASE IF NOT EXISTS `spacehuddle` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `spacehuddle`;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `answer`
--

CREATE TABLE IF NOT EXISTS `answer` (
                          `id` char(36) NOT NULL,
                          `question_id` char(36) NOT NULL,
                          `title` varchar(500) NOT NULL,
                          `media_id` char(36) DEFAULT NULL,
                          `is_correct` tinyint(1) NOT NULL DEFAULT 0,
                          `order` int(11) DEFAULT NULL,
                          `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `chat`
--

CREATE TABLE IF NOT EXISTS `chat` (
                        `id` char(36) NOT NULL,
                        `session_id` char(36) NOT NULL,
                        `participant_id` char(36) NULL DEFAULT NULL,
                        `target_participant_id` char(36) NULL DEFAULT NULL,
                        `room_id` char(36) NULL DEFAULT NULL,
                        `is_public` tinyint(1) NOT NULL DEFAULT 0,
                        `text` text NOT NULL,
                        `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `choice_answer`
--

CREATE TABLE IF NOT EXISTS `choice_answer` (
                                 `choice_id` char(36) NOT NULL,
                                 `answer_id` char(36) NOT NULL,
                                 `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `choice_question`
--

CREATE TABLE IF NOT EXISTS `choice_question` (
                                   `id` char(36) NOT NULL,
                                   `participant_id` char(36) NOT NULL,
                                   `question_id` char(36) NOT NULL,
                                   `value` text NOT NULL,
                                   `hints` int(11) NOT NULL DEFAULT 0,
                                   `is_correct` tinyint(1) NULL DEFAULT NULL,
                                   `points` int(11) NOT NULL DEFAULT 0,
                                   `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `clone_helper`
--

CREATE TABLE IF NOT EXISTS `clone_helper` (
                                `batch_id` char(36) NOT NULL,
                                `target_id` char(36) NOT NULL,
                                `source_id` char(36) NOT NULL,
                                `table_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `idea_tag`
--

CREATE TABLE IF NOT EXISTS `idea_tag` (
                                        `id` char(36) NOT NULL,
                                        `idea_id` char(36) NOT NULL,
                                        `participant_id` char(36) NOT NULL,
                                        `type` varchar(255) NOT NULL,
                                        `name` varchar(255) NOT NULL,
                                        `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `folder`
--

CREATE TABLE IF NOT EXISTS `folder` (
                          `id` char(36) NOT NULL,
                          `user_id` char(36) NOT NULL,
                          `parent_id` char(36) NULL DEFAULT NULL,
                          `name` varchar(255) NOT NULL,
                          `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `folder_session`
--

CREATE TABLE IF NOT EXISTS `folder_session` (
                                        `folder_id` char(36) NOT NULL,
                                        `session_id` char(36) NOT NULL,
                                        `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `hierarchy`
--

CREATE TABLE IF NOT EXISTS `hierarchy` (
                             `category_idea_id` char(36) NOT NULL,
                             `sub_idea_id` char(36) NOT NULL,
                             `order` int(11) NOT NULL DEFAULT 0,
                             `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `idea`
--

CREATE TABLE IF NOT EXISTS `idea` (
                        `id` char(36) NOT NULL,
                        `task_id` char(36) NOT NULL,
                        `participant_id` char(36) DEFAULT NULL,
                        `reference_id` char(36) DEFAULT NULL,
                        `state` varchar(255) NOT NULL,
                        `keywords` varchar(255) NOT NULL,
                        `description` text DEFAULT NULL,
                        `color` varchar(50) NULL DEFAULT NULL,
                        `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
                        `order` int(11) NOT NULL DEFAULT 0,
                        `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `idea_media`
--

CREATE TABLE IF NOT EXISTS `idea_media` (
                              `idea_id` char(36) NOT NULL,
                              `media_id` char(36) NOT NULL,
                              `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `idea_selection`
--

CREATE TABLE IF NOT EXISTS `idea_selection` (
                                  `task_id` char(36) NOT NULL,
                                  `idea_id` char(36) NOT NULL,
                                  `order` int(11) NOT NULL DEFAULT 0,
                                  `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `level`
--

CREATE TABLE IF NOT EXISTS `level` (
                         `id` char(36) NOT NULL,
                         `task_id` char(36) NOT NULL,
                         `participant_id` char(36) DEFAULT NULL,
                         `name` varchar(255) NOT NULL,
                         `description` text DEFAULT NULL,
                         `is_active` tinyint(1) NOT NULL DEFAULT 0,
                         `order` int(11) NOT NULL DEFAULT 0,
                         `parameter` longtext NOT NULL,
                         `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `level_result`
--

CREATE TABLE IF NOT EXISTS `level_result` (
                                `level_id` char(36) NOT NULL,
                                `participant_id` char(36) NOT NULL,
                                `count` int(11) NOT NULL DEFAULT 1,
                                `stars` tinyint(4) NOT NULL,
                                `points` int(11) NOT NULL,
                                `has_won` tinyint(1) NULL DEFAULT NULL,
                                `playtime` int(11) NOT NULL DEFAULT 0,
                                `parameter` longtext NOT NULL,
                                `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `level_trace`
--

CREATE TABLE IF NOT EXISTS `level_trace` (
                               `level_id` char(36) NOT NULL,
                               `participant_id` char(36) NOT NULL,
                               `run` int(11) NOT NULL DEFAULT 0,
                               `stars` tinyint(4) NOT NULL DEFAULT 0,
                               `points` int(11) NOT NULL DEFAULT 0,
                               `playtime` int(11) NOT NULL DEFAULT 0,
                               `has_won` tinyint(1) NULL DEFAULT NULL,
                               `parameter` longtext NOT NULL,
                               `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `media`
--

CREATE TABLE IF NOT EXISTS `media` (
                         `id` char(36) NOT NULL,
                         `type` varchar(255) NOT NULL,
                         `url` varchar(1000) NOT NULL,
                         `data` longblob NOT NULL,
                         `name` varchar(255) DEFAULT NULL,
                         `description` text DEFAULT NULL,
                         `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `module`
--

CREATE TABLE IF NOT EXISTS `module` (
                          `id` char(36) NOT NULL,
                          `task_id` char(36) NOT NULL,
                          `name` varchar(255) NOT NULL,
                          `order` int(11) NOT NULL,
                          `is_main` tinyint(1) NOT NULL DEFAULT 1,
                          `sync_public_participant` tinyint(1) DEFAULT NULL,
                          `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
                          `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `participant`
--

CREATE TABLE IF NOT EXISTS `participant` (
                               `id` char(36) NOT NULL,
                               `session_id` char(36) NOT NULL,
                               `browser_key` varchar(255) NOT NULL,
                               `color` varchar(255) DEFAULT NULL,
                               `symbol` varchar(255) DEFAULT NULL,
                               `language` char(2) DEFAULT NULL,
                               `nickname` varchar(255) DEFAULT NULL,
                               `media_id` char(36) DEFAULT NULL,
                               `points_earned` int(11) NOT NULL DEFAULT 0,
                               `points_spent` int(11) NOT NULL DEFAULT 0,
                               `ip_hash` varchar(255) NOT NULL,
                               `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `question`
--

CREATE TABLE IF NOT EXISTS `question` (
                            `id` char(36) NOT NULL,
                            `task_id` char(36) NOT NULL,
                            `title` varchar(1000) NOT NULL,
                            `description` text DEFAULT NULL,
                            `hint` text DEFAULT NULL,
                            `explanation` text DEFAULT NULL,
                            `media_id` char(36) DEFAULT NULL,
                            `answer_type` varchar(255) NOT NULL,
                            `has_correct_answer` tinyint(1) NOT NULL DEFAULT 0,
                            `correct_answer` text DEFAULT NULL,
                            `dependence_question_id` char(36) DEFAULT NULL,
                            `dependence_answer` text DEFAULT NULL,
                            `min_value` int(11) DEFAULT NULL,
                            `max_value` int(11) DEFAULT NULL,
                            `points` int(11) DEFAULT NULL,
                            `order` int(11) DEFAULT NULL,
                            `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `room`
--

CREATE TABLE IF NOT EXISTS `room` (
                        `id` char(36) NOT NULL,
                        `session_id` char(36) NOT NULL,
                        `name` varchar(255) NOT NULL,
                        `description` text DEFAULT NULL,
                        `is_public` tinyint(1) NOT NULL DEFAULT 1,
                        `is_private` tinyint(1) NOT NULL DEFAULT 0,
                        `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
                        `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `room_member`
--

CREATE TABLE IF NOT EXISTS `room_member` (
                               `room_id` char(36) NOT NULL,
                               `participant_id` char(36) NOT NULL,
                               `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `room_task`
--

CREATE TABLE IF NOT EXISTS `room_task` (
                             `room_id` char(36) NOT NULL,
                             `task_id` char(36) NOT NULL,
                             `order` int(11) NOT NULL DEFAULT 0,
                             `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `session`
--

CREATE TABLE IF NOT EXISTS `session` (
                           `id` char(36) NOT NULL,
                           `title` varchar(255) NOT NULL,
                           `description` text DEFAULT NULL,
                           `theme` varchar(255) DEFAULT NULL,
                           `connection_key` varchar(255) NOT NULL,
                           `public_screen_task_id` char(36) DEFAULT NULL,
                           `max_participants` int(11) DEFAULT NULL,
                           `topic_activation` varchar(255) DEFAULT NULL,
                           `visibility` varchar(10) NOT NULL DEFAULT 'private',
                           `allow_anonymous` tinyint(1) DEFAULT 0,
                           `calculate_points` tinyint(1) NOT NULL DEFAULT 0,
                           `start_points` int(11) NOT NULL DEFAULT 0,
                           `allow_participant_customization` tinyint(1) NOT NULL DEFAULT 0,
                           `expiration_date` date DEFAULT NULL,
                           `creation_date` date NOT NULL DEFAULT current_timestamp(),
                           `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `session_role`
--

CREATE TABLE IF NOT EXISTS `session_role` (
                                `session_id` char(36) NOT NULL,
                                `user_id` char(36) NOT NULL,
                                `participant_id` char(36) NOT NULL,
                                `role` varchar(255) NOT NULL,
                                `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `session_tag`
--

CREATE TABLE IF NOT EXISTS `session_tag` (
                       `session_id` char(36) NOT NULL,
                       `name` varchar(255) NOT NULL,
                       `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `task`
--

CREATE TABLE IF NOT EXISTS `task` (
                        `id` char(36) NOT NULL,
                        `topic_id` char(36) NOT NULL,
                        `task_type` varchar(255) NOT NULL,
                        `name` varchar(255) DEFAULT NULL,
                        `description` text DEFAULT NULL,
                        `keywords` varchar(50) DEFAULT NULL,
                        `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
                        `order` int(11) NOT NULL DEFAULT 0,
                        `is_active` tinyint(1) NOT NULL DEFAULT 1,
                        `dependence_start` int(11) NOT NULL DEFAULT 0,
                        `dependence_duration` int(11) NOT NULL DEFAULT 1,
                        `expiration_time` datetime DEFAULT NULL,
                        `active_user_id` char(36) DEFAULT NULL,
                        `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `task_input`
--

CREATE TABLE IF NOT EXISTS `task_input` (
                              `id` char(36) NOT NULL,
                              `task_id` char(36) NOT NULL,
                              `input_task_id` char(36) NOT NULL,
                              `input_idea_id` char(36) DEFAULT NULL,
                              `max_count` int(11) DEFAULT NULL,
                              `filter` text DEFAULT NULL,
                              `order` varchar(255) DEFAULT NULL,
                              `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `task_state`
--

CREATE TABLE IF NOT EXISTS `task_state` (
                              `task_id` char(36) NOT NULL,
                              `participant_id` char(36) NOT NULL,
                              `call_count` int(11) NOT NULL DEFAULT 1,
                              `result_count` int(11) NOT NULL DEFAULT 0,
                              `stars` tinyint(4) NOT NULL DEFAULT 0,
                              `points` int(11) NOT NULL DEFAULT 0,
                              `is_finished` TINYINT(1) NOT NULL DEFAULT '0',
                              `has_won` TINYINT(1) NULL DEFAULT NULL,
                              `parameter` longtext DEFAULT NULL,
                              `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `topic`
--

CREATE TABLE IF NOT EXISTS `topic` (
                         `id` char(36) NOT NULL,
                         `session_id` char(36) NOT NULL,
                         `title` varchar(255) NOT NULL,
                         `description` text DEFAULT NULL,
                         `order` int(11) NOT NULL DEFAULT 0,
                         `is_active` tinyint(1) NOT NULL DEFAULT 1,
                         `active_task_id` char(36) DEFAULT NULL,
                         `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `tutorial`
--

CREATE TABLE IF NOT EXISTS `tutorial` (
                            `user_id` char(36) NOT NULL,
                            `step` varchar(255) NOT NULL,
                            `type` varchar(255) NOT NULL,
                            `order` int(11) NOT NULL DEFAULT 0,
                            `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `tutorial_participant`
--

CREATE TABLE IF NOT EXISTS `tutorial_participant` (
                                        `participant_id` char(36) NOT NULL,
                                        `step` varchar(255) NOT NULL,
                                        `type` varchar(255) NOT NULL,
                                        `order` int(11) NOT NULL DEFAULT 0,
                                        `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `user`
--

CREATE TABLE IF NOT EXISTS `user` (
                        `id` char(36) NOT NULL,
                        `username` varchar(255) NOT NULL,
                        `password` varchar(255) NOT NULL,
                        `role` varchar(10) NOT NULL DEFAULT 'user',
                        `confirmed` tinyint(1) DEFAULT 0,
                        `language` char(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
                        `invited` tinyint(1) NOT NULL DEFAULT 0,
                        `creation_date` datetime NOT NULL DEFAULT current_timestamp(),
                        `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `vote`
--

CREATE TABLE IF NOT EXISTS `vote` (
                        `id` char(36) NOT NULL,
                        `task_id` char(36) NOT NULL,
                        `idea_id` char(36) NOT NULL,
                        `participant_id` char(36) NOT NULL,
                        `rating` int(11) NOT NULL,
                        `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
                        `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indizes der exportierten Tabellen
--

--
-- Indizes für die Tabelle `answer`
--
ALTER TABLE `answer`
    ADD PRIMARY KEY (`id`),
    ADD KEY `answer_ibfk_question` (`question_id`),
    ADD KEY `answer_ibfk_media` (`media_id`);

--
-- Indizes für die Tabelle `chat`
--
ALTER TABLE `chat`
    ADD PRIMARY KEY (`id`),
    ADD KEY `chat_ibfk_session` (`session_id`),
    ADD KEY `chat_ibfk_room` (`room_id`),
    ADD KEY `chat_ibfk_participant` (`participant_id`),
    ADD KEY `chat_ibfk_target_participant` (`target_participant_id`);

--
-- Indizes für die Tabelle `choice_answer`
--
ALTER TABLE `choice_answer`
    ADD PRIMARY KEY (`choice_id`,`answer_id`),
    ADD KEY `choice_answer_ibfk_answer` (`answer_id`);

--
-- Indizes für die Tabelle `choice_question`
--
ALTER TABLE `choice_question`
    ADD PRIMARY KEY (`id`),
    ADD KEY `choice_question_ibfk_participant` (`participant_id`),
    ADD KEY `choice_question_ibfk_question` (`question_id`);

--
-- Indizes für die Tabelle `clone_helper`
--
ALTER TABLE `clone_helper`
    ADD PRIMARY KEY (`target_id`);

--
-- Indizes für die Tabelle `folder`
--
ALTER TABLE `folder`
    ADD PRIMARY KEY (`id`),
    ADD KEY `folder_ibfk_user` (`user_id`),
    ADD KEY `folder_ibfk_parent` (`parent_id`);

--
-- Indizes für die Tabelle `folder_session`
--
ALTER TABLE `folder_session`
    ADD PRIMARY KEY (`folder_id`,`session_id`),
    ADD KEY `folder_session_ibfk_folder` (`folder_id`),
    ADD KEY `folder_session_ibfk_session` (`session_id`);

--
-- Indizes für die Tabelle `hierarchy`
--
ALTER TABLE `hierarchy`
    ADD PRIMARY KEY (`category_idea_id`,`sub_idea_id`),
    ADD KEY `hierarchy_ibfk_sub_idea` (`sub_idea_id`);

--
-- Indizes für die Tabelle `idea`
--
ALTER TABLE `idea`
    ADD PRIMARY KEY (`id`),
    ADD KEY `idea_ibfk_task` (`task_id`),
    ADD KEY `idea_ibfk_participant` (`participant_id`),
    ADD KEY `idea_ibfk_reference` (`reference_id`);

--
-- Indizes für die Tabelle `idea_media`
--
ALTER TABLE `idea_media`
    ADD PRIMARY KEY (`idea_id`,`media_id`),
    ADD KEY `idea_media_ibfk_media` (`media_id`);

--
-- Indizes für die Tabelle `idea_selection`
--
ALTER TABLE `idea_selection`
    ADD PRIMARY KEY (`task_id`,`idea_id`),
    ADD KEY `idea_selection_ibfk_idea` (`idea_id`);

--
-- Indizes für die Tabelle `level`
--
ALTER TABLE `level`
    ADD PRIMARY KEY (`id`),
    ADD KEY `level_ibfk_task` (`task_id`),
    ADD KEY `level_ibfk_participant` (`participant_id`);

--
-- Indizes für die Tabelle `level_result`
--
ALTER TABLE `level_result`
    ADD PRIMARY KEY (`level_id`,`participant_id`),
    ADD KEY `play_test_ibfk_participant` (`participant_id`);

--
-- Indizes für die Tabelle `level_trace`
--
ALTER TABLE `level_trace`
    ADD PRIMARY KEY (`level_id`,`participant_id`,`run`),
    ADD KEY `level_trace_ibfk_participant` (`participant_id`);

--
-- Indizes für die Tabelle `media`
--
ALTER TABLE `media`
    ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `module`
--
ALTER TABLE `module`
    ADD PRIMARY KEY (`id`),
    ADD KEY `module_ibfk_task` (`task_id`);

--
-- Indizes für die Tabelle `participant`
--
ALTER TABLE `participant`
    ADD PRIMARY KEY (`id`),
    ADD UNIQUE KEY `browser_key` (`browser_key`),
    ADD UNIQUE KEY `session_id+ip_hash` (`session_id`,`ip_hash`) USING BTREE,
    ADD KEY `participant_ibfk_media` (`media_id`);

--
-- Indizes für die Tabelle `question`
--
ALTER TABLE `question`
    ADD PRIMARY KEY (`id`),
    ADD KEY `question_ibfk_task` (`task_id`),
    ADD KEY `question_ibfk_dependence` (`dependence_question_id`),
    ADD KEY `question_ibfk_media` (`media_id`);

--
-- Indizes für die Tabelle `room`
--
ALTER TABLE `room`
    ADD PRIMARY KEY (`id`),
    ADD KEY `room_ibfk_session` (`session_id`);

--
-- Indizes für die Tabelle `room_member`
--
ALTER TABLE `room_member`
    ADD PRIMARY KEY (`room_id`,`participant_id`),
    ADD KEY `room_task_ibfk_room` (`room_id`),
    ADD KEY `room_member_ibfk_participant` (`participant_id`);

--
-- Indizes für die Tabelle `room_task`
--
ALTER TABLE `room_task`
    ADD PRIMARY KEY (`room_id`,`task_id`),
    ADD KEY `room_task_ibfk_room` (`room_id`),
    ADD KEY `room_task_ibfk_task` (`task_id`);

--
-- Indizes für die Tabelle `session`
--
ALTER TABLE `session`
    ADD PRIMARY KEY (`id`),
    ADD UNIQUE KEY `connection_key` (`connection_key`),
    ADD KEY `session_ibfk_public_screen` (`public_screen_task_id`);

--
-- Indizes für die Tabelle `session_role`
--
ALTER TABLE `session_role`
    ADD PRIMARY KEY (`session_id`,`user_id`),
    ADD KEY `user_id` (`user_id`),
    ADD KEY `session_role_ibfk_participant` (`participant_id`);

--
-- Indizes für die Tabelle `idea_tag`
--
ALTER TABLE `idea_tag`
    ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `session_tag`
--
ALTER TABLE `session_tag`
    ADD PRIMARY KEY (`session_id`,`name`);

--
-- Indizes für die Tabelle `task`
--
ALTER TABLE `task`
    ADD PRIMARY KEY (`id`),
    ADD KEY `task_ibfk_topic` (`topic_id`),
    ADD KEY `task_ibfk_user` (`active_user_id`);

--
-- Indizes für die Tabelle `task_input`
--
ALTER TABLE `task_input`
    ADD PRIMARY KEY (`id`),
    ADD KEY `task_input_ibfk_task` (`task_id`),
    ADD KEY `task_input_ibfk_input_task` (`input_task_id`),
    ADD KEY `task_input_ibfk_input_idea` (`input_idea_id`);

--
-- Indizes für die Tabelle `task_state`
--
ALTER TABLE `task_state`
    ADD PRIMARY KEY (`task_id`,`participant_id`),
    ADD KEY `task_state_ibfk_participant` (`participant_id`);

--
-- Indizes für die Tabelle `topic`
--
ALTER TABLE `topic`
    ADD PRIMARY KEY (`id`),
    ADD KEY `topic_ibfk_session` (`session_id`),
    ADD KEY `topic_ibfk_active_task` (`active_task_id`);

--
-- Indizes für die Tabelle `tutorial`
--
ALTER TABLE `tutorial`
    ADD PRIMARY KEY (`user_id`,`step`,`type`);

--
-- Indizes für die Tabelle `tutorial_participant`
--
ALTER TABLE `tutorial_participant`
    ADD PRIMARY KEY (`participant_id`,`step`,`type`);

--
-- Indizes für die Tabelle `user`
--
ALTER TABLE `user`
    ADD PRIMARY KEY (`id`),
    ADD UNIQUE KEY `username` (`username`);

--
-- Indizes für die Tabelle `vote`
--
ALTER TABLE `vote`
    ADD PRIMARY KEY (`id`),
    ADD KEY `vote_ibfk_task` (`task_id`),
    ADD KEY `vote_ibfk_participant` (`participant_id`),
    ADD KEY `vote_ibfk_idea` (`idea_id`);

--
-- Constraints der exportierten Tabellen
--

--
-- Constraints der Tabelle `answer`
--
ALTER TABLE `answer`
    ADD CONSTRAINT `answer_ibfk_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`),
    ADD CONSTRAINT `answer_ibfk_question` FOREIGN KEY (`question_id`) REFERENCES `question` (`id`);

--
-- Constraints der Tabelle `chat`
--
ALTER TABLE `chat`
    ADD CONSTRAINT `chat_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`),
    ADD CONSTRAINT `chat_ibfk_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`id`),
    ADD CONSTRAINT `chat_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`),
    ADD CONSTRAINT `chat_ibfk_target_participant` FOREIGN KEY (`target_participant_id`) REFERENCES `participant` (`id`);

--
-- Constraints der Tabelle `choice_answer`
--
ALTER TABLE `choice_answer`
    ADD CONSTRAINT `choice_answer_ibfk_answer` FOREIGN KEY (`answer_id`) REFERENCES `answer` (`id`),
    ADD CONSTRAINT `choice_answer_ibfk_question` FOREIGN KEY (`choice_id`) REFERENCES `choice_question` (`id`);

--
-- Constraints der Tabelle `choice_question`
--
ALTER TABLE `choice_question`
    ADD CONSTRAINT `choice_question_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`),
    ADD CONSTRAINT `choice_question_ibfk_question` FOREIGN KEY (`question_id`) REFERENCES `question` (`id`);

--
-- Constraints der Tabelle `folder`
--
ALTER TABLE `folder`
    ADD CONSTRAINT `folder_ibfk_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`),
    ADD CONSTRAINT `folder_ibfk_parent` FOREIGN KEY (`parent_id`) REFERENCES `folder` (`id`);

--
-- Constraints der Tabelle `folder_session`
--
ALTER TABLE `folder_session`
    ADD CONSTRAINT `folder_session_ibfk_folder` FOREIGN KEY (`folder_id`) REFERENCES `folder` (`id`),
    ADD CONSTRAINT `folder_session_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`);

--
-- Constraints der Tabelle `hierarchy`
--
ALTER TABLE `hierarchy`
    ADD CONSTRAINT `hierarchy_ibfk_category_idea` FOREIGN KEY (`category_idea_id`) REFERENCES `idea` (`id`),
    ADD CONSTRAINT `hierarchy_ibfk_sub_idea` FOREIGN KEY (`sub_idea_id`) REFERENCES `idea` (`id`);

--
-- Constraints der Tabelle `idea`
--
ALTER TABLE `idea`
    ADD CONSTRAINT `idea_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`),
    ADD CONSTRAINT `idea_ibfk_reference` FOREIGN KEY (`reference_id`) REFERENCES `idea` (`id`),
    ADD CONSTRAINT `idea_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`);

--
-- Constraints der Tabelle `idea_media`
--
ALTER TABLE `idea_media`
    ADD CONSTRAINT `idea_media_ibfk_idea` FOREIGN KEY (`idea_id`) REFERENCES `idea` (`id`),
    ADD CONSTRAINT `idea_media_ibfk_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`);

--
-- Constraints der Tabelle `idea_selection`
--
ALTER TABLE `idea_selection`
    ADD CONSTRAINT `idea_selection_ibfk_idea` FOREIGN KEY (`idea_id`) REFERENCES `idea` (`id`),
    ADD CONSTRAINT `idea_selection_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`);

--
-- Constraints der Tabelle `level`
--
ALTER TABLE `level`
    ADD CONSTRAINT `level_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`),
    ADD CONSTRAINT `level_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`);

--
-- Constraints der Tabelle `level_result`
--
ALTER TABLE `level_result`
    ADD CONSTRAINT `level_result_ibfk_level` FOREIGN KEY (`level_id`) REFERENCES `level` (`id`),
    ADD CONSTRAINT `level_result_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`);

--
-- Constraints der Tabelle `level_trace`
--
ALTER TABLE `level_trace`
    ADD CONSTRAINT `level_trace_ibfk_level` FOREIGN KEY (`level_id`) REFERENCES `level` (`id`),
    ADD CONSTRAINT `level_trace_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`);

--
-- Constraints der Tabelle `module`
--
ALTER TABLE `module`
    ADD CONSTRAINT `module_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`);

--
-- Constraints der Tabelle `participant`
--
ALTER TABLE `participant`
    ADD CONSTRAINT `participant_ibfk_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`),
    ADD CONSTRAINT `participant_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`);

--
-- Constraints der Tabelle `question`
--
ALTER TABLE `question`
    ADD CONSTRAINT `question_ibfk_dependence` FOREIGN KEY (`dependence_question_id`) REFERENCES `question` (`id`),
    ADD CONSTRAINT `question_ibfk_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`),
    ADD CONSTRAINT `question_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`);

--
-- Constraints der Tabelle `room`
--
ALTER TABLE `room`
    ADD CONSTRAINT `room_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`);

--
-- Constraints der Tabelle `room_member`
--
ALTER TABLE `room_member`
    ADD CONSTRAINT `room_member_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`),
    ADD CONSTRAINT `room_member_ibfk_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`id`);

--
-- Constraints der Tabelle `room_task`
--
ALTER TABLE `room_task`
    ADD CONSTRAINT `room_task_ibfk_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`id`),
    ADD CONSTRAINT `room_task_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`);

--
-- Constraints der Tabelle `session`
--
ALTER TABLE `session`
    ADD CONSTRAINT `session_ibfk_public_screen` FOREIGN KEY (`public_screen_task_id`) REFERENCES `task` (`id`);

--
-- Constraints der Tabelle `session_role`
--
ALTER TABLE `session_role`
    ADD CONSTRAINT `session_role_ibfk_role` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`),
    ADD CONSTRAINT `session_role_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`),
    ADD CONSTRAINT `session_role_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`);

--
-- Constraints der Tabelle `idea_tag`
--
ALTER TABLE `idea_tag`
    ADD CONSTRAINT `idea_tag_ibfk_idea` FOREIGN KEY(`idea_id`) REFERENCES `idea` (`id`),
    ADD CONSTRAINT `idea_tag_ibfk_participant` FOREIGN KEY(`participant_id`) REFERENCES `participant` (`id`);

--
-- Constraints der Tabelle `session_tag`
--
ALTER TABLE `session_tag`
    ADD CONSTRAINT `session_tag_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`);

--
-- Constraints der Tabelle `task`
--
ALTER TABLE `task`
    ADD CONSTRAINT `task_ibfk_topic` FOREIGN KEY (`topic_id`) REFERENCES `topic` (`id`),
    ADD CONSTRAINT `task_ibfk_user` FOREIGN KEY (`active_user_id`) REFERENCES `user` (`id`);

--
-- Constraints der Tabelle `task_input`
--
ALTER TABLE `task_input`
    ADD CONSTRAINT `task_input_ibfk_input_idea` FOREIGN KEY (`input_idea_id`) REFERENCES `idea` (`id`),
    ADD CONSTRAINT `task_input_ibfk_input_task` FOREIGN KEY (`input_task_id`) REFERENCES `task` (`id`),
    ADD CONSTRAINT `task_input_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`);

--
-- Constraints der Tabelle `task_state`
--
ALTER TABLE `task_state`
    ADD CONSTRAINT `task_state_ibfk_module` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`),
    ADD CONSTRAINT `task_state_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`);

--
-- Constraints der Tabelle `topic`
--
ALTER TABLE `topic`
    ADD CONSTRAINT `topic_ibfk_active_task` FOREIGN KEY (`active_task_id`) REFERENCES `task` (`id`),
    ADD CONSTRAINT `topic_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`);

--
-- Constraints der Tabelle `tutorial`
--
ALTER TABLE `tutorial`
    ADD CONSTRAINT `tutorial_ibfk_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`);

--
-- Constraints der Tabelle `tutorial_participant`
--
ALTER TABLE `tutorial_participant`
    ADD CONSTRAINT `tutorial_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`);

--
-- Constraints der Tabelle `vote`
--
ALTER TABLE `vote`
    ADD CONSTRAINT `vote_ibfk_idea` FOREIGN KEY (`idea_id`) REFERENCES `idea` (`id`),
    ADD CONSTRAINT `vote_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`),
    ADD CONSTRAINT `vote_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`);

-- --------------------------------------------------------

--
-- Struktur des Views `session_permission`
--

CREATE OR REPLACE VIEW session_permission (
   user_id,
   user_type,
   session_id,
   role
) AS SELECT
     user_id,
     'USER' COLLATE utf8mb4_unicode_ci AS user_type,
     session_id,
     role
 FROM session_role
 UNION ALL
 SELECT
     id as user_id,
     'PARTICIPANT' COLLATE utf8mb4_unicode_ci AS user_type,
     session_id,
     'PARTICIPANT' COLLATE utf8mb4_unicode_ci AS role
 from participant;

CREATE OR REPLACE VIEW vote_result(
    task_id,
    idea_id,
    sum_rating,
    avg_rating,
    count_participant
) AS SELECT
    vote.task_id,
    vote.idea_id,
    SUM(vote.rating) AS sum_rating,
    AVG(vote.rating) AS avg_rating,
    COUNT(distinct vote.participant_id) AS count_participant
FROM
    vote
GROUP BY
    vote.idea_id,
    vote.task_id
ORDER BY
    vote.task_id,
    sum_rating
DESC;

CREATE OR REPLACE VIEW task_input_type (task_id, type, input_task_id, input_idea_id, max_count, filter, `order`) AS
SELECT
    task_input.task_id,
    CASE
        WHEN task_input.input_idea_id IS NOT NULL THEN 'HIERARCHY'
        WHEN task.task_type = 'SELECTION' THEN 'SELECTION'
        WHEN task.task_type = 'VOTING' THEN 'VOTE'
        ELSE 'TASK'
        END AS type,
    task_input.input_task_id,
    task_input.input_idea_id,
    task_input.max_count,
    task_input.filter,
    task_input.order
FROM task_input
         LEFT JOIN task ON task.id = task_input.input_task_id;

CREATE OR REPLACE VIEW selection_view (type, id, task_id, topic_id, name, detail_type, modules, timestamp) AS
SELECT
    'SELECTION' COLLATE utf8mb4_unicode_ci AS type,
    id,
    id as task_id,
    topic_id,
    name,
    task_type COLLATE utf8mb4_unicode_ci AS detail_type,
    ( SELECT GROUP_CONCAT(module.name)
      FROM module
      WHERE module.task_id = task.id
    ) AS modules,
    timestamp
FROM
    task
WHERE
    task_type = 'SELECTION'
UNION ALL
SELECT
    'TASK' COLLATE utf8mb4_unicode_ci AS type,
    id,
    id as task_id,
    topic_id,
    name,
    task_type COLLATE utf8mb4_unicode_ci AS detail_type,
    ( SELECT GROUP_CONCAT(module.name)
      FROM module
      WHERE module.task_id = task.id
    ) AS modules,
    timestamp
FROM
    task
WHERE
    task_type IN ('BRAINSTORMING', 'CATEGORISATION', 'INFORMATION')
UNION ALL
SELECT
    'VOTE' COLLATE utf8mb4_unicode_ci AS type,
    id,
    id as task_id,
    topic_id,
    name,
    task_type COLLATE utf8mb4_unicode_ci AS detail_type,
    ( SELECT GROUP_CONCAT(module.name)
      FROM module
      WHERE module.task_id = task.id
    ) AS modules,
    timestamp
FROM
    task
WHERE
    task.task_type = 'VOTING'
UNION ALL
SELECT
    'HIERARCHY' COLLATE utf8mb4_unicode_ci AS type,
    idea.id,
    idea.task_id,
    task.topic_id,
    idea.keywords AS name,
    task.task_type COLLATE utf8mb4_unicode_ci AS detail_type,
    '' COLLATE utf8mb4_unicode_ci AS modules,
    idea.timestamp
FROM
    idea
INNER JOIN task ON
    task.id = idea.task_id
WHERE
    EXISTS(
        SELECT
            1
        FROM
            hierarchy
        WHERE
            hierarchy.category_idea_id = idea.id
    );

CREATE OR REPLACE VIEW selection_view_idea_selection (parent_id, idea_id, `order`) AS
SELECT
    task_id AS type_id,
    idea_id,
    `order`
FROM
    idea_selection;

CREATE OR REPLACE VIEW selection_view_idea_task (parent_id, idea_id, `order`) AS
SELECT
    task_id AS type_id,
    id AS idea_id,
    `order`
FROM
    idea;

CREATE OR REPLACE VIEW selection_view_idea_vote (parent_id, idea_id, `order`) AS
SELECT
    task_id AS type_id,
    idea_id,
    sum_rating
FROM
    vote_result;

CREATE OR REPLACE VIEW selection_view_idea_hierarchy (parent_id, idea_id, `order`) AS
SELECT
    category_idea_id AS type_id,
    sub_idea_id AS idea_id,
    `order`
FROM
    hierarchy;

CREATE OR REPLACE VIEW selection_view_idea (type, parent_id, idea_id, `order`) AS
SELECT
    'SELECTION' COLLATE utf8mb4_unicode_ci AS type,
    parent_id,
    idea_id,
    `order`
FROM
    selection_view_idea_selection
UNION ALL
SELECT
    'TASK' COLLATE utf8mb4_unicode_ci AS type,
    parent_id,
    idea_id,
    `order`
FROM
    selection_view_idea_task
UNION ALL
SELECT
    'VOTE' COLLATE utf8mb4_unicode_ci AS type,
    parent_id,
    idea_id,
    `order`
FROM
    selection_view_idea_vote
UNION ALL
SELECT
    'HIERARCHY' COLLATE utf8mb4_unicode_ci AS type,
    parent_id,
    idea_id,
    `order`
FROM
    selection_view_idea_hierarchy;

CREATE OR REPLACE VIEW synchro_task (id) AS
SELECT
    task.id
FROM
    task
WHERE
    (
        EXISTS(
            SELECT
                1
            FROM
                module
            WHERE
                module.task_id = task.id AND module.sync_public_participant
        )
    );

CREATE OR REPLACE VIEW participant_task (id) AS
SELECT
    task.id
FROM
    task
INNER JOIN topic ON topic.id = task.topic_id
INNER JOIN session ON session.id = topic.session_id
WHERE
    (
        session.public_screen_task_id = task.id
        AND EXISTS(
            SELECT
                1
            FROM
                module
            WHERE
                module.task_id = task.id AND module.sync_public_participant
        )
    ) OR (
        task.is_active = 1
        AND (task.expiration_time IS NULL OR task.expiration_time >= CURRENT_TIMESTAMP())
        AND NOT EXISTS(
            SELECT
                1
            FROM
                module
            WHERE
                module.task_id = task.id AND module.sync_public_participant
        )
    );

CREATE OR REPLACE VIEW participant_topic (id, participant_id) AS
SELECT
    topic.id,
    participant.id as participant_id
FROM
    topic
        INNER JOIN session ON session.id = topic.session_id
        INNER JOIN participant ON participant.session_id = session.id
WHERE
    (
        topic.is_active = 1 AND(
            UPPER(session.topic_activation) = 'ALWAYS' OR(
                NOT EXISTS(
                    SELECT
                        1
                    FROM
                        topic AS previous_topic
                    WHERE
                        previous_topic.is_active = 1 AND
                        previous_topic.session_id = topic.session_id AND previous_topic.order < topic.order
                ) OR(
                    (
                        SELECT
                            COUNT(topic.id)
                        FROM
                            topic AS previous_topic
                        WHERE
                            previous_topic.is_active = 1 AND
                            previous_topic.session_id = topic.session_id AND
                            previous_topic.order < topic.order
                    ) =(
                        SELECT
                            COUNT(topic.id)
                        FROM
                            topic AS previous_topic
                        WHERE
                            previous_topic.is_active = 1 AND
                            previous_topic.session_id = topic.session_id AND
                            previous_topic.order < topic.order AND
                            NOT EXISTS(
                                SELECT
                                    1
                                FROM
                                    task
                                        INNER JOIN participant_task ON participant_task.id = task.id
                                WHERE
                                    task.topic_id = previous_topic.id AND NOT EXISTS(
                                    SELECT
                                        1
                                    FROM
                                        task_state
                                    WHERE
                                        task_state.participant_id = participant.id AND
                                        task_state.task_id = task.id AND(
                                        task_state.is_finished = 1 OR
                                        (
                                            UPPER(session.topic_activation) = 'AFTER_PREVIOUS_STARTED' AND
                                            task_state.result_count > 0
                                            )
                                        )
                                )
                            )
                    )
                    )
                )
            )
        );


CREATE OR REPLACE VIEW user_module (user_id, task_type, name) AS
SELECT DISTINCT
    user_id,
    task_type,
    module.name
FROM
    module
        INNER JOIN task ON task.id = module.task_id
        INNER JOIN topic ON topic.id = task.topic_id
        INNER JOIN session_role ON session_role.session_id = topic.session_id;

CREATE OR REPLACE VIEW task_participant_info (task_id, participant_id, result_count) AS
SELECT
    task_id,
    participant_id,
    COUNT(*) AS result_count
FROM
    vote
GROUP BY
    task_id, participant_id
UNION ALL
SELECT
    task_id,
    participant_id,
    COUNT(*) AS result_count
FROM
    idea
GROUP BY
    task_id, participant_id
UNION ALL
SELECT
    question.task_id,
    choice_question.participant_id,
    COUNT(*) AS result_count
FROM
    choice_question
INNER JOIN question ON question.id = choice_question.question_id
GROUP BY
    question.task_id, choice_question.participant_id
UNION ALL
SELECT
    level.task_id,
    level_trace.participant_id,
    COUNT(*) AS result_count
FROM
    level_trace
INNER JOIN level ON level.id = level_trace.level_id
GROUP BY
    level.task_id, level_trace.participant_id;

CREATE OR REPLACE VIEW task_info (task_id, participant_count) AS
SELECT
    task_id,
    COUNT(DISTINCT participant_id) AS participant_count
FROM
    task_participant_info
GROUP BY
    task_id;

CREATE OR REPLACE VIEW user_state (id, username, creation_date, confirmed, own_sessions, shared_sessions) AS
SELECT
    user.id,
    user.username,
    user.creation_date,
    user.confirmed,
    (
        SELECT
            COUNT(*)
        FROM
            session_role
        WHERE
            session_role.user_id = user.id AND session_role.role = 'owner'
    ) AS own_sessions,
    (
        SELECT
            COUNT(*)
        FROM
            session_role
        WHERE
            session_role.user_id = user.id AND session_role.role != 'owner'
    ) AS shared_sessions
FROM
    user;

CREATE OR REPLACE VIEW idea_media_state (idea_id, media_count, media_timestamp) AS
SELECT
    idea.id as idea_id,
    COUNT(idea_media.media_id) as media_count,
    MAX(media.timestamp) as media_timestamp
FROM idea
LEFT JOIN idea_media ON idea_media.idea_id = idea.id
LEFT JOIN media ON media.id = idea_media.media_id;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

