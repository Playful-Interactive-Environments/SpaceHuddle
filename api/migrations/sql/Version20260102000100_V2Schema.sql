-- SpaceHuddle database schema v2
--
-- Based on resources/schema/schema2.sql (SpaceHuddle2 draft), revised for a lossless data migration
-- (see migrations/MAPPING.md). Differences to the draft:
--  * foreign keys with ON DELETE CASCADE / SET NULL instead of deleting dependencies in PHP
--  * one collation (utf8mb4_unicode_ci) for all tables; JSON columns utf8mb4_bin with JSON_VALID check
--  * level_trace keeps all v1 iterations (runs) and steps 1:1; tracking without a designed level
--    uses generated levels (level.type: design / game / vehicle / run)
--  * creation_date for rows that had a separate creation timestamp in v1
--  * participant.ip_hash nullable (moderator participants), media.url/data nullable
--  * question/answer get a parameter column, choice_answer keeps rating/detail_rating
--  * task.active_module_id and task.active_question_id
--  * migration_leftover: audit table for v1 JSON keys/values without a v2 column
--  * fixed views: selection_view includes PLAYING tasks, idea_media_state grouped per idea
--
-- Executed by migration Version20260102000100_V2Schema after the v1 tables were renamed to v1_*.

-- --------------------------------------------------------
-- Tables
-- --------------------------------------------------------

CREATE TABLE `user` (
    `id` char(36) NOT NULL,
    `username` varchar(255) NOT NULL,
    `password` varchar(255) NOT NULL,
    `role` varchar(10) NOT NULL DEFAULT 'user',
    `confirmed` tinyint(1) DEFAULT 0,
    `language` char(2) DEFAULT NULL,
    `invited` tinyint(1) NOT NULL DEFAULT 0,
    `creation_date` datetime NOT NULL DEFAULT current_timestamp(),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tutorial` (
    `user_id` char(36) NOT NULL,
    `step` varchar(255) NOT NULL,
    `type` varchar(255) NOT NULL,
    `order` int(11) NOT NULL DEFAULT 0,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`user_id`, `step`, `type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `folder` (
    `id` char(36) NOT NULL,
    `user_id` char(36) NOT NULL,
    `parent_id` char(36) DEFAULT NULL,
    `name` varchar(255) NOT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `folder_ibfk_user` (`user_id`),
    KEY `folder_ibfk_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `session` (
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
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `connection_key` (`connection_key`),
    KEY `session_ibfk_public_screen` (`public_screen_task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `session_tag` (
    `session_id` char(36) NOT NULL,
    `name` varchar(255) NOT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`session_id`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `folder_session` (
    `folder_id` char(36) NOT NULL,
    `session_id` char(36) NOT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`folder_id`, `session_id`),
    KEY `folder_session_ibfk_session` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `media` (
    `id` char(36) NOT NULL,
    `type` varchar(255) NOT NULL,
    `url` varchar(1000) DEFAULT NULL,
    `data` longblob DEFAULT NULL,
    `name` varchar(255) DEFAULT NULL,
    `description` text DEFAULT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    CONSTRAINT `media_chk_content` CHECK (`url` IS NOT NULL OR `data` IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `participant` (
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
    -- NULL for moderator participants (referenced by session_role.participant_id)
    `ip_hash` varchar(255) DEFAULT NULL,
    -- 1 for the participant row of a moderator (session_role.participant_id): test data of moderators
    `is_moderator` tinyint(1) NOT NULL DEFAULT 0,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `browser_key` (`browser_key`),
    UNIQUE KEY `session_id+ip_hash` (`session_id`, `ip_hash`),
    KEY `participant_ibfk_media` (`media_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tutorial_participant` (
    `participant_id` char(36) NOT NULL,
    `step` varchar(255) NOT NULL,
    `type` varchar(255) NOT NULL,
    `order` int(11) NOT NULL DEFAULT 0,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`participant_id`, `step`, `type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `session_role` (
    `session_id` char(36) NOT NULL,
    `user_id` char(36) NOT NULL,
    `participant_id` char(36) NOT NULL,
    `role` varchar(255) NOT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`session_id`, `user_id`),
    KEY `session_role_ibfk_user` (`user_id`),
    UNIQUE KEY `session_role_participant` (`participant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `topic` (
    `id` char(36) NOT NULL,
    `session_id` char(36) NOT NULL,
    `title` varchar(255) NOT NULL,
    `description` text DEFAULT NULL,
    `order` int(11) NOT NULL DEFAULT 0,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `active_task_id` char(36) DEFAULT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `topic_ibfk_session` (`session_id`),
    KEY `topic_ibfk_active_task` (`active_task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `task` (
    `id` char(36) NOT NULL,
    `topic_id` char(36) NOT NULL,
    `task_type` varchar(255) NOT NULL,
    `name` varchar(255) DEFAULT NULL,
    `description` text DEFAULT NULL,
    `keywords` varchar(50) DEFAULT NULL,
    -- display / module settings only, no references to other rows
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `order` int(11) NOT NULL DEFAULT 0,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `dependence_start` int(11) NOT NULL DEFAULT 0,
    `dependence_duration` int(11) NOT NULL DEFAULT 1,
    `expiration_time` datetime DEFAULT NULL,
    `active_user_id` char(36) DEFAULT NULL,
    `active_module_id` char(36) DEFAULT NULL,
    `active_question_id` char(36) DEFAULT NULL,
    -- 1: data of moderator participants (tests) counts in results and statistics
    `include_moderator` tinyint(1) NOT NULL DEFAULT 0,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `task_ibfk_topic` (`topic_id`),
    KEY `task_ibfk_user` (`active_user_id`),
    KEY `task_ibfk_active_module` (`active_module_id`),
    KEY `task_ibfk_active_question` (`active_question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `module` (
    `id` char(36) NOT NULL,
    `task_id` char(36) NOT NULL,
    `name` varchar(255) NOT NULL,
    `order` int(11) NOT NULL,
    `is_main` tinyint(1) NOT NULL DEFAULT 1,
    `sync_public_participant` tinyint(1) DEFAULT NULL,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `module_ibfk_task` (`task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `room` (
    `id` char(36) NOT NULL,
    `session_id` char(36) NOT NULL,
    `name` varchar(255) NOT NULL,
    `description` text DEFAULT NULL,
    `is_public` tinyint(1) NOT NULL DEFAULT 1,
    `is_private` tinyint(1) NOT NULL DEFAULT 0,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `room_ibfk_session` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `room_member` (
    `room_id` char(36) NOT NULL,
    `participant_id` char(36) NOT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`room_id`, `participant_id`),
    KEY `room_member_ibfk_participant` (`participant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `room_task` (
    `room_id` char(36) NOT NULL,
    `task_id` char(36) NOT NULL,
    `order` int(11) NOT NULL DEFAULT 0,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`room_id`, `task_id`),
    KEY `room_task_ibfk_task` (`task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `chat` (
    `id` char(36) NOT NULL,
    `session_id` char(36) NOT NULL,
    `participant_id` char(36) DEFAULT NULL,
    `target_participant_id` char(36) DEFAULT NULL,
    `room_id` char(36) DEFAULT NULL,
    `is_public` tinyint(1) NOT NULL DEFAULT 0,
    `text` text NOT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `chat_ibfk_session` (`session_id`),
    KEY `chat_ibfk_room` (`room_id`),
    KEY `chat_ibfk_participant` (`participant_id`),
    KEY `chat_ibfk_target_participant` (`target_participant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `idea` (
    `id` char(36) NOT NULL,
    `task_id` char(36) NOT NULL,
    `participant_id` char(36) DEFAULT NULL,
    `reference_id` char(36) DEFAULT NULL,
    `state` varchar(255) NOT NULL,
    `keywords` varchar(255) NOT NULL,
    `description` text DEFAULT NULL,
    `color` varchar(50) DEFAULT NULL,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `order` int(11) NOT NULL DEFAULT 0,
    `creation_date` datetime NOT NULL DEFAULT current_timestamp(),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idea_ibfk_task` (`task_id`),
    KEY `idea_ibfk_participant` (`participant_id`),
    KEY `idea_ibfk_reference` (`reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `idea_media` (
    `idea_id` char(36) NOT NULL,
    `media_id` char(36) NOT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`idea_id`, `media_id`),
    KEY `idea_media_ibfk_media` (`media_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `idea_tag` (
    `id` char(36) NOT NULL,
    `idea_id` char(36) NOT NULL,
    `participant_id` char(36) NOT NULL,
    `type` varchar(255) NOT NULL,
    `name` varchar(255) NOT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `idea_tag_unique` (`idea_id`, `participant_id`, `type`, `name`),
    KEY `idea_tag_ibfk_participant` (`participant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `idea_selection` (
    `task_id` char(36) NOT NULL,
    `idea_id` char(36) NOT NULL,
    `order` int(11) NOT NULL DEFAULT 0,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`task_id`, `idea_id`),
    KEY `idea_selection_ibfk_idea` (`idea_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hierarchy` (
    `category_idea_id` char(36) NOT NULL,
    `sub_idea_id` char(36) NOT NULL,
    `order` int(11) NOT NULL DEFAULT 0,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`category_idea_id`, `sub_idea_id`),
    KEY `hierarchy_ibfk_sub_idea` (`sub_idea_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vote` (
    `id` char(36) NOT NULL,
    `task_id` char(36) NOT NULL,
    `idea_id` char(36) NOT NULL,
    `participant_id` char(36) NOT NULL,
    `rating` int(11) NOT NULL,
    `detail_rating` float DEFAULT NULL,
    -- points spent on the idea (missionmap)
    `points` int(11) DEFAULT NULL,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `creation_date` datetime NOT NULL DEFAULT current_timestamp(),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `vote_ibfk_task` (`task_id`),
    KEY `vote_ibfk_participant` (`participant_id`),
    KEY `vote_ibfk_idea` (`idea_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `task_input` (
    `id` char(36) NOT NULL,
    `task_id` char(36) NOT NULL,
    `input_task_id` char(36) NOT NULL,
    `input_idea_id` char(36) DEFAULT NULL,
    `max_count` int(11) DEFAULT NULL,
    -- JSON array of filter values (no references)
    `filter` text DEFAULT NULL,
    -- sort order of the input ideas (IdeaSortOrder, e.g. "timestamp")
    `order` varchar(255) DEFAULT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `task_input_ibfk_task` (`task_id`),
    KEY `task_input_ibfk_input_task` (`input_task_id`),
    KEY `task_input_ibfk_input_idea` (`input_idea_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `question` (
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
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `creation_date` datetime NOT NULL DEFAULT current_timestamp(),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `question_ibfk_task` (`task_id`),
    KEY `question_ibfk_dependence` (`dependence_question_id`),
    KEY `question_ibfk_media` (`media_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `answer` (
    `id` char(36) NOT NULL,
    `question_id` char(36) NOT NULL,
    `title` varchar(500) NOT NULL,
    `media_id` char(36) DEFAULT NULL,
    `is_correct` tinyint(1) NOT NULL DEFAULT 0,
    `order` int(11) DEFAULT NULL,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `creation_date` datetime NOT NULL DEFAULT current_timestamp(),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `answer_ibfk_question` (`question_id`),
    KEY `answer_ibfk_media` (`media_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `choice_question` (
    `id` char(36) NOT NULL,
    `participant_id` char(36) NOT NULL,
    `question_id` char(36) NOT NULL,
    -- free answer (text, number, slider); NULL if only answers were chosen
    `value` text DEFAULT NULL,
    `hints` int(11) NOT NULL DEFAULT 0,
    `is_correct` tinyint(1) DEFAULT NULL,
    `points` int(11) NOT NULL DEFAULT 0,
    `creation_date` datetime NOT NULL DEFAULT current_timestamp(),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `choice_question_ibfk_participant` (`participant_id`),
    KEY `choice_question_ibfk_question` (`question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `choice_answer` (
    `choice_id` char(36) NOT NULL,
    `answer_id` char(36) NOT NULL,
    -- position for order questions / rating value
    `rating` int(11) DEFAULT NULL,
    `detail_rating` float DEFAULT NULL,
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`choice_id`, `answer_id`),
    KEY `choice_answer_ibfk_answer` (`answer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `level` (
    `id` char(36) NOT NULL,
    `task_id` char(36) NOT NULL,
    `participant_id` char(36) DEFAULT NULL,
    -- design: level built in the level builder (coolit, findit)
    -- game: game instance (shopit); vehicle: vehicle type (moveit); run: generic run of a task (quiz, missionmap, ...)
    `type` varchar(50) NOT NULL DEFAULT 'design',
    `name` varchar(255) NOT NULL,
    `description` text DEFAULT NULL,
    `media_id` char(36) DEFAULT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 0,
    `order` int(11) NOT NULL DEFAULT 0,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `creation_date` datetime NOT NULL DEFAULT current_timestamp(),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `level_ibfk_task` (`task_id`),
    KEY `level_ibfk_participant` (`participant_id`),
    KEY `level_ibfk_media` (`media_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `level_result` (
    `level_id` char(36) NOT NULL,
    `participant_id` char(36) NOT NULL,
    `count` int(11) NOT NULL DEFAULT 1,
    `stars` tinyint(4) NOT NULL DEFAULT 0,
    `points` int(11) NOT NULL DEFAULT 0,
    `has_won` tinyint(1) DEFAULT NULL,
    `playtime` int(11) NOT NULL DEFAULT 0,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`level_id`, `participant_id`),
    KEY `level_result_ibfk_participant` (`participant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `task_state` (
    `task_id` char(36) NOT NULL,
    `participant_id` char(36) NOT NULL,
    `call_count` int(11) NOT NULL DEFAULT 1,
    `result_count` int(11) NOT NULL DEFAULT 0,
    `stars` int(11) NOT NULL DEFAULT 0, -- sum over all levels (e.g. coolit), can exceed 127
    `points` int(11) NOT NULL DEFAULT 0,
    `is_finished` tinyint(1) NOT NULL DEFAULT 0,
    `has_won` tinyint(1) DEFAULT NULL,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`task_id`, `participant_id`),
    KEY `task_state_ibfk_participant` (`participant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Participant tracking per level (replaces task_participant_iteration / _step).
-- step IS NULL: one run of a participant (v1 iteration); step IS NOT NULL: one step within that run (v1 step).
-- Tracking without a designed level uses a generated level (level.type), e.g. the vehicle type in moveit.
CREATE TABLE `level_trace` (
    `id` char(36) NOT NULL,
    `level_id` char(36) NOT NULL,
    `participant_id` char(36) NOT NULL,
    `run` int(11) NOT NULL DEFAULT 0,
    `step` int(11) DEFAULT NULL,
    -- optional idea the step refers to (e.g. missionmap project)
    `idea_id` char(36) DEFAULT NULL,
    -- optional question the step refers to (quiz family: answer history)
    `question_id` char(36) DEFAULT NULL,
    -- run: in_progress / win / loos / participated; step: correct / wrong / neutral
    `state` varchar(255) NOT NULL DEFAULT 'in_progress',
    `stars` tinyint(4) NOT NULL DEFAULT 0,
    `points` int(11) NOT NULL DEFAULT 0,
    `playtime` int(11) NOT NULL DEFAULT 0,
    `has_won` tinyint(1) DEFAULT NULL,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        CHECK (`parameter` IS NULL OR JSON_VALID(`parameter`)),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `level_trace_run` (`level_id`, `participant_id`, `run`, `step`),
    KEY `level_trace_ibfk_participant` (`participant_id`),
    KEY `level_trace_ibfk_idea` (`idea_id`),
    KEY `level_trace_ibfk_question` (`question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `clone_helper` (
    `batch_id` char(36) NOT NULL,
    `target_id` char(36) NOT NULL,
    `source_id` char(36) NOT NULL,
    `table_name` varchar(255) NOT NULL,
    PRIMARY KEY (`target_id`),
    KEY `clone_helper_batch` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit: v1 data (JSON keys, enum values) without a v2 column. Nothing is lost by the migration.
CREATE TABLE `migration_leftover` (
    `table_name` varchar(64) NOT NULL,
    `row_id` varchar(255) NOT NULL,
    `parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL
        CHECK (JSON_VALID(`parameter`)),
    `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`table_name`, `row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Foreign keys
-- --------------------------------------------------------

ALTER TABLE `tutorial`
    ADD CONSTRAINT `tutorial_ibfk_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

ALTER TABLE `folder`
    ADD CONSTRAINT `folder_ibfk_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `folder_ibfk_parent` FOREIGN KEY (`parent_id`) REFERENCES `folder` (`id`) ON DELETE CASCADE;

ALTER TABLE `session`
    ADD CONSTRAINT `session_ibfk_public_screen` FOREIGN KEY (`public_screen_task_id`) REFERENCES `task` (`id`) ON DELETE SET NULL;

ALTER TABLE `session_tag`
    ADD CONSTRAINT `session_tag_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`) ON DELETE CASCADE;

ALTER TABLE `folder_session`
    ADD CONSTRAINT `folder_session_ibfk_folder` FOREIGN KEY (`folder_id`) REFERENCES `folder` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `folder_session_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`) ON DELETE CASCADE;

ALTER TABLE `participant`
    ADD CONSTRAINT `participant_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `participant_ibfk_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL;

ALTER TABLE `tutorial_participant`
    ADD CONSTRAINT `tutorial_participant_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE;

ALTER TABLE `session_role`
    ADD CONSTRAINT `session_role_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `session_role_ibfk_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `session_role_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE;

ALTER TABLE `topic`
    ADD CONSTRAINT `topic_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `topic_ibfk_active_task` FOREIGN KEY (`active_task_id`) REFERENCES `task` (`id`) ON DELETE SET NULL;

ALTER TABLE `task`
    ADD CONSTRAINT `task_ibfk_topic` FOREIGN KEY (`topic_id`) REFERENCES `topic` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `task_ibfk_user` FOREIGN KEY (`active_user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    ADD CONSTRAINT `task_ibfk_active_module` FOREIGN KEY (`active_module_id`) REFERENCES `module` (`id`) ON DELETE SET NULL,
    ADD CONSTRAINT `task_ibfk_active_question` FOREIGN KEY (`active_question_id`) REFERENCES `question` (`id`) ON DELETE SET NULL;

ALTER TABLE `module`
    ADD CONSTRAINT `module_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE;

ALTER TABLE `room`
    ADD CONSTRAINT `room_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`) ON DELETE CASCADE;

ALTER TABLE `room_member`
    ADD CONSTRAINT `room_member_ibfk_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `room_member_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE;

ALTER TABLE `room_task`
    ADD CONSTRAINT `room_task_ibfk_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `room_task_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE;

ALTER TABLE `chat`
    ADD CONSTRAINT `chat_ibfk_session` FOREIGN KEY (`session_id`) REFERENCES `session` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `chat_ibfk_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `chat_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE SET NULL,
    ADD CONSTRAINT `chat_ibfk_target_participant` FOREIGN KEY (`target_participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE;

ALTER TABLE `idea`
    ADD CONSTRAINT `idea_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `idea_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE SET NULL,
    ADD CONSTRAINT `idea_ibfk_reference` FOREIGN KEY (`reference_id`) REFERENCES `idea` (`id`) ON DELETE SET NULL;

ALTER TABLE `idea_media`
    ADD CONSTRAINT `idea_media_ibfk_idea` FOREIGN KEY (`idea_id`) REFERENCES `idea` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `idea_media_ibfk_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE CASCADE;

ALTER TABLE `idea_tag`
    ADD CONSTRAINT `idea_tag_ibfk_idea` FOREIGN KEY (`idea_id`) REFERENCES `idea` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `idea_tag_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE;

ALTER TABLE `idea_selection`
    ADD CONSTRAINT `idea_selection_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `idea_selection_ibfk_idea` FOREIGN KEY (`idea_id`) REFERENCES `idea` (`id`) ON DELETE CASCADE;

ALTER TABLE `hierarchy`
    ADD CONSTRAINT `hierarchy_ibfk_category_idea` FOREIGN KEY (`category_idea_id`) REFERENCES `idea` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `hierarchy_ibfk_sub_idea` FOREIGN KEY (`sub_idea_id`) REFERENCES `idea` (`id`) ON DELETE CASCADE;

ALTER TABLE `vote`
    ADD CONSTRAINT `vote_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `vote_ibfk_idea` FOREIGN KEY (`idea_id`) REFERENCES `idea` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `vote_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE;

ALTER TABLE `task_input`
    ADD CONSTRAINT `task_input_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `task_input_ibfk_input_task` FOREIGN KEY (`input_task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `task_input_ibfk_input_idea` FOREIGN KEY (`input_idea_id`) REFERENCES `idea` (`id`) ON DELETE CASCADE;

ALTER TABLE `question`
    ADD CONSTRAINT `question_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `question_ibfk_dependence` FOREIGN KEY (`dependence_question_id`) REFERENCES `question` (`id`) ON DELETE SET NULL,
    ADD CONSTRAINT `question_ibfk_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL;

ALTER TABLE `answer`
    ADD CONSTRAINT `answer_ibfk_question` FOREIGN KEY (`question_id`) REFERENCES `question` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `answer_ibfk_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL;

ALTER TABLE `choice_question`
    ADD CONSTRAINT `choice_question_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `choice_question_ibfk_question` FOREIGN KEY (`question_id`) REFERENCES `question` (`id`) ON DELETE CASCADE;

ALTER TABLE `choice_answer`
    ADD CONSTRAINT `choice_answer_ibfk_choice` FOREIGN KEY (`choice_id`) REFERENCES `choice_question` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `choice_answer_ibfk_answer` FOREIGN KEY (`answer_id`) REFERENCES `answer` (`id`) ON DELETE CASCADE;

ALTER TABLE `level`
    ADD CONSTRAINT `level_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `level_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE SET NULL,
    ADD CONSTRAINT `level_ibfk_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL;

ALTER TABLE `level_result`
    ADD CONSTRAINT `level_result_ibfk_level` FOREIGN KEY (`level_id`) REFERENCES `level` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `level_result_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE;

ALTER TABLE `task_state`
    ADD CONSTRAINT `task_state_ibfk_task` FOREIGN KEY (`task_id`) REFERENCES `task` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `task_state_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE;

ALTER TABLE `level_trace`
    ADD CONSTRAINT `level_trace_ibfk_level` FOREIGN KEY (`level_id`) REFERENCES `level` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `level_trace_ibfk_participant` FOREIGN KEY (`participant_id`) REFERENCES `participant` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `level_trace_ibfk_idea` FOREIGN KEY (`idea_id`) REFERENCES `idea` (`id`) ON DELETE SET NULL,
    ADD CONSTRAINT `level_trace_ibfk_question` FOREIGN KEY (`question_id`) REFERENCES `question` (`id`) ON DELETE SET NULL;

-- --------------------------------------------------------
-- Views
-- --------------------------------------------------------

CREATE OR REPLACE VIEW session_permission (user_id, user_type, session_id, role) AS
SELECT user_id, 'USER' COLLATE utf8mb4_unicode_ci AS user_type, session_id, role
FROM session_role
UNION ALL
SELECT participant.id AS user_id, 'PARTICIPANT' COLLATE utf8mb4_unicode_ci AS user_type, participant.session_id,
       'PARTICIPANT' COLLATE utf8mb4_unicode_ci AS role
FROM participant;

-- votes that count in results: moderator votes only if the task includes moderator data
CREATE OR REPLACE VIEW vote_counted AS
SELECT vote.*
FROM vote
INNER JOIN participant ON participant.id = vote.participant_id
INNER JOIN task ON task.id = vote.task_id
WHERE participant.is_moderator = 0 OR task.include_moderator = 1;

CREATE OR REPLACE VIEW vote_result (task_id, idea_id, sum_rating, sum_detail_rating, avg_rating, count_participant, sum_points) AS
SELECT vote_counted.task_id, vote_counted.idea_id, SUM(vote_counted.rating) AS sum_rating,
       SUM(COALESCE(vote_counted.detail_rating, vote_counted.rating)) AS sum_detail_rating,
       AVG(vote_counted.rating) AS avg_rating,
       COUNT(DISTINCT vote_counted.participant_id) AS count_participant,
       SUM(vote_counted.points) AS sum_points
FROM vote_counted
GROUP BY vote_counted.idea_id, vote_counted.task_id;

CREATE OR REPLACE VIEW task_input_type (task_id, type, input_task_id, input_idea_id, max_count, filter, `order`) AS
SELECT task_input.task_id,
       CASE
           WHEN task_input.input_idea_id IS NOT NULL THEN 'HIERARCHY'
           WHEN task.task_type = 'SELECTION' THEN 'SELECTION'
           WHEN task.task_type = 'VOTING' THEN 'VOTE'
           ELSE 'TASK'
       END AS type,
       task_input.input_task_id, task_input.input_idea_id, task_input.max_count, task_input.filter, task_input.order
FROM task_input
LEFT JOIN task ON task.id = task_input.input_task_id;

CREATE OR REPLACE VIEW selection_view (type, id, task_id, topic_id, name, detail_type, modules, timestamp) AS
SELECT CASE task.task_type
           WHEN 'SELECTION' THEN 'SELECTION'
           WHEN 'VOTING' THEN 'VOTE'
           ELSE 'TASK'
       END COLLATE utf8mb4_unicode_ci AS type,
       task.id, task.id AS task_id, task.topic_id, task.name,
       task.task_type COLLATE utf8mb4_unicode_ci AS detail_type,
       (SELECT GROUP_CONCAT(module.name) FROM module WHERE module.task_id = task.id) AS modules,
       task.timestamp
FROM task
WHERE task.task_type IN ('SELECTION', 'VOTING', 'BRAINSTORMING', 'CATEGORISATION', 'INFORMATION', 'PLAYING')
UNION ALL
SELECT 'HIERARCHY' COLLATE utf8mb4_unicode_ci AS type, idea.id, idea.task_id, task.topic_id, idea.keywords AS name,
       task.task_type COLLATE utf8mb4_unicode_ci AS detail_type, '' COLLATE utf8mb4_unicode_ci AS modules, idea.timestamp
FROM idea
INNER JOIN task ON task.id = idea.task_id
WHERE EXISTS (SELECT 1 FROM hierarchy WHERE hierarchy.category_idea_id = idea.id);

CREATE OR REPLACE VIEW selection_view_idea_selection (parent_id, idea_id, `order`) AS
SELECT task_id, idea_id, `order` FROM idea_selection;

CREATE OR REPLACE VIEW selection_view_idea_task (parent_id, idea_id, `order`) AS
SELECT task_id, id, `order` FROM idea;

CREATE OR REPLACE VIEW selection_view_idea_vote (parent_id, idea_id, `order`) AS
SELECT task_id, idea_id, sum_rating FROM vote_result;

CREATE OR REPLACE VIEW selection_view_idea_hierarchy (parent_id, idea_id, `order`) AS
SELECT category_idea_id, sub_idea_id, `order` FROM hierarchy;

CREATE OR REPLACE VIEW selection_view_idea (type, parent_id, idea_id, `order`) AS
SELECT 'SELECTION' COLLATE utf8mb4_unicode_ci, parent_id, idea_id, `order` FROM selection_view_idea_selection
UNION ALL
SELECT 'TASK' COLLATE utf8mb4_unicode_ci, parent_id, idea_id, `order` FROM selection_view_idea_task
UNION ALL
SELECT 'VOTE' COLLATE utf8mb4_unicode_ci, parent_id, idea_id, `order` FROM selection_view_idea_vote
UNION ALL
SELECT 'HIERARCHY' COLLATE utf8mb4_unicode_ci, parent_id, idea_id, `order` FROM selection_view_idea_hierarchy;

CREATE OR REPLACE VIEW synchro_task (id) AS
SELECT task.id
FROM task
WHERE EXISTS (SELECT 1 FROM module WHERE module.task_id = task.id AND module.sync_public_participant);

CREATE OR REPLACE VIEW participant_task (id) AS
SELECT task.id
FROM task
INNER JOIN topic ON topic.id = task.topic_id
INNER JOIN session ON session.id = topic.session_id
WHERE (
        session.public_screen_task_id = task.id
        AND EXISTS (SELECT 1 FROM module WHERE module.task_id = task.id AND module.sync_public_participant)
    ) OR (
        task.is_active = 1
        AND (task.expiration_time IS NULL OR task.expiration_time >= CURRENT_TIMESTAMP())
        AND NOT EXISTS (SELECT 1 FROM module WHERE module.task_id = task.id AND module.sync_public_participant)
    );

CREATE OR REPLACE VIEW participant_topic (id, participant_id) AS
SELECT topic.id, participant.id AS participant_id
FROM topic
INNER JOIN session ON session.id = topic.session_id
INNER JOIN participant ON participant.session_id = session.id
WHERE topic.is_active = 1 AND (
    UPPER(session.topic_activation) = 'ALWAYS'
    OR NOT EXISTS (
        SELECT 1 FROM topic AS previous_topic
        WHERE previous_topic.is_active = 1 AND previous_topic.session_id = topic.session_id
          AND previous_topic.order < topic.order
    )
    OR (
        (SELECT COUNT(previous_topic.id) FROM topic AS previous_topic
         WHERE previous_topic.is_active = 1 AND previous_topic.session_id = topic.session_id
           AND previous_topic.order < topic.order)
        =
        (SELECT COUNT(previous_topic.id) FROM topic AS previous_topic
         WHERE previous_topic.is_active = 1 AND previous_topic.session_id = topic.session_id
           AND previous_topic.order < topic.order
           AND NOT EXISTS (
               SELECT 1 FROM task
               INNER JOIN participant_task ON participant_task.id = task.id
               WHERE task.topic_id = previous_topic.id AND NOT EXISTS (
                   SELECT 1 FROM task_state
                   WHERE task_state.participant_id = participant.id AND task_state.task_id = task.id
                     AND (task_state.is_finished = 1 OR (
                         UPPER(session.topic_activation) = 'AFTER_PREVIOUS_STARTED' AND task_state.result_count > 0))
               )
           ))
    )
);

CREATE OR REPLACE VIEW user_module (user_id, task_type, name) AS
SELECT DISTINCT session_role.user_id, task.task_type, module.name
FROM module
INNER JOIN task ON task.id = module.task_id
INNER JOIN topic ON topic.id = task.topic_id
INNER JOIN session_role ON session_role.session_id = topic.session_id;

CREATE OR REPLACE VIEW task_participant_info (task_id, participant_id, result_count) AS
SELECT task_id, participant_id, COUNT(*) FROM vote GROUP BY task_id, participant_id
UNION ALL
SELECT task_id, participant_id, COUNT(*) FROM idea WHERE participant_id IS NOT NULL GROUP BY task_id, participant_id
UNION ALL
SELECT question.task_id, choice_question.participant_id, COUNT(*)
FROM choice_question INNER JOIN question ON question.id = choice_question.question_id
GROUP BY question.task_id, choice_question.participant_id
UNION ALL
SELECT level.task_id, level_trace.participant_id, COUNT(*)
FROM level_trace INNER JOIN level ON level.id = level_trace.level_id
WHERE level_trace.step IS NULL
GROUP BY level.task_id, level_trace.participant_id;

CREATE OR REPLACE VIEW task_info (task_id, participant_count) AS
SELECT task_participant_info.task_id, COUNT(DISTINCT task_participant_info.participant_id) AS participant_count
FROM task_participant_info
INNER JOIN participant ON participant.id = task_participant_info.participant_id
INNER JOIN task ON task.id = task_participant_info.task_id
WHERE participant.is_moderator = 0 OR task.include_moderator = 1
GROUP BY task_participant_info.task_id;

CREATE OR REPLACE VIEW user_state (id, username, creation_date, confirmed, own_sessions, shared_sessions) AS
SELECT user.id, user.username, user.creation_date, user.confirmed,
       (SELECT COUNT(*) FROM session_role WHERE session_role.user_id = user.id AND session_role.role = 'owner') AS own_sessions,
       (SELECT COUNT(*) FROM session_role WHERE session_role.user_id = user.id AND session_role.role != 'owner') AS shared_sessions
FROM user;

CREATE OR REPLACE VIEW idea_media_state (idea_id, media_count, media_timestamp) AS
SELECT idea.id AS idea_id, COUNT(idea_media.media_id) AS media_count, MAX(media.timestamp) AS media_timestamp
FROM idea
LEFT JOIN idea_media ON idea_media.idea_id = idea.id
LEFT JOIN media ON media.id = idea_media.media_id
GROUP BY idea.id;
