-- SpaceHuddle data migration v1 -> v2 (see migrations/MAPPING.md)
--
-- Source: v1_* tables (renamed by Version20260102000000_V2Rename), target: v2 tables (Version20260102000100_V2Schema).
-- Helper tables mig_* are dropped at the end. Foreign key checks stay enabled, so every reference is verified.
-- Row counts are checked by Version20260102000200_V2Data::postUp().
--
-- Conventions:
--   * IDs are kept wherever a row moves to another table.
--   * "leftover": data without a v2 column is stored in migration_leftover (table_name, row_id, parameter).
--   * Non strict SQL mode: derived numeric columns (stars, points, playtime) are best effort,
--     the original values always stay in a parameter column or in migration_leftover.

SET @old_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';
SET SESSION group_concat_max_len = 1000000;

-- --------------------------------------------------------
-- 0. Preparation
-- --------------------------------------------------------

-- 0.0 v1 tables were created with the server default collation (usually utf8mb4_general_ci);
--     convert the v1_* copies to the v2 collation so that v1 and v2 values can be compared
--     (foreign key checks are only disabled for this conversion of the v1 copies)
SET foreign_key_checks = 0;
ALTER TABLE v1_user CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_tutorial CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_session CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_session_role CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_participant CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_tutorial_participant CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_topic CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_task CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_module CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_idea CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_hierarchy CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_vote CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_selection CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_selection_idea CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_task_participant_state CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_task_participant_iteration CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE v1_task_participant_iteration_step CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SET foreign_key_checks = 1;

-- 0.1 invalid JSON in v1 parameter columns is wrapped, empty strings become NULL (only the v1_* copies are changed)
UPDATE v1_user SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_user SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);
UPDATE v1_session SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_session SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);
UPDATE v1_participant SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_participant SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);
UPDATE v1_task SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_task SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);
UPDATE v1_module SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_module SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);
UPDATE v1_idea SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_idea SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);
UPDATE v1_vote SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_vote SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);
UPDATE v1_task_participant_state SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_task_participant_state SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);
UPDATE v1_task_participant_iteration SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_task_participant_iteration SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);
UPDATE v1_task_participant_iteration_step SET parameter = NULL WHERE TRIM(parameter) = '';
UPDATE v1_task_participant_iteration_step SET parameter = JSON_OBJECT('v1Raw', parameter) WHERE parameter IS NOT NULL AND NOT JSON_VALID(parameter);

-- 0.1a brainhex is part of the personality test (module personalityTest, test "brainhex"):
--      the brainhex modules become personalityTest modules, the brainhex specific keys get the names of the
--      personality test (playerType -> resultType). Same questions and calculation, so the results stay valid.
--      Only the v1_* copies are changed, before the tasks are classified (0.3).
CREATE TABLE mig_brainhex_task (task_id CHAR(36) NOT NULL PRIMARY KEY) ENGINE=InnoDB
    DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_brainhex_task (task_id)
SELECT DISTINCT task_id FROM v1_module WHERE module_name = 'brainhex';
-- questions and answer options: parameter.playerType -> parameter.resultType
UPDATE v1_idea
SET parameter = JSON_INSERT(JSON_REMOVE(parameter, '$.playerType'), '$.resultType',
                            JSON_EXTRACT(parameter, '$.playerType'))
WHERE task_id IN (SELECT task_id FROM mig_brainhex_task) AND JSON_EXISTS(parameter, '$.playerType');
-- results of the participants (state and iterations): playerTypes, playerTypeExceptions, playerTypeValues
UPDATE v1_task_participant_state
SET parameter = JSON_INSERT(JSON_REMOVE(parameter, '$.playerTypes'), '$.resultTypes',
                            JSON_EXTRACT(parameter, '$.playerTypes'))
WHERE task_id IN (SELECT task_id FROM mig_brainhex_task) AND JSON_EXISTS(parameter, '$.playerTypes');
UPDATE v1_task_participant_state
SET parameter = JSON_INSERT(JSON_REMOVE(parameter, '$.playerTypeExceptions'), '$.resultTypeExceptions',
                            JSON_EXTRACT(parameter, '$.playerTypeExceptions'))
WHERE task_id IN (SELECT task_id FROM mig_brainhex_task) AND JSON_EXISTS(parameter, '$.playerTypeExceptions');
UPDATE v1_task_participant_state
SET parameter = JSON_INSERT(JSON_REMOVE(parameter, '$.playerTypeValues'), '$.resultTypeValues',
                            JSON_EXTRACT(parameter, '$.playerTypeValues'))
WHERE task_id IN (SELECT task_id FROM mig_brainhex_task) AND JSON_EXISTS(parameter, '$.playerTypeValues');
UPDATE v1_task_participant_iteration
SET parameter = JSON_INSERT(JSON_REMOVE(parameter, '$.playerTypes'), '$.resultTypes',
                            JSON_EXTRACT(parameter, '$.playerTypes'))
WHERE task_id IN (SELECT task_id FROM mig_brainhex_task) AND JSON_EXISTS(parameter, '$.playerTypes');
UPDATE v1_task_participant_iteration
SET parameter = JSON_INSERT(JSON_REMOVE(parameter, '$.playerTypeExceptions'), '$.resultTypeExceptions',
                            JSON_EXTRACT(parameter, '$.playerTypeExceptions'))
WHERE task_id IN (SELECT task_id FROM mig_brainhex_task) AND JSON_EXISTS(parameter, '$.playerTypeExceptions');
UPDATE v1_task_participant_iteration
SET parameter = JSON_INSERT(JSON_REMOVE(parameter, '$.playerTypeValues'), '$.resultTypeValues',
                            JSON_EXTRACT(parameter, '$.playerTypeValues'))
WHERE task_id IN (SELECT task_id FROM mig_brainhex_task) AND JSON_EXISTS(parameter, '$.playerTypeValues');
-- module: personalityTest with test "brainhex" (the original module name stays in parameter.v1ModuleName)
UPDATE v1_module
SET module_name = 'personalityTest',
    parameter = JSON_SET(COALESCE(parameter, '{}'), '$.test', 'brainhex', '$.v1ModuleName', 'brainhex')
WHERE module_name = 'brainhex';
DROP TABLE mig_brainhex_task;

-- 0.1b the add-on modules gallery and card_shuffle_animation were replaced by visualisation_master
--      (display gallery resp. cardShuffle, parameter.visModule = entry of visualisation_master/data/moduleConfig.json).
--      Their parameter holds no settings. A task that already has a visualisation_master keeps the old module.
-- one statement per module: MariaDB passes a JSON value through CASE as string
UPDATE v1_module
SET parameter = JSON_MERGE_PATCH(
        JSON_OBJECT('visModule', JSON_OBJECT('id', 'gallery', 'image', 'gallery/path', 'icon', 'image',
                                             'type', JSON_ARRAY('INFORMATION', 'BRAINSTORMING', 'SELECTION'),
                                             'allowTimeMod', JSON_EXTRACT('true', '$')),
                    'voteUseAverage', JSON_EXTRACT('false', '$'), 'v1ModuleName', module_name),
        CASE WHEN JSON_TYPE(COALESCE(parameter, '{}')) = 'OBJECT' THEN COALESCE(parameter, '{}')
             WHEN JSON_LENGTH(parameter) = 0 THEN '{}'
             ELSE JSON_OBJECT('v1Parameter', JSON_EXTRACT(parameter, '$')) END),
    module_name = 'visualisation_master'
WHERE module_name = 'gallery'
  AND task_id NOT IN (SELECT task_id FROM (SELECT task_id FROM v1_module WHERE module_name = 'visualisation_master') vis);
UPDATE v1_module
SET parameter = JSON_MERGE_PATCH(
        JSON_OBJECT('visModule', JSON_OBJECT('id', 'cardShuffle', 'image', 'cardShuffle/path', 'icon', 'layer-group',
                                             'type', JSON_ARRAY('INFORMATION', 'BRAINSTORMING', 'SELECTION'),
                                             'allowTimeMod', JSON_EXTRACT('true', '$')),
                    'voteUseAverage', JSON_EXTRACT('false', '$'), 'v1ModuleName', module_name),
        CASE WHEN JSON_TYPE(COALESCE(parameter, '{}')) = 'OBJECT' THEN COALESCE(parameter, '{}')
             WHEN JSON_LENGTH(parameter) = 0 THEN '{}'
             ELSE JSON_OBJECT('v1Parameter', JSON_EXTRACT(parameter, '$')) END),
    module_name = 'visualisation_master'
WHERE module_name = 'card_shuffle_animation'
  AND task_id NOT IN (SELECT task_id FROM (SELECT task_id FROM v1_module WHERE module_name = 'visualisation_master') vis);

-- 0.2 number sequence 0..999 (for unnesting JSON arrays; no JSON_TABLE in MariaDB < 10.6)
CREATE TABLE mig_seq (n INT NOT NULL PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO mig_seq (n)
SELECT a.n + b.n * 10 + c.n * 100
FROM (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
      UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a,
     (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
      UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) b,
     (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
      UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) c;

-- 0.3 feature family per task (decides where ideas, votes and tracking go)
CREATE TABLE mig_task (
    task_id CHAR(36) NOT NULL PRIMARY KEY,
    family VARCHAR(20) NOT NULL,
    module_name VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_task (task_id, family, module_name)
SELECT t.id,
       CASE
           WHEN EXISTS (SELECT 1 FROM v1_module m WHERE m.task_id = t.id
                        AND m.module_name IN ('quiz', 'survey', 'talk', 'personalityTest')) THEN 'quiz'
           WHEN EXISTS (SELECT 1 FROM v1_module m WHERE m.task_id = t.id AND m.module_name IN ('coolit', 'findit')) THEN 'design'
           WHEN EXISTS (SELECT 1 FROM v1_module m WHERE m.task_id = t.id AND m.module_name = 'shopit') THEN 'shopit'
           WHEN EXISTS (SELECT 1 FROM v1_module m WHERE m.task_id = t.id AND m.module_name = 'moveit') THEN 'moveit'
           WHEN EXISTS (SELECT 1 FROM v1_module m WHERE m.task_id = t.id AND m.module_name = 'raffle') THEN 'raffle'
           ELSE 'other'
       END,
       (SELECT m.module_name FROM v1_module m WHERE m.task_id = t.id ORDER BY m.order, m.id LIMIT 1)
FROM v1_task t;

-- 0.4 target of every v1 idea
CREATE TABLE mig_idea (
    idea_id CHAR(36) NOT NULL PRIMARY KEY,
    kind VARCHAR(20) NOT NULL,        -- idea, question, answer, free_answer, level, game, raffle
    parent_id CHAR(36) NULL           -- question of an answer / free answer
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_idea (idea_id, kind, parent_id)
SELECT i.id,
       CASE mt.family
           WHEN 'quiz' THEN
               CASE
                   WHEN p.parent_id IS NULL AND i.participant_id IS NULL THEN 'question'
                   WHEN p.parent_id IS NULL THEN 'idea'
                   WHEN EXISTS (SELECT 1 FROM v1_hierarchy h2 WHERE h2.sub_idea_id = p.parent_id) THEN 'idea'
                   WHEN i.participant_id IS NULL THEN 'answer'
                   ELSE 'free_answer'
               END
           WHEN 'design' THEN 'level'
           WHEN 'shopit' THEN 'game'
           WHEN 'raffle' THEN 'raffle'
           ELSE 'idea'
       END,
       p.parent_id
FROM v1_idea i
JOIN mig_task mt ON mt.task_id = i.task_id
LEFT JOIN (SELECT sub_idea_id, MIN(category_idea_id) AS parent_id FROM v1_hierarchy GROUP BY sub_idea_id) p
    ON p.sub_idea_id = i.id;
-- answers / free answers need a parent that becomes a question
UPDATE mig_idea a
JOIN mig_idea q ON q.idea_id = a.parent_id
SET a.kind = 'idea'
WHERE a.kind IN ('answer', 'free_answer') AND q.kind <> 'question';

-- --------------------------------------------------------
-- 1. user, tutorial
-- --------------------------------------------------------

INSERT INTO `user` (id, username, password, role, confirmed, language, invited, creation_date, timestamp)
SELECT id, username, password, role, confirmed,
       LEFT(COALESCE(JSON_VALUE(parameter, '$.locale'), JSON_VALUE(parameter, '$.language')), 2),
       COALESCE(JSON_VALUE(parameter, '$.invited') IN ('true', '1'), 0),
       creation_date, modification_date
FROM v1_user;

INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'user', id, x
FROM (SELECT id, JSON_REMOVE(parameter, '$.locale', '$.language', '$.invited') AS x FROM v1_user) s
WHERE x IS NOT NULL AND JSON_TYPE(x) <> 'NULL' AND NOT (JSON_TYPE(x) IN ('OBJECT', 'ARRAY') AND JSON_LENGTH(x) = 0);

INSERT INTO tutorial (user_id, step, type, `order`, timestamp)
SELECT user_id, step, type, `order`, modification_date FROM v1_tutorial;

-- --------------------------------------------------------
-- 2. session, session_tag
-- --------------------------------------------------------

INSERT INTO session (id, title, description, theme, connection_key, public_screen_task_id, max_participants,
                     topic_activation, visibility, allow_anonymous, calculate_points, start_points,
                     allow_participant_customization, expiration_date, creation_date, timestamp)
SELECT id, title, description, theme, connection_key, NULL, max_participants,
       topic_activation, visibility, allow_anonymous,
       COALESCE(JSON_EXISTS(parameter, '$.startingPoints'), 0),
       COALESCE(JSON_VALUE(parameter, '$.startingPoints'), 0),
       0, expiration_date, creation_date, modification_date
FROM v1_session;

INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'session', id, x
FROM (SELECT id, JSON_REMOVE(parameter, '$.startingPoints') AS x FROM v1_session) s
WHERE x IS NOT NULL AND JSON_TYPE(x) <> 'NULL' AND NOT (JSON_TYPE(x) IN ('OBJECT', 'ARRAY') AND JSON_LENGTH(x) = 0);

INSERT INTO session_tag (session_id, name, timestamp)
SELECT id, LEFT(TRIM(subject), 255), modification_date FROM v1_session WHERE subject IS NOT NULL AND TRIM(subject) <> '';

-- --------------------------------------------------------
-- 3. participant (real participants and one moderator participant per session role), session_role
-- --------------------------------------------------------

INSERT INTO participant (id, session_id, browser_key, color, symbol, language, nickname, media_id,
                         points_earned, points_spent, ip_hash, timestamp)
SELECT p.id, p.session_id, p.browser_key, p.color, p.symbol,
       LEFT(COALESCE(JSON_VALUE(p.parameter, '$.locale'), JSON_VALUE(p.parameter, '$.language')), 2),
       NULL, NULL,
       COALESCE((SELECT SUM(COALESCE(JSON_VALUE(s.parameter, '$.gameplayResult.points'), 0))
                 FROM v1_task_participant_state s WHERE s.participant_id = p.id), 0),
       COALESCE((SELECT SUM(COALESCE(JSON_VALUE(s.parameter, '$.gameplayResult.pointsSpent'), 0))
                 FROM v1_task_participant_state s WHERE s.participant_id = p.id), 0),
       p.ip_hash, p.modification_date
FROM v1_participant p;

INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'participant', id, x
FROM (SELECT id,
             CASE WHEN UPPER(COALESCE(state, 'ACTIVE')) <> 'ACTIVE'
                  THEN JSON_SET(COALESCE(JSON_REMOVE(parameter, '$.locale', '$.language'), '{}'), '$.v1State', state)
                  ELSE JSON_REMOVE(parameter, '$.locale', '$.language')
             END AS x
      FROM v1_participant) s
WHERE x IS NOT NULL AND JSON_TYPE(x) <> 'NULL' AND NOT (JSON_TYPE(x) IN ('OBJECT', 'ARRAY') AND JSON_LENGTH(x) = 0);

CREATE TABLE mig_moderator (
    session_id CHAR(36) NOT NULL,
    user_id CHAR(36) NOT NULL,
    participant_id CHAR(36) NOT NULL,
    PRIMARY KEY (session_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_moderator (session_id, user_id, participant_id)
SELECT session_id, user_id, UUID() FROM v1_session_role;

-- same defaults as ParticipantRepository::insertModerator (symbol "user", random color)
INSERT INTO participant (id, session_id, browser_key, color, symbol, language, ip_hash, is_moderator, timestamp)
SELECT m.participant_id, m.session_id, UUID(),
       CONCAT('#', LPAD(HEX(FLOOR(RAND() * 205)), 2, '0'), LPAD(HEX(FLOOR(RAND() * 205)), 2, '0'),
              LPAD(HEX(FLOOR(RAND() * 205)), 2, '0')),
       'user', u.language, NULL, 1, r.modification_date
FROM mig_moderator m
JOIN v1_session_role r ON r.session_id = m.session_id AND r.user_id = m.user_id
JOIN `user` u ON u.id = m.user_id;

INSERT INTO session_role (session_id, user_id, participant_id, role, timestamp)
SELECT r.session_id, r.user_id, m.participant_id, r.role, r.modification_date
FROM v1_session_role r
JOIN mig_moderator m ON m.session_id = r.session_id AND m.user_id = r.user_id;

INSERT INTO tutorial_participant (participant_id, step, type, `order`, timestamp)
SELECT participant_id, step, type, `order`, modification_date FROM v1_tutorial_participant;

-- --------------------------------------------------------
-- 4. topic, task, module (+ references between them)
-- --------------------------------------------------------

INSERT INTO topic (id, session_id, title, description, `order`, is_active, active_task_id, timestamp)
SELECT id, session_id, title, description, `order`, UPPER(COALESCE(state, 'ACTIVE')) = 'ACTIVE', NULL, modification_date
FROM v1_topic;

INSERT INTO task (id, topic_id, task_type, name, description, keywords, parameter, `order`, is_active,
                  dependence_start, dependence_duration, expiration_time, active_user_id, active_module_id,
                  active_question_id, timestamp)
SELECT id, topic_id, task_type, name, description, keywords,
       CASE
           WHEN UPPER(COALESCE(state, 'ACTIVE')) NOT IN ('ACTIVE', 'WAIT') AND JSON_TYPE(COALESCE(parameter, '{}')) = 'OBJECT'
               THEN JSON_SET(COALESCE(JSON_REMOVE(parameter, '$.input', '$.selectionId'), '{}'), '$.v1State', state)
           ELSE JSON_REMOVE(parameter, '$.input', '$.selectionId')
       END,
       `order`, UPPER(COALESCE(state, 'ACTIVE')) = 'ACTIVE',
       dependenceStart, dependenceDuration, expiration_time, NULL, NULL, NULL, modification_date
FROM v1_task;

INSERT INTO module (id, task_id, name, `order`, is_main, sync_public_participant, parameter, timestamp)
SELECT id, task_id, module_name, `order`, 0, sync_public_participant,
       CASE
           WHEN UPPER(COALESCE(state, 'ACTIVE')) <> 'ACTIVE'
               THEN JSON_SET(COALESCE(parameter, '{}'), '$.v1State', state)
           ELSE parameter
       END,
       modification_date
FROM v1_module;

-- main module: the public screen module, else the module with the lowest order
UPDATE module m
JOIN v1_session s ON s.public_screen_module_id = m.id
SET m.is_main = 1;
UPDATE module m
JOIN (SELECT task_id, (SELECT m2.id FROM v1_module m2 WHERE m2.task_id = t.task_id ORDER BY m2.order, m2.id LIMIT 1) AS id
      FROM (SELECT DISTINCT task_id FROM v1_module) t) first_module ON first_module.id = m.id
SET m.is_main = 1
WHERE NOT EXISTS (SELECT 1 FROM v1_session s JOIN v1_module pm ON pm.id = s.public_screen_module_id
                  WHERE pm.task_id = m.task_id);

UPDATE session s
JOIN v1_session v ON v.id = s.id
JOIN module m ON m.id = v.public_screen_module_id
SET s.public_screen_task_id = m.task_id;

UPDATE topic t
JOIN v1_topic v ON v.id = t.id
JOIN task k ON k.id = v.active_task_id
SET t.active_task_id = v.active_task_id;

UPDATE task t
JOIN v1_task v ON v.id = t.id
JOIN module m ON m.id = v.active_module_id
SET t.active_module_id = v.active_module_id;

-- syncUserId -> active_user_id
UPDATE task t
JOIN `user` u ON u.id = JSON_VALUE(t.parameter, '$.syncUserId')
SET t.active_user_id = u.id, t.parameter = JSON_REMOVE(t.parameter, '$.syncUserId');

-- --------------------------------------------------------
-- 5. media (idea images and links)
-- --------------------------------------------------------

CREATE TABLE mig_media (
    idea_id CHAR(36) NOT NULL,
    source VARCHAR(10) NOT NULL,      -- image, link
    media_id CHAR(36) NOT NULL,
    PRIMARY KEY (idea_id, source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_media (idea_id, source, media_id)
SELECT id, 'image', UUID() FROM v1_idea WHERE image IS NOT NULL;
INSERT INTO mig_media (idea_id, source, media_id)
SELECT id, 'link', UUID() FROM v1_idea WHERE link IS NOT NULL AND TRIM(link) <> '';

INSERT INTO media (id, type, url, data, name, description, timestamp)
SELECT mm.media_id, 'image', NULL, i.image, NULL, NULL, COALESCE(i.image_timestamp, i.modification_date)
FROM mig_media mm JOIN v1_idea i ON i.id = mm.idea_id
WHERE mm.source = 'image';
INSERT INTO media (id, type, url, data, name, description, timestamp)
SELECT mm.media_id,
       CASE WHEN i.link REGEXP 'youtube\\.com|youtu\\.be|vimeo\\.com|\\.(mp4|webm|ogv)([?#]|$)' THEN 'video' ELSE 'image' END,
       TRIM(i.link), NULL, NULL, NULL, i.modification_date
FROM mig_media mm JOIN v1_idea i ON i.id = mm.idea_id
WHERE mm.source = 'link';

-- --------------------------------------------------------
-- 6. idea (real ideas, categories), idea_media, hierarchy, idea_selection
-- --------------------------------------------------------

INSERT INTO idea (id, task_id, participant_id, reference_id, state, keywords, description, color, parameter,
                  `order`, creation_date, timestamp)
SELECT i.id, i.task_id, i.participant_id, NULL, i.state, i.keywords, i.description,
       CASE WHEN CHAR_LENGTH(JSON_VALUE(i.parameter, '$.color')) <= 50 THEN JSON_VALUE(i.parameter, '$.color') END,
       CASE WHEN CHAR_LENGTH(JSON_VALUE(i.parameter, '$.color')) <= 50 THEN JSON_REMOVE(i.parameter, '$.color')
            ELSE i.parameter END,
       i.order, i.timestamp, i.modification_date
FROM v1_idea i
JOIN mig_idea k ON k.idea_id = i.id AND k.kind = 'idea';

INSERT INTO idea_media (idea_id, media_id, timestamp)
SELECT mm.idea_id, mm.media_id, i.modification_date
FROM mig_media mm
JOIN mig_idea k ON k.idea_id = mm.idea_id AND k.kind = 'idea'
JOIN v1_idea i ON i.id = mm.idea_id;

INSERT INTO hierarchy (category_idea_id, sub_idea_id, `order`, timestamp)
SELECT h.category_idea_id, h.sub_idea_id, h.order, h.modification_date
FROM v1_hierarchy h
JOIN mig_idea c ON c.idea_id = h.category_idea_id AND c.kind = 'idea'
JOIN mig_idea s ON s.idea_id = h.sub_idea_id AND s.kind = 'idea';

-- hierarchy rows that are neither a category relation nor a question -> answer relation
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'hierarchy', CONCAT(h.category_idea_id, '/', h.sub_idea_id),
       JSON_OBJECT('category_idea_id', h.category_idea_id, 'sub_idea_id', h.sub_idea_id, 'order', h.order,
                   'modification_date', h.modification_date)
FROM v1_hierarchy h
JOIN mig_idea c ON c.idea_id = h.category_idea_id
JOIN mig_idea s ON s.idea_id = h.sub_idea_id
WHERE NOT (c.kind = 'idea' AND s.kind = 'idea')
  AND NOT (c.kind = 'question' AND s.kind IN ('answer', 'free_answer') AND s.parent_id = h.category_idea_id);

-- selection -> SELECTION task
CREATE TABLE mig_task_selection (
    task_id CHAR(36) NOT NULL,
    selection_id CHAR(36) NOT NULL,
    PRIMARY KEY (task_id, selection_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO mig_task_selection (task_id, selection_id)
SELECT t.id, JSON_UNQUOTE(JSON_EXTRACT(t.parameter, '$.selectionId'))
FROM v1_task t
WHERE JSON_TYPE(JSON_EXTRACT(t.parameter, '$.selectionId')) = 'STRING';
INSERT IGNORE INTO mig_task_selection (task_id, selection_id)
SELECT t.id, JSON_UNQUOTE(JSON_EXTRACT(t.parameter, CONCAT('$.selectionId[', s.n, ']')))
FROM v1_task t
JOIN mig_seq s ON s.n < JSON_LENGTH(t.parameter, '$.selectionId')
WHERE JSON_TYPE(JSON_EXTRACT(t.parameter, '$.selectionId')) = 'ARRAY';

CREATE TABLE mig_selection (
    selection_id CHAR(36) NOT NULL PRIMARY KEY,
    task_id CHAR(36) NOT NULL,
    created TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_selection (selection_id, task_id)
SELECT s.id,
       (SELECT ts.task_id FROM mig_task_selection ts JOIN v1_task t ON t.id = ts.task_id
        WHERE ts.selection_id = s.id AND t.task_type = 'SELECTION' ORDER BY t.order, t.id LIMIT 1)
FROM v1_selection s
WHERE EXISTS (SELECT 1 FROM mig_task_selection ts JOIN v1_task t ON t.id = ts.task_id
              WHERE ts.selection_id = s.id AND t.task_type = 'SELECTION');
-- a selection without SELECTION task gets a new SELECTION task in its topic
INSERT INTO mig_selection (selection_id, task_id, created)
SELECT s.id, UUID(), 1 FROM v1_selection s WHERE s.id NOT IN (SELECT selection_id FROM mig_selection);
INSERT INTO task (id, topic_id, task_type, name, parameter, `order`, is_active, timestamp)
SELECT ms.task_id, s.topic_id, 'SELECTION', s.name, JSON_OBJECT('v1SelectionId', s.id),
       COALESCE((SELECT MAX(t.order) + 1 FROM v1_task t WHERE t.topic_id = s.topic_id), 0), 0, s.modification_date
FROM mig_selection ms JOIN v1_selection s ON s.id = ms.selection_id
WHERE ms.created = 1;
UPDATE task t
JOIN mig_selection ms ON ms.task_id = t.id AND ms.created = 0
JOIN v1_selection s ON s.id = ms.selection_id
SET t.name = s.name
WHERE t.name IS NULL OR TRIM(t.name) = '';
UPDATE task t
JOIN mig_selection ms ON ms.task_id = t.id AND ms.created = 0
JOIN v1_selection s ON s.id = ms.selection_id
SET t.parameter = JSON_SET(COALESCE(t.parameter, '{}'), '$.v1SelectionName', s.name)
WHERE t.name <> s.name;

INSERT INTO idea_selection (task_id, idea_id, `order`, timestamp)
SELECT ms.task_id, si.idea_id, si.order, si.modification_date
FROM v1_selection_idea si
JOIN mig_selection ms ON ms.selection_id = si.selection_id
JOIN mig_idea k ON k.idea_id = si.idea_id AND k.kind = 'idea';
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'selection_idea', CONCAT(si.selection_id, '/', si.idea_id),
       JSON_OBJECT('selection_id', si.selection_id, 'idea_id', si.idea_id, 'order', si.order)
FROM v1_selection_idea si
LEFT JOIN mig_idea k ON k.idea_id = si.idea_id
WHERE k.kind IS NULL OR k.kind <> 'idea';

-- --------------------------------------------------------
-- 7. question, answer (quiz family)
-- --------------------------------------------------------

INSERT INTO question (id, task_id, title, description, hint, explanation, media_id, answer_type, has_correct_answer,
                      correct_answer, dependence_question_id, dependence_answer, min_value, max_value, points,
                      `order`, parameter, creation_date, timestamp)
SELECT i.id, i.task_id, i.keywords, i.description, NULL,
       JSON_VALUE(i.parameter, '$.explanation'),
       COALESCE(img.media_id, lnk.media_id),
       COALESCE(JSON_VALUE(i.parameter, '$.questionType'), 'multiplechoice'),
       COALESCE(JSON_VALUE(i.parameter, '$.hasAnswer') IN ('true', '1'), 0),
       JSON_UNQUOTE(JSON_EXTRACT(i.parameter, '$.correctValue')),
       NULL,
       JSON_UNQUOTE(JSON_EXTRACT(i.parameter, '$.dependenceValue')),
       JSON_VALUE(i.parameter, '$.minValue'),
       JSON_VALUE(i.parameter, '$.maxValue'),
       NULL, i.order,
       JSON_MERGE_PATCH(
           CASE WHEN JSON_TYPE(COALESCE(i.parameter, '{}')) = 'OBJECT'
                THEN COALESCE(JSON_REMOVE(i.parameter, '$.questionType', '$.hasAnswer', '$.correctValue',
                                          '$.dependenceValue', '$.minValue', '$.maxValue', '$.explanation'), '{}')
                ELSE JSON_OBJECT('v1Parameter', JSON_EXTRACT(i.parameter, '$')) END,
           JSON_OBJECT('v1State', i.state),
           IF(img.media_id IS NOT NULL AND lnk.media_id IS NOT NULL, JSON_OBJECT('v1LinkMediaId', lnk.media_id), '{}'),
           IF(i.parameter IS NOT NULL AND NOT JSON_EXISTS(i.parameter, '$.questionType'),
              JSON_OBJECT('v1QuestionTypeMissing', TRUE), '{}')
       ),
       i.timestamp, i.modification_date
FROM v1_idea i
JOIN mig_idea k ON k.idea_id = i.id AND k.kind = 'question'
LEFT JOIN mig_media img ON img.idea_id = i.id AND img.source = 'image'
LEFT JOIN mig_media lnk ON lnk.idea_id = i.id AND lnk.source = 'link';

-- dependency between questions
UPDATE question q
JOIN question d ON d.id = JSON_VALUE(q.parameter, '$.dependency')
SET q.dependence_question_id = d.id, q.parameter = JSON_REMOVE(q.parameter, '$.dependency');

INSERT INTO answer (id, question_id, title, media_id, is_correct, `order`, parameter, creation_date, timestamp)
SELECT i.id, k.parent_id, LEFT(i.keywords, 500), COALESCE(img.media_id, lnk.media_id),
       COALESCE(JSON_VALUE(i.parameter, '$.isCorrect') IN ('true', '1'), 0), i.order,
       JSON_MERGE_PATCH(
           CASE WHEN JSON_TYPE(COALESCE(i.parameter, '{}')) = 'OBJECT'
                THEN COALESCE(JSON_REMOVE(i.parameter, '$.isCorrect'), '{}')
                ELSE JSON_OBJECT('v1Parameter', JSON_EXTRACT(i.parameter, '$')) END,
           JSON_OBJECT('v1State', i.state),
           IF(i.description IS NOT NULL AND i.description <> '', JSON_OBJECT('v1Description', i.description), '{}'),
           IF(CHAR_LENGTH(i.keywords) > 500, JSON_OBJECT('v1Keywords', i.keywords), '{}'),
           IF(img.media_id IS NOT NULL AND lnk.media_id IS NOT NULL, JSON_OBJECT('v1LinkMediaId', lnk.media_id), '{}')
       ),
       i.timestamp, i.modification_date
FROM v1_idea i
JOIN mig_idea k ON k.idea_id = i.id AND k.kind = 'answer'
LEFT JOIN mig_media img ON img.idea_id = i.id AND img.source = 'image'
LEFT JOIN mig_media lnk ON lnk.idea_id = i.id AND lnk.source = 'link';

-- active question of the moderated quiz flow (null = no active question)
UPDATE task t
JOIN question q ON q.id = JSON_VALUE(t.parameter, '$.activeQuestion')
SET t.active_question_id = q.id, t.parameter = JSON_REMOVE(t.parameter, '$.activeQuestion');
UPDATE task SET parameter = JSON_REMOVE(parameter, '$.activeQuestion')
WHERE JSON_TYPE(JSON_EXTRACT(parameter, '$.activeQuestion')) = 'NULL';

-- --------------------------------------------------------
-- 8. level (designed levels, shopit game instances, generated tracking levels)
-- --------------------------------------------------------

INSERT INTO level (id, task_id, participant_id, media_id, type, name, description, is_active, `order`, parameter,
                   creation_date, timestamp)
SELECT i.id, i.task_id, i.participant_id, COALESCE(img.media_id, lnk.media_id), 'design', i.keywords, i.description,
       UPPER(i.state) <> 'THUMBS_DOWN', i.order,
       JSON_MERGE_PATCH(
           CASE WHEN JSON_TYPE(COALESCE(i.parameter, '{}')) = 'OBJECT' THEN COALESCE(i.parameter, '{}')
                ELSE JSON_OBJECT('v1Parameter', JSON_EXTRACT(i.parameter, '$')) END,
           JSON_OBJECT('v1State', i.state),
           IF(img.media_id IS NOT NULL AND lnk.media_id IS NOT NULL, JSON_OBJECT('v1LinkMediaId', lnk.media_id), '{}')
       ),
       i.timestamp, i.modification_date
FROM v1_idea i
JOIN mig_idea k ON k.idea_id = i.id AND k.kind = 'level'
LEFT JOIN mig_media img ON img.idea_id = i.id AND img.source = 'image'
LEFT JOIN mig_media lnk ON lnk.idea_id = i.id AND lnk.source = 'link';

INSERT INTO level (id, task_id, participant_id, media_id, type, name, description, is_active, `order`, parameter,
                   creation_date, timestamp)
SELECT i.id, i.task_id, p.id, COALESCE(img.media_id, lnk.media_id), 'game', CONCAT('shopit ', LEFT(i.id, 8)),
       i.description, COALESCE(JSON_VALUE(i.parameter, '$.active') IN ('true', '1'), 0), i.order,
       JSON_MERGE_PATCH(
           CASE WHEN JSON_TYPE(COALESCE(i.parameter, '{}')) = 'OBJECT' THEN COALESCE(i.parameter, '{}')
                ELSE JSON_OBJECT('v1Parameter', JSON_EXTRACT(i.parameter, '$')) END,
           JSON_OBJECT('v1State', i.state, 'v1Keywords', i.keywords),
           IF(i.participant_id IS NOT NULL, JSON_OBJECT('v1ParticipantId', i.participant_id), '{}')
       ),
       i.timestamp, i.modification_date
FROM v1_idea i
JOIN mig_idea k ON k.idea_id = i.id AND k.kind = 'game'
LEFT JOIN participant p ON p.id = COALESCE(
    (SELECT p2.id FROM v1_participant p2 WHERE p2.id = i.keywords), i.participant_id)
LEFT JOIN mig_media img ON img.idea_id = i.id AND img.source = 'image'
LEFT JOIN mig_media lnk ON lnk.idea_id = i.id AND lnk.source = 'link';

-- --------------------------------------------------------
-- 9. vote (votes on ideas), level_result from highscore votes, votes without v2 target
-- --------------------------------------------------------

-- missionmap: $.points -> vote.points, the remaining keys (explanation) stay in parameter
INSERT INTO vote (id, task_id, idea_id, participant_id, rating, detail_rating, points, parameter, creation_date,
                  timestamp)
SELECT v.id, v.task_id, v.idea_id, v.participant_id, v.rating, v.detail_rating,
       CAST(JSON_VALUE(v.parameter, '$.points') AS SIGNED),
       CASE WHEN JSON_EXISTS(v.parameter, '$.points') THEN JSON_REMOVE(v.parameter, '$.points')
            ELSE v.parameter END,
       v.timestamp, v.modification_date
FROM v1_vote v
JOIN mig_idea k ON k.idea_id = v.idea_id AND k.kind = 'idea'
WHERE v.participant_id IS NOT NULL;

CREATE TABLE mig_level_vote (
    vote_id CHAR(36) NOT NULL PRIMARY KEY,
    level_id CHAR(36) NOT NULL,
    participant_id CHAR(36) NOT NULL,
    rn INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_level_vote (vote_id, level_id, participant_id, rn)
SELECT v.id, v.idea_id, v.participant_id,
       ROW_NUMBER() OVER (PARTITION BY v.idea_id, v.participant_id ORDER BY v.modification_date DESC, v.id)
FROM v1_vote v
JOIN mig_idea k ON k.idea_id = v.idea_id AND k.kind = 'level'
WHERE v.participant_id IS NOT NULL;

INSERT INTO level_result (level_id, participant_id, count, stars, points, has_won, playtime, parameter, timestamp)
SELECT v.idea_id, v.participant_id, 0, v.rating, 0, NULL, COALESCE(ROUND(v.detail_rating), 0),
       JSON_MERGE_PATCH(COALESCE(v.parameter, '{}'),
                        JSON_OBJECT('v1VoteId', v.id, 'v1VoteTimestamp', v.timestamp, 'v1DetailRating', v.detail_rating)),
       v.modification_date
FROM v1_vote v
JOIN mig_level_vote lv ON lv.vote_id = v.id AND lv.rn = 1;

-- moveit / shopit highscores: votes without idea. moveit: vehicle in $.vehicle, shopit: one highscore per participant.
-- The latest vote per participant and vehicle becomes the level_result of the generated vehicle level resp. of the
-- generated run level ('#run', shopit) of the task (inserted with the generated levels, section 11)
CREATE TABLE mig_vehicle_vote (
    vote_id CHAR(36) NOT NULL PRIMARY KEY,
    task_id CHAR(36) NOT NULL,
    participant_id CHAR(36) NOT NULL,
    vehicle VARCHAR(255) NOT NULL,
    rn INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_vehicle_vote (vote_id, task_id, participant_id, vehicle, rn)
SELECT id, task_id, participant_id, vehicle,
       ROW_NUMBER() OVER (PARTITION BY task_id, participant_id, vehicle ORDER BY modification_date DESC, id)
FROM (SELECT v.id, v.task_id, v.participant_id, v.modification_date,
             IF(mt.family = 'shopit', '#run',
                LEFT(CONCAT_WS('/', JSON_VALUE(v.parameter, '$.vehicle.category'),
                               JSON_VALUE(v.parameter, '$.vehicle.type')), 255)) AS vehicle
      FROM v1_vote v
      JOIN mig_task mt ON mt.task_id = v.task_id AND mt.family IN ('moveit', 'shopit')
      JOIN v1_participant p ON p.id = v.participant_id
      WHERE v.idea_id IS NULL
        AND (mt.family = 'shopit' OR JSON_VALUE(v.parameter, '$.vehicle.category') IS NOT NULL)) x;

-- --------------------------------------------------------
-- 10. choice_question / choice_answer (current answers of the quiz family)
-- --------------------------------------------------------

-- latest tracking step per participant and question (correctness and points)
CREATE TABLE mig_last_step (
    participant_id CHAR(36) NOT NULL,
    question_id CHAR(36) NOT NULL,
    step_id CHAR(36) NOT NULL,
    state VARCHAR(255) NULL,
    points INT NULL,
    answer LONGTEXT NULL,
    timestamp DATETIME NULL,
    PRIMARY KEY (participant_id, question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_last_step (participant_id, question_id, step_id, state, points, answer, timestamp)
SELECT participant_id, idea_id, id, state, points, answer, modification_date
FROM (SELECT s.participant_id, s.idea_id, s.id, s.state,
             JSON_VALUE(s.parameter, '$.gameplayResult.points') AS points,
             JSON_EXTRACT(s.parameter, '$.answer') AS answer, s.modification_date,
             ROW_NUMBER() OVER (PARTITION BY s.participant_id, s.idea_id
                                ORDER BY s.iteration DESC, s.step DESC, s.modification_date DESC, s.id) AS rn
      FROM v1_task_participant_iteration_step s
      JOIN mig_idea k ON k.idea_id = s.idea_id AND k.kind = 'question') x
WHERE rn = 1;

CREATE TABLE mig_choice (
    choice_id CHAR(36) NOT NULL PRIMARY KEY,
    source VARCHAR(10) NOT NULL,      -- vote, qvote, free, step
    participant_id CHAR(36) NOT NULL,
    question_id CHAR(36) NOT NULL,
    value TEXT NULL,
    creation_date DATETIME NULL,
    timestamp DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- a) chosen answers (votes on answers): one choice per participant and question
INSERT INTO mig_choice (choice_id, source, participant_id, question_id, value, creation_date, timestamp)
SELECT MIN(v.id), 'vote', v.participant_id, k.parent_id, NULL, MIN(v.timestamp), MAX(v.modification_date)
FROM v1_vote v
JOIN mig_idea k ON k.idea_id = v.idea_id AND k.kind = 'answer'
WHERE v.participant_id IS NOT NULL
GROUP BY v.participant_id, k.parent_id;

-- b) votes directly on a question (rating without answer options)
INSERT INTO mig_choice (choice_id, source, participant_id, question_id, value, creation_date, timestamp)
SELECT v.id, 'qvote', v.participant_id, v.idea_id, CAST(v.rating AS CHAR), v.timestamp, v.modification_date
FROM v1_vote v
JOIN mig_idea k ON k.idea_id = v.idea_id AND k.kind = 'question'
WHERE v.participant_id IS NOT NULL;

-- c) free answers (text, number, slider ...)
INSERT INTO mig_choice (choice_id, source, participant_id, question_id, value, creation_date, timestamp)
SELECT i.id, 'free', i.participant_id, k.parent_id, i.keywords, i.timestamp, i.modification_date
FROM v1_idea i
JOIN mig_idea k ON k.idea_id = i.id AND k.kind = 'free_answer';

-- d) answers that only exist in the tracking (no vote / free answer)
INSERT INTO mig_choice (choice_id, source, participant_id, question_id, value, creation_date, timestamp)
SELECT UUID(), 'step', ls.participant_id, ls.question_id,
       CASE WHEN JSON_TYPE(ls.answer) IN ('ARRAY', 'OBJECT') THEN NULL ELSE JSON_UNQUOTE(ls.answer) END,
       ls.timestamp, ls.timestamp
FROM mig_last_step ls
WHERE NOT EXISTS (SELECT 1 FROM mig_choice c WHERE c.participant_id = ls.participant_id
                  AND c.question_id = ls.question_id);

INSERT INTO choice_question (id, participant_id, question_id, value, hints, is_correct, points, creation_date, timestamp)
SELECT c.choice_id, c.participant_id, c.question_id, c.value, 0,
       -- free answers carry their own result ($.isCorrect of the answer idea), otherwise the tracking state
       CASE
           WHEN JSON_EXISTS(fi.parameter, '$.isCorrect') THEN JSON_VALUE(fi.parameter, '$.isCorrect') IN ('true', '1')
           ELSE CASE UPPER(ls.state) WHEN 'CORRECT' THEN 1 WHEN 'WRONG' THEN 0 ELSE NULL END
       END,
       COALESCE(ls.points, 0), c.creation_date, c.timestamp
FROM mig_choice c
LEFT JOIN v1_idea fi ON fi.id = c.choice_id AND c.source = 'free' AND JSON_VALID(fi.parameter)
LEFT JOIN mig_last_step ls ON ls.participant_id = c.participant_id AND ls.question_id = c.question_id;

-- chosen answers of a)
INSERT INTO choice_answer (choice_id, answer_id, rating, detail_rating, timestamp)
SELECT c.choice_id, v.idea_id, v.rating, v.detail_rating, v.modification_date
FROM (SELECT v.*, ROW_NUMBER() OVER (PARTITION BY v.participant_id, v.idea_id ORDER BY v.modification_date DESC, v.id) rn
      FROM v1_vote v) v
JOIN mig_idea k ON k.idea_id = v.idea_id AND k.kind = 'answer'
JOIN mig_choice c ON c.source = 'vote' AND c.participant_id = v.participant_id AND c.question_id = k.parent_id
WHERE v.rn = 1;

-- chosen answers of d) (answer ids stored in the tracking step)
INSERT IGNORE INTO choice_answer (choice_id, answer_id, rating, detail_rating, timestamp)
SELECT c.choice_id, a.id, s.n, NULL, ls.timestamp
FROM mig_choice c
JOIN mig_last_step ls ON ls.participant_id = c.participant_id AND ls.question_id = c.question_id
JOIN mig_seq s ON s.n < JSON_LENGTH(ls.answer)
JOIN answer a ON a.id = JSON_UNQUOTE(JSON_EXTRACT(ls.answer, CONCAT('$[', s.n, ']'))) AND a.question_id = c.question_id
WHERE c.source = 'step' AND JSON_TYPE(ls.answer) = 'ARRAY';

-- votes without own v2 row: keep the complete row
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'vote', v.id,
       JSON_OBJECT('reason', CASE
                       WHEN v.participant_id IS NULL OR v.idea_id IS NULL THEN 'missing participant or idea'
                       WHEN k.kind = 'level' THEN 'older highscore of the same participant and level'
                       WHEN k.kind = 'answer' THEN 'duplicate vote on the same answer'
                       ELSE CONCAT('vote on ', COALESCE(k.kind, 'unknown idea'))
                   END,
                   'task_id', v.task_id, 'participant_id', v.participant_id, 'idea_id', v.idea_id,
                   'rating', v.rating, 'detail_rating', v.detail_rating,
                   'parameter', JSON_EXTRACT(COALESCE(v.parameter, 'null'), '$'),
                   'timestamp', v.timestamp, 'modification_date', v.modification_date)
FROM v1_vote v
LEFT JOIN mig_idea k ON k.idea_id = v.idea_id
WHERE v.id NOT IN (SELECT vote_id FROM mig_vehicle_vote WHERE rn = 1)
  AND (v.participant_id IS NULL OR v.idea_id IS NULL
   OR k.kind IS NULL OR k.kind IN ('free_answer', 'game', 'raffle')
   OR (k.kind = 'level' AND v.id NOT IN (SELECT vote_id FROM mig_level_vote WHERE rn = 1))
   OR (k.kind = 'answer' AND v.id NOT IN (
        SELECT x.id FROM (SELECT id, ROW_NUMBER() OVER (PARTITION BY participant_id, idea_id
                                                         ORDER BY modification_date DESC, id) rn
                          FROM v1_vote) x WHERE x.rn = 1)));
-- vote parameters of choices (quiz votes normally have none)
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'vote', v.id, JSON_OBJECT('parameter', JSON_EXTRACT(v.parameter, '$'), 'choice_id', c.choice_id)
FROM v1_vote v
JOIN mig_idea k ON k.idea_id = v.idea_id AND k.kind IN ('answer', 'question')
JOIN mig_choice c ON c.participant_id = v.participant_id
     AND c.question_id = IF(k.kind = 'answer', k.parent_id, v.idea_id) AND c.source IN ('vote', 'qvote')
WHERE v.parameter IS NOT NULL AND NOT (JSON_TYPE(v.parameter) IN ('OBJECT', 'ARRAY') AND JSON_LENGTH(v.parameter) = 0)
  AND v.id NOT IN (SELECT row_id FROM migration_leftover WHERE table_name = 'vote')
  AND (k.kind = 'answer' OR v.detail_rating IS NULL);
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'vote', v.id, JSON_OBJECT('detail_rating', v.detail_rating, 'parameter', JSON_EXTRACT(COALESCE(v.parameter, 'null'), '$'),
                                 'choice_id', v.id)
FROM v1_vote v
JOIN mig_idea k ON k.idea_id = v.idea_id AND k.kind = 'question'
WHERE v.detail_rating IS NOT NULL AND v.id NOT IN (SELECT row_id FROM migration_leftover WHERE table_name = 'vote');

-- free answers: description and media
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'choice_question', i.id,
       JSON_OBJECT('description', i.description, 'state', i.state, 'order', i.order,
                   'parameter', JSON_EXTRACT(COALESCE(i.parameter, 'null'), '$'),
                   'media', JSON_EXTRACT(COALESCE((SELECT CONCAT('[', GROUP_CONCAT(JSON_QUOTE(mm.media_id)), ']')
                                                   FROM mig_media mm WHERE mm.idea_id = i.id), '[]'), '$'))
FROM v1_idea i
JOIN mig_idea k ON k.idea_id = i.id AND k.kind = 'free_answer'
WHERE (i.description IS NOT NULL AND i.description <> '')
   OR EXISTS (SELECT 1 FROM mig_media mm WHERE mm.idea_id = i.id)
   OR (i.parameter IS NOT NULL AND NOT (JSON_TYPE(i.parameter) IN ('OBJECT', 'ARRAY') AND JSON_LENGTH(i.parameter) = 0));

-- --------------------------------------------------------
-- 11. tracking: task_participant_iteration / _step -> level_trace
-- --------------------------------------------------------

CREATE TABLE mig_trace (
    id CHAR(36) NOT NULL PRIMARY KEY,
    task_id CHAR(36) NOT NULL,
    participant_id CHAR(36) NOT NULL,
    run INT NOT NULL,
    step INT NULL,
    state VARCHAR(255) NULL,
    parameter LONGTEXT NULL,
    timestamp DATETIME NOT NULL,
    family VARCHAR(20) NOT NULL,
    level_id CHAR(36) NULL,
    idea_id CHAR(36) NULL,
    question_id CHAR(36) NULL,
    vehicle VARCHAR(255) NULL,
    KEY mig_trace_run (task_id, participant_id, run)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mig_trace (id, task_id, participant_id, run, step, state, parameter, timestamp, family, level_id, vehicle)
SELECT it.id, it.task_id, it.participant_id, it.iteration, NULL, it.state, it.parameter, it.modification_date, mt.family,
       CASE WHEN mt.family = 'design' THEN
           (SELECT l.id FROM level l WHERE l.type = 'design' AND l.task_id = it.task_id
              AND l.id = COALESCE(JSON_VALUE(it.parameter, '$.level.id'), JSON_VALUE(it.parameter, '$.levelId')))
       END,
       CASE WHEN mt.family = 'moveit' AND JSON_EXISTS(it.parameter, '$.vehicle') THEN
           LEFT(CONCAT_WS('/', JSON_VALUE(it.parameter, '$.vehicle.category'), JSON_VALUE(it.parameter, '$.vehicle.type')), 255)
       END
FROM v1_task_participant_iteration it
JOIN mig_task mt ON mt.task_id = it.task_id;

INSERT INTO mig_trace (id, task_id, participant_id, run, step, state, parameter, timestamp, family, level_id, idea_id,
                       question_id, vehicle)
SELECT s.id, s.task_id, s.participant_id, s.iteration, s.step, s.state, s.parameter, s.modification_date, mt.family,
       CASE WHEN k.kind = 'level' THEN s.idea_id END,
       CASE WHEN k.kind = 'idea' THEN s.idea_id END,
       CASE WHEN k.kind = 'question' THEN s.idea_id END,
       CASE WHEN mt.family = 'moveit' AND JSON_EXISTS(s.parameter, '$.vehicle') THEN
           LEFT(CONCAT_WS('/', JSON_VALUE(s.parameter, '$.vehicle.category'), JSON_VALUE(s.parameter, '$.vehicle.type')), 255)
       END
FROM v1_task_participant_iteration_step s
JOIN mig_task mt ON mt.task_id = s.task_id
LEFT JOIN mig_idea k ON k.idea_id = s.idea_id;

-- run without level: level resp. vehicle of its first step
CREATE TABLE mig_run_first (
    task_id CHAR(36) NOT NULL,
    participant_id CHAR(36) NOT NULL,
    run INT NOT NULL,
    level_id CHAR(36) NULL,
    vehicle VARCHAR(255) NULL,
    PRIMARY KEY (task_id, participant_id, run)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_run_first (task_id, participant_id, run, level_id, vehicle)
SELECT task_id, participant_id, run,
       SUBSTRING(MIN(CASE WHEN level_id IS NOT NULL THEN CONCAT(LPAD(step, 10, '0'), level_id) END), 11),
       SUBSTRING(MIN(CASE WHEN vehicle IS NOT NULL THEN CONCAT(LPAD(step, 10, '0'), vehicle) END), 11)
FROM mig_trace
WHERE step IS NOT NULL
GROUP BY task_id, participant_id, run;
UPDATE mig_trace t
JOIN mig_run_first f ON f.task_id = t.task_id AND f.participant_id = t.participant_id AND f.run = t.run
SET t.level_id = COALESCE(t.level_id, f.level_id), t.vehicle = COALESCE(t.vehicle, f.vehicle)
WHERE t.step IS NULL;

-- step without level: level resp. vehicle of its run
CREATE TABLE mig_run_level (
    task_id CHAR(36) NOT NULL,
    participant_id CHAR(36) NOT NULL,
    run INT NOT NULL,
    level_id CHAR(36) NULL,
    vehicle VARCHAR(255) NULL,
    PRIMARY KEY (task_id, participant_id, run)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO mig_run_level (task_id, participant_id, run, level_id, vehicle)
SELECT task_id, participant_id, run, level_id, vehicle FROM mig_trace WHERE step IS NULL;
UPDATE mig_trace t
JOIN mig_run_level r ON r.task_id = t.task_id AND r.participant_id = t.participant_id AND r.run = t.run
SET t.level_id = COALESCE(t.level_id, r.level_id), t.vehicle = COALESCE(t.vehicle, r.vehicle)
WHERE t.step IS NOT NULL;

-- generated levels: vehicle type (moveit) and one generic "run" level per task
CREATE TABLE mig_generated_level (
    task_id CHAR(36) NOT NULL,
    gkey VARCHAR(255) NOT NULL,
    level_id CHAR(36) NOT NULL,
    PRIMARY KEY (task_id, gkey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_generated_level (task_id, gkey, level_id)
SELECT task_id, vehicle, UUID()
FROM (SELECT DISTINCT task_id, vehicle FROM mig_trace WHERE level_id IS NULL AND vehicle IS NOT NULL) v;
INSERT IGNORE INTO mig_generated_level (task_id, gkey, level_id)
SELECT task_id, vehicle, UUID()
FROM (SELECT DISTINCT task_id, vehicle FROM mig_vehicle_vote WHERE rn = 1) v;
INSERT IGNORE INTO mig_generated_level (task_id, gkey, level_id)
SELECT task_id, '#run', UUID()
FROM (SELECT DISTINCT task_id FROM mig_trace WHERE level_id IS NULL AND vehicle IS NULL) r;

INSERT INTO level (id, task_id, participant_id, type, name, description, is_active, `order`, parameter, creation_date, timestamp)
SELECT g.level_id, g.task_id, NULL,
       IF(g.gkey = '#run', 'run', 'vehicle'),
       IF(g.gkey = '#run', COALESCE(mt.module_name, 'run'), g.gkey),
       NULL, 1, 0,
       IF(g.gkey = '#run', JSON_OBJECT('generated', 'v1-migration'),
          JSON_OBJECT('generated', 'v1-migration', 'vehicle',
                      JSON_OBJECT('category', SUBSTRING_INDEX(g.gkey, '/', 1),
                                  'type', IF(LOCATE('/', g.gkey) > 0, SUBSTRING(g.gkey, LOCATE('/', g.gkey) + 1), NULL)))),
       COALESCE((SELECT MIN(t.timestamp) FROM mig_trace t WHERE t.task_id = g.task_id),
                (SELECT MIN(v.timestamp) FROM v1_vote v WHERE v.task_id = g.task_id), NOW()),
       COALESCE((SELECT MAX(t.timestamp) FROM mig_trace t WHERE t.task_id = g.task_id),
                (SELECT MAX(v.modification_date) FROM v1_vote v WHERE v.task_id = g.task_id), NOW())
FROM mig_generated_level g
JOIN mig_task mt ON mt.task_id = g.task_id;

UPDATE mig_trace t
JOIN mig_generated_level g ON g.task_id = t.task_id AND g.gkey = t.vehicle
SET t.level_id = g.level_id
WHERE t.level_id IS NULL;

-- moveit / shopit highscore votes -> level_result of the vehicle / run level (stars = rating, parameter = highscore)
INSERT INTO level_result (level_id, participant_id, count, stars, points, has_won, playtime, parameter, timestamp)
SELECT g.level_id, vv.participant_id, 0, v.rating, 0, NULL, 0,
       JSON_MERGE_PATCH(COALESCE(v.parameter, '{}'),
                        JSON_OBJECT('v1VoteId', v.id, 'v1VoteTimestamp', v.timestamp, 'v1DetailRating', v.detail_rating)),
       v.modification_date
FROM mig_vehicle_vote vv
JOIN v1_vote v ON v.id = vv.vote_id
JOIN mig_generated_level g ON g.task_id = vv.task_id AND g.gkey = vv.vehicle
WHERE vv.rn = 1;
UPDATE mig_trace t
JOIN mig_generated_level g ON g.task_id = t.task_id AND g.gkey = '#run'
SET t.level_id = g.level_id
WHERE t.level_id IS NULL;

INSERT INTO level_trace (id, level_id, participant_id, run, step, idea_id, question_id, state, stars, points, playtime,
                         has_won, parameter, timestamp)
SELECT t.id, t.level_id, t.participant_id, t.run, t.step, t.idea_id, t.question_id,
       LOWER(COALESCE(t.state, 'in_progress')),
       COALESCE(ROUND(JSON_VALUE(t.parameter, '$.gameplayResult.stars')), ROUND(JSON_VALUE(t.parameter, '$.stars')), 0),
       COALESCE(ROUND(JSON_VALUE(t.parameter, '$.gameplayResult.points')), 0),
       COALESCE(ROUND(JSON_VALUE(t.parameter, '$.time')), ROUND(JSON_VALUE(t.parameter, '$.playTime')), 0),
       CASE UPPER(t.state) WHEN 'WIN' THEN 1 WHEN 'LOOS' THEN 0 ELSE NULL END,
       t.parameter, t.timestamp
FROM mig_trace t;

-- level_result from the traces of designed levels (highscore votes were inserted before)
INSERT INTO level_result (level_id, participant_id, count, stars, points, has_won, playtime, parameter, timestamp)
SELECT lt.level_id, lt.participant_id, COUNT(*), MAX(lt.stars), MAX(lt.points),
       MAX(CASE lt.state WHEN 'correct' THEN 1 WHEN 'win' THEN 1 ELSE 0 END),
       COALESCE(MIN(NULLIF(lt.playtime, 0)), 0), NULL, MAX(lt.timestamp)
FROM level_trace lt
JOIN level l ON l.id = lt.level_id AND l.type = 'design'
WHERE lt.step IS NOT NULL
GROUP BY lt.level_id, lt.participant_id
ON DUPLICATE KEY UPDATE
    count = VALUES(count),
    stars = GREATEST(level_result.stars, VALUES(stars)),
    points = GREATEST(level_result.points, VALUES(points)),
    has_won = VALUES(has_won),
    timestamp = GREATEST(level_result.timestamp, VALUES(timestamp));

-- coolit highscores of v1 votes saved before moleculeHitCount & co. were added to the vote:
-- take the counters from the trace step of the highscore run (same normalisedTime)
UPDATE level_result r
JOIN (
    SELECT r2.level_id, r2.participant_id, MIN(t.id) AS trace_id
    FROM level_result r2
    JOIN level_trace t ON t.level_id = r2.level_id AND t.participant_id = r2.participant_id
    WHERE JSON_VALUE(r2.parameter, '$.normalisedTime') IS NOT NULL
      AND JSON_VALUE(r2.parameter, '$.moleculeHitCount') IS NULL
      AND JSON_VALUE(t.parameter, '$.state.moleculeHitCount') IS NOT NULL
      AND ABS(JSON_VALUE(t.parameter, '$.state.normalisedTime') - JSON_VALUE(r2.parameter, '$.normalisedTime')) < 0.01
    GROUP BY r2.level_id, r2.participant_id
) m ON m.level_id = r.level_id AND m.participant_id = r.participant_id
JOIN level_trace t ON t.id = m.trace_id
SET r.parameter = JSON_SET(r.parameter,
    '$.moleculeHitCount', JSON_VALUE(t.parameter, '$.state.moleculeHitCount') + 0,
    '$.moleculeDecreaseCount', JSON_VALUE(t.parameter, '$.state.moleculeDecreaseCount') + 0,
    '$.moleculeMovedCount', JSON_VALUE(t.parameter, '$.state.moleculeMovedCount') + 0,
    '$.moleculeEmitCount', JSON_VALUE(t.parameter, '$.state.moleculeEmitCount') + 0);

-- --------------------------------------------------------
-- 12. task_state (+ raffle winners), task_input
-- --------------------------------------------------------

INSERT INTO task_state (task_id, participant_id, call_count, result_count, stars, points, is_finished, has_won,
                        parameter, timestamp)
SELECT s.task_id, s.participant_id, s.count, 0,
       COALESCE(ROUND(JSON_VALUE(s.parameter, '$.gameplayResult.stars')), 0),
       COALESCE(ROUND(JSON_VALUE(s.parameter, '$.gameplayResult.points')), 0),
       UPPER(COALESCE(s.state, '')) = 'FINISHED', NULL,
       CASE
           WHEN UPPER(COALESCE(s.state, 'IN_PROGRESS')) NOT IN ('IN_PROGRESS', 'FINISHED')
               THEN JSON_SET(COALESCE(s.rest_parameter, '{}'), '$.v1State', s.state)
           ELSE s.rest_parameter
       END,
       s.modification_date
-- MariaDB: JSON_REMOVE returns NULL if the parent of a nested path is missing,
-- so stars / points are only removed if there is a gameplayResult
FROM (SELECT v.*,
             IF(JSON_EXISTS(v.parameter, '$.gameplayResult'),
                JSON_REMOVE(v.parameter, '$.gameplayResult.stars', '$.gameplayResult.points'),
                v.parameter) AS rest_parameter
      FROM v1_task_participant_state v) s;

INSERT INTO task_state (task_id, participant_id, call_count, result_count, stars, points, is_finished, has_won,
                        parameter, timestamp)
SELECT i.task_id, p.id, 0, 0, 0, 0, 0, 1,
       JSON_MERGE_PATCH(
           CASE WHEN JSON_TYPE(COALESCE(i.parameter, '{}')) = 'OBJECT' THEN COALESCE(i.parameter, '{}')
                ELSE JSON_OBJECT('v1Parameter', JSON_EXTRACT(i.parameter, '$')) END,
           JSON_OBJECT('v1RaffleIdeaId', i.id, 'v1State', i.state, 'v1Description', i.description)
       ),
       i.modification_date
FROM v1_idea i
JOIN mig_idea k ON k.idea_id = i.id AND k.kind = 'raffle'
JOIN participant p ON p.id = COALESCE((SELECT p2.id FROM v1_participant p2 WHERE p2.id = i.keywords), i.participant_id)
ON DUPLICATE KEY UPDATE
    has_won = 1,
    parameter = JSON_MERGE_PATCH(COALESCE(task_state.parameter, '{}'), VALUES(parameter));
-- raffle ideas without a known participant: keep the row
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'raffle', i.id, JSON_OBJECT('task_id', i.task_id, 'keywords', i.keywords, 'participant_id', i.participant_id,
                                   'description', i.description, 'state', i.state,
                                   'parameter', JSON_EXTRACT(COALESCE(i.parameter, 'null'), '$'))
FROM v1_idea i
JOIN mig_idea k ON k.idea_id = i.id AND k.kind = 'raffle'
WHERE NOT EXISTS (SELECT 1 FROM participant p
                  WHERE p.id = COALESCE((SELECT p2.id FROM v1_participant p2 WHERE p2.id = i.keywords), i.participant_id));

UPDATE task_state ts
JOIN (SELECT task_id, participant_id, SUM(result_count) AS result_count
      FROM task_participant_info GROUP BY task_id, participant_id) i
    ON i.task_id = ts.task_id AND i.participant_id = ts.participant_id
SET ts.result_count = i.result_count;

-- task inputs (parameter.input[])
CREATE TABLE mig_input (
    task_id CHAR(36) NOT NULL,
    n INT NOT NULL,
    entry LONGTEXT NOT NULL,
    view_type VARCHAR(50) NULL,
    view_id CHAR(36) NULL,
    input_task_id CHAR(36) NULL,
    input_idea_id CHAR(36) NULL,
    PRIMARY KEY (task_id, n)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mig_input (task_id, n, entry, view_type, view_id)
SELECT t.id, s.n, JSON_EXTRACT(t.parameter, CONCAT('$.input[', s.n, ']')),
       UPPER(JSON_VALUE(t.parameter, CONCAT('$.input[', s.n, '].view.type'))),
       JSON_VALUE(t.parameter, CONCAT('$.input[', s.n, '].view.id'))
FROM v1_task t
JOIN mig_seq s ON s.n < JSON_LENGTH(t.parameter, '$.input')
WHERE JSON_TYPE(JSON_EXTRACT(t.parameter, '$.input')) = 'ARRAY';

UPDATE mig_input i JOIN task t ON t.id = i.view_id
SET i.input_task_id = t.id
WHERE i.view_type IN ('TASK', 'VOTE');
UPDATE mig_input i JOIN mig_selection ms ON ms.selection_id = i.view_id
SET i.input_task_id = ms.task_id
WHERE i.view_type = 'SELECTION';
UPDATE mig_input i JOIN idea d ON d.id = i.view_id
SET i.input_task_id = d.task_id, i.input_idea_id = d.id
WHERE i.view_type = 'HIERARCHY';

INSERT INTO task_input (id, task_id, input_task_id, input_idea_id, max_count, filter, `order`, timestamp)
SELECT UUID(), i.task_id, i.input_task_id, i.input_idea_id,
       JSON_VALUE(i.entry, '$.maxCount'),
       CASE WHEN JSON_EXISTS(i.entry, '$.filter') THEN JSON_EXTRACT(i.entry, '$.filter') END,
       JSON_UNQUOTE(JSON_EXTRACT(i.entry, '$.order')),
       t.modification_date
FROM mig_input i
JOIN v1_task t ON t.id = i.task_id
WHERE i.input_task_id IS NOT NULL;

-- selections referenced by non SELECTION tasks (selectionId array) are inputs as well
INSERT INTO task_input (id, task_id, input_task_id, input_idea_id, max_count, filter, `order`, timestamp)
SELECT UUID(), ts.task_id, ms.task_id, NULL, NULL, NULL, NULL, t.modification_date
FROM mig_task_selection ts
JOIN mig_selection ms ON ms.selection_id = ts.selection_id
JOIN v1_task t ON t.id = ts.task_id
WHERE ts.task_id <> ms.task_id
  AND NOT EXISTS (SELECT 1 FROM mig_input i WHERE i.task_id = ts.task_id AND i.input_task_id = ms.task_id);

-- unresolved inputs and additional keys of an input entry
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'task_input', CONCAT(i.task_id, '/', i.n),
       JSON_OBJECT('reason', 'input target not found', 'entry', JSON_EXTRACT(i.entry, '$'))
FROM mig_input i WHERE i.input_task_id IS NULL;
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'task_input', CONCAT(i.task_id, '/', i.n), JSON_OBJECT('entry', JSON_EXTRACT(x, '$'))
FROM (SELECT i.*, JSON_REMOVE(i.entry, '$.view', '$.maxCount', '$.filter', '$.order') AS x FROM mig_input i) i
WHERE i.input_task_id IS NOT NULL AND JSON_TYPE(x) = 'OBJECT' AND JSON_LENGTH(x) > 0;
-- selectionId of tasks without a v1 selection row
INSERT INTO migration_leftover (table_name, row_id, parameter)
SELECT 'task_selection', CONCAT(ts.task_id, '/', ts.selection_id),
       JSON_OBJECT('reason', 'selection not found', 'selection_id', ts.selection_id)
FROM mig_task_selection ts
WHERE NOT EXISTS (SELECT 1 FROM mig_selection ms WHERE ms.selection_id = ts.selection_id);

-- --------------------------------------------------------
-- 13. cleanup
-- --------------------------------------------------------

-- remaining references in parameter that could not be resolved stay in parameter (no data loss)
SET SESSION sql_mode = @old_sql_mode;
