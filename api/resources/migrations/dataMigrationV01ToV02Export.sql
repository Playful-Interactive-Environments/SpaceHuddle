SELECT
    id,
    username,
    password,
    role,
    confirmed,
    JSON_UNQUOTE(
        JSON_EXTRACT(parameter, '$.locale')
    ) AS language,
    IFNULL(
        JSON_UNQUOTE(
            JSON_EXTRACT(parameter, '$.invited')
        ),
        0
    ) AS invited,
    creation_date,
    modification_date as timestamp
FROM
    `user`;

select
    user_id,
    step,
    type,
    `order`,
    modification_date as timestamp
from `tutorial`;

SELECT
    id,
    title,
    description,
    theme,
    connection_key,
    null as public_screen_task_id,
    max_participants,
    topic_activation,
    visibility,
    allow_anonymous,
    1 AS calculate_points,
    IFNULL(
        JSON_UNQUOTE(
            JSON_EXTRACT(parameter, '$.startingPoints')
        ),
        0
    ) AS start_points,
    0 as allow_participant_customization,
    expiration_date,
    creation_date,
    modification_date AS TIMESTAMP
FROM `session`;

SELECT
    id AS session_id,
    SUBJECT AS NAME,
    modification_date AS TIMESTAMP
FROM `session` AS
    session_tag
WHERE SUBJECT IS NOT NULL;

SELECT
    `participant`.`user_id` AS id,
    id AS session_id,
    CONCAT(
        connection_key,
        '.',
        UPPER(SUBSTRING(MD5(RAND()),
                        1,
                        8))) AS browser_key,
    'active' AS state,
    CASE WHEN role = 'OWNER' THEN '#000000' ELSE CONCAT(
        '#',
        LPAD(HEX(FLOOR(RAND() * 256)),
             2,
             '0'),
        LPAD(HEX(FLOOR(RAND() * 256)),
             2,
             '0'),
        LPAD(HEX(FLOOR(RAND() * 256)),
             2,
             '0'))
        END AS color,
    CASE WHEN role = 'OWNER' THEN 'user-tie' WHEN role = 'FACILITATOR' THEN 'user-ninja' ELSE 'user'
        END AS symbol,
    NULL AS LANGUAGE,
    NULL AS nickname,
    NULL AS media_id,
    0 AS points_earned,
    0 AS points_spent,
    SUBSTRING(SHA2('127.0.0.1', 256),
        1,
        60) AS ip_hash,
    participant.modification_date AS TIMESTAMP
FROM
    `session`
    INNER JOIN `session_role` AS participant
ON
    `participant`.`session_id` = `session`.`id`
UNION ALL
SELECT
    id,
    session_id,
    browser_key,
    state,
    color,
    symbol,
    JSON_UNQUOTE(
        JSON_EXTRACT(parameter, '$.locale')
    ) AS LANGUAGE,
    NULL AS nickname,
    NULL AS media_id,
    participant.points_earned,
    participant.points_spent,
    ip_hash,
    modification_date AS TIMESTAMP
FROM
    `participant` as p
    INNER JOIN(
    SELECT participant_id,
    SUM(
    JSON_UNQUOTE(
    JSON_EXTRACT(
    parameter,
    '$.gameplayResult.points'
    )
    )
    ) AS points_earned,
    SUM(
    JSON_UNQUOTE(
    JSON_EXTRACT(
    parameter,
    '$.gameplayResult.pointsSpent'
    )
    )
    ) AS points_spent
    FROM
    `task_participant_state`
    GROUP BY
    participant_id
    ) AS participant
ON
    participant.participant_id = p.id;

SELECT
    session_id,
    user_id,
    user_id AS participant_id,
    role,
    modification_date AS TIMESTAMP
FROM
    `session_role`;

select
    participant_id,
    step,
    type,
    `order`,
    modification_date as timestamp
FROM tutorial_participant;

SELECT
    id,
    session_id,
    title,
    description,
    `order`,
    CASE WHEN state  = 'ACTIVE' THEN 1 ELSE 0 END AS is_active,
    NULL AS active_task_id,
    modification_date AS TIMESTAMP
FROM
    `topic`;

SELECT
    id,
    topic_id,
    task_type,
    name,
    description,
    keywords,
    JSON_REMOVE(parameter, '$.input') as parameter,
    `order`,
    CASE WHEN state  = 'ACTIVE' THEN 1 ELSE 0 END AS is_active,
    dependenceStart as dependence_start,
    dependenceDuration as dependence_duration,
    expiration_time,
    null as active_user_id,
    modification_date as timestamp
FROM
    `task`;

SELECT
    UUID() AS id, task_id, input_id AS input_task_id, NULL AS input_idea_id, max_count, filter, `order`, CURRENT_TIMESTAMP() AS TIMESTAMP
FROM
    `task_input`
WHERE
    input_type = 'TASK' OR input_type = 'VOTE'
UNION ALL
SELECT
    UUID() AS id, task_input.task_id, selection.task_id AS input_task_id, null AS input_idea_id, max_count, filter, `order`, CURRENT_TIMESTAMP() AS TIMESTAMP
FROM
    `task_input`
    INNER JOIN (SELECT
    id as task_id,
    JSON_UNQUOTE(
    JSON_EXTRACT(parameter, '$.selectionId')
    ) AS selection_id
    FROM
    `task`
    WHERE
    parameter LIKE '%selectionId%') selection ON selection.selection_id = task_input.input_id
WHERE
    input_type = 'SELECTION'
UNION ALL
SELECT
    UUID() AS id, task_input.task_id, idea.task_id AS input_task_id, input_id AS input_idea_id, max_count, filter, `task_input`.`order`, CURRENT_TIMESTAMP() AS TIMESTAMP
FROM
    `task_input`
    INNER JOIN idea ON idea.id = task_input.input_id
WHERE
    input_type = 'HIERARCHY';

SELECT
    id,
    task_id,
    module_name AS NAME,
    `order`,
    CASE WHEN module_name = 'visualisation_master' OR module_name = 'game' THEN 0 ELSE 1
        END AS is_main,
    sync_public_participant,
    parameter,
    modification_date AS TIMESTAMP
FROM
    `module`;

SELECT
    task_id,
    participant_id,
    COUNT AS call_count,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            parameter,
            '$.gameplayResult.playCount'
        )
    ) AS result_count,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            parameter,
            '$.gameplayResult.stars'
        )
    ) AS stars,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            parameter,
            '$.gameplayResult.points'
        )
    ) AS points,
    CASE WHEN state = 'FINISHED' THEN 1 ELSE 0
        END AS is_finished,
    CASE WHEN EXISTS(
        SELECT
            1
        FROM
            task_participant_iteration AS i
        WHERE
            i.task_id = task_state.task_id AND i.participant_id = task_state.participant_id AND i.state = 'WIN'
    ) THEN 1 ELSE 0
        END AS has_won,
    REPLACE
    (
        REPLACE
        (
            REPLACE
            (
                JSON_REMOVE(parameter, '$.gameplayResult'),
                'playerTypeValues',
                'resultTypeValues'
            ),
            'playerTypeExceptions',
            'resultTypeExceptions'
        ),
        'playerTypes',
        'resultTypes'
    ) AS parameter,
    modification_date AS TIMESTAMP
FROM
    `task_participant_state` AS task_state;

SELECT level
           .id,
       level.task_id,
       level.participant_id,
       level.keywords AS NAME,
       level.description,
       CASE WHEN JSON_UNQUOTE(
                     JSON_EXTRACT(level.parameter, '$.state')
                 ) = 'approved' THEN 1 ELSE 0
           END AS is_active,
       level.order,
       JSON_REMOVE(level.parameter, '$.state') AS parameter,
       level.modification_date AS timestampe
FROM
    idea AS level
        INNER JOIN task ON task.id = level.task_id
WHERE
    task.task_type = 'PLAYING' AND EXISTS(
    SELECT
        1
    FROM
        module
    WHERE
        module.task_id = task.id AND(
        module_name = 'coolit' OR module_name = 'findit'
        )
)
UNION ALL
SELECT
    MIN(LEVEL.id) AS id,
    LEVEL.task_id,
    NULL AS participant_id,
    CONCAT(
        JSON_UNQUOTE(
            JSON_EXTRACT(
                LEVEL.parameter,
                '$.vehicle.category'
            )
        ),
        ' ',
        JSON_UNQUOTE(
            JSON_EXTRACT(
                LEVEL.parameter,
                '$.vehicle.type'
            )
        )
    ) AS NAME,
    NULL AS description,
    1 AS is_active,
    0 AS `order`,
    JSON_EXTRACT(LEVEL.parameter, '$.vehicle') AS parameter,
    task.modification_date AS TIMESTAMP
FROM
    task_participant_iteration_step AS LEVEL
    INNER JOIN task ON task.id = LEVEL.task_id
WHERE
    task.task_type = 'PLAYING' AND EXISTS(
    SELECT
    1
    FROM
    module
    WHERE
    module.task_id = task.id AND(module_name = 'moveit')
    )
GROUP BY LEVEL
    .task_id,
    JSON_EXTRACT(LEVEL.parameter, '$.vehicle')
UNION ALL
SELECT
    MIN(LEVEL.id) AS id,
    LEVEL.task_id,
    NULL AS participant_id,
    'shop it' AS NAME,
    NULL AS description,
    1 AS is_active,
    0 AS `order`,
    '{}' AS parameter,
    task.modification_date AS TIMESTAMP
FROM
    task_participant_iteration_step AS LEVEL
    INNER JOIN task ON task.id = LEVEL.task_id
WHERE
    task.task_type = 'PLAYING' AND EXISTS(
    SELECT
    1
    FROM
    module
    WHERE
    module.task_id = task.id AND(module_name = 'shopit')
    )
GROUP BY LEVEL
    .task_id;

SELECT
    level_trace.idea_id AS level_id,
    level_trace.participant_id,
    IFNULL(
        (
            SELECT
                COUNT(x.step)
            FROM
                task_participant_iteration_step x
            WHERE
                x.task_id = level_trace.task_id AND x.participant_id = level_trace.participant_id AND x.iteration < level_trace.iteration
        ),
        0
    ) + level_trace.step AS run,
    IFNULL(
        IFNULL(
            JSON_UNQUOTE(
                JSON_EXTRACT(level_trace.parameter, '$.stars')
            ),
            JSON_UNQUOTE(
                JSON_EXTRACT(
                    level_trace.parameter,
                    '$.state.stars'
                )
            )
        ),
        0
    ) AS stars,
    IFNULL(
        JSON_UNQUOTE(
            JSON_EXTRACT(
                level_trace.parameter,
                '$.gameplayResult.points'
            )
        ),
        0
    ) AS points,
    IFNULL(
        JSON_UNQUOTE(
            JSON_EXTRACT(
                level_trace.parameter,
                '$.playTime'
            )
        ),
        0
    ) AS playtime,
    CASE WHEN level_trace.state = 'CORRECT' THEN 1 ELSE 0
        END AS has_won,
    level_trace.parameter,
    level_trace.modification_date AS timestampe
FROM
    task_participant_iteration_step AS level_trace
        INNER JOIN task ON task.id = level_trace.task_id
WHERE
    task.task_type = 'PLAYING' AND level_trace.idea_id IS NOT NULL AND EXISTS(
    SELECT
        1
    FROM
        module
    WHERE
        module.task_id = task.id AND(
        module_name = 'coolit' OR module_name = 'findit'
        )
)
UNION ALL
SELECT LEVEL
           .id AS level_id,
       level_trace.participant_id,
       IFNULL(
           (
               SELECT
                   COUNT(x.step)
               FROM
                   task_participant_iteration_step x
               WHERE
                   x.task_id = level_trace.task_id AND x.participant_id = level_trace.participant_id AND x.iteration < level_trace.iteration
           ),
           0
       ) + level_trace.step AS run,
       IFNULL(
           IFNULL(
               JSON_UNQUOTE(
                   JSON_EXTRACT(level_trace.parameter, '$.stars')
               ),
               JSON_UNQUOTE(
                   JSON_EXTRACT(
                       level_trace.parameter,
                       '$.state.stars'
                   )
               )
           ),
           0
       ) AS stars,
       IFNULL(
           JSON_UNQUOTE(
               JSON_EXTRACT(
                   level_trace.parameter,
                   '$.gameplayResult.points'
               )
           ),
           0
       ) AS points,
       IFNULL(
           JSON_UNQUOTE(
               JSON_EXTRACT(
                   level_trace.parameter,
                   '$.playTime'
               )
           ),
           0
       ) AS playtime,
       CASE WHEN level_trace.state = 'CORRECT' THEN 1 ELSE 0
           END AS has_won,
       JSON_REMOVE(
           level_trace.parameter,
           '$.vehicle'
       ) AS parameter,
       level_trace.modification_date AS timestampe
FROM
    task_participant_iteration_step AS level_trace
        INNER JOIN task ON task.id = level_trace.task_id
        INNER JOIN(
        SELECT
            MIN(LEVEL.id) AS id,
            LEVEL.task_id,
            JSON_EXTRACT(LEVEL.parameter, '$.vehicle') AS parameter
        FROM
            task_participant_iteration_step AS LEVEL
                INNER JOIN task ON task.id = LEVEL.task_id
        WHERE
            task.task_type = 'PLAYING' AND EXISTS(
            SELECT
                1
            FROM
                module
            WHERE
                module.task_id = task.id AND(module_name = 'moveit')
        )
        GROUP BY LEVEL
                     .task_id,
                 JSON_EXTRACT(LEVEL.parameter, '$.vehicle')
    ) AS LEVEL
                  ON LEVEL
                         .task_id = level_trace.task_id AND LEVEL.parameter = JSON_EXTRACT(
                      level_trace.parameter,
                      '$.vehicle'
                                                                              )
WHERE
    task.task_type = 'PLAYING' AND EXISTS(
    SELECT
        1
    FROM
        module
    WHERE
        module.task_id = task.id AND(module_name = 'moveit')
)
UNION ALL
SELECT LEVEL
           .id AS level_id,
       level_trace.participant_id,
       IFNULL(
           (
               SELECT
                   COUNT(x.step)
               FROM
                   task_participant_iteration_step x
               WHERE
                   x.task_id = level_trace.task_id AND x.participant_id = level_trace.participant_id AND x.iteration < level_trace.iteration
           ),
           0
       ) + level_trace.step AS run,
       IFNULL(
           IFNULL(
               JSON_UNQUOTE(
                   JSON_EXTRACT(level_trace.parameter, '$.stars')
               ),
               JSON_UNQUOTE(
                   JSON_EXTRACT(
                       level_trace.parameter,
                       '$.state.stars'
                   )
               )
           ),
           0
       ) AS stars,
       IFNULL(
           JSON_UNQUOTE(
               JSON_EXTRACT(
                   level_trace.parameter,
                   '$.gameplayResult.points'
               )
           ),
           0
       ) AS points,
       IFNULL(
           JSON_UNQUOTE(
               JSON_EXTRACT(
                   level_trace.parameter,
                   '$.playTime'
               )
           ),
           0
       ) AS playtime,
       CASE WHEN level_trace.state = 'CORRECT' THEN 1 ELSE 0
           END AS has_won,
       level_trace.parameter,
       level_trace.modification_date AS timestampe
FROM
    task_participant_iteration_step AS level_trace
        INNER JOIN task ON task.id = level_trace.task_id
        INNER JOIN(
        SELECT
            MIN(LEVEL.id) AS id,
            LEVEL.task_id
        FROM
            task_participant_iteration_step AS LEVEL
                INNER JOIN task ON task.id = LEVEL.task_id
        WHERE
            task.task_type = 'PLAYING' AND EXISTS(
            SELECT
                1
            FROM
                module
            WHERE
                module.task_id = task.id AND(module_name = 'shopit')
        )
        GROUP BY LEVEL
                     .task_id
    ) AS LEVEL
                  ON LEVEL
                         .task_id = level_trace.task_id
WHERE
    task.task_type = 'PLAYING' AND EXISTS(
    SELECT
        1
    FROM
        module
    WHERE
        module.task_id = task.id AND(module_name = 'shopit')
);

SELECT
    level_result.idea_id AS level_id,
    level_result.participant_id,
    COUNT(*) AS count,
    MAX(
        IFNULL(
            IFNULL(
                JSON_UNQUOTE(
                    JSON_EXTRACT(
                        level_result.parameter,
                        '$.stars'
                    )
                ),
                JSON_UNQUOTE(
                    JSON_EXTRACT(
                        level_result.parameter,
                        '$.state.stars'
                    )
                )
            ),
            0
        )
    ) AS stars,
    SUM(
        IFNULL(
            JSON_UNQUOTE(
                JSON_EXTRACT(
                    level_result.parameter,
                    '$.gameplayResult.points'
                )
            ),
            0
        )
    ) AS points,
    MAX(
        CASE WHEN level_result.state = 'CORRECT' THEN 1 ELSE 0
    END
) AS has_won,
SUM(
    IFNULL(
        JSON_UNQUOTE(
            JSON_EXTRACT(
                level_result.parameter,
                '$.playTime'
            )
        ),
        0
    )
) AS playtime,
(
            SELECT
                parameter
            FROM
                task_participant_iteration_step x
            WHERE
                x.idea_id = level_result.idea_id AND x.participant_id = level_result.participant_id AND x.iteration = MAX(level_result.iteration)
                order by x.step DESC
            LIMIT 1
        ) AS parameter,
MAX(level_result.modification_date) AS timestampe
FROM
    task_participant_iteration_step AS level_result
    INNER JOIN task ON task.id = level_result.task_id
    INNER JOIN task_participant_state state ON
    state.task_id = level_result.task_id AND state.participant_id = level_result.participant_id
WHERE
    task.task_type = 'PLAYING' AND level_trace.idea_id IS NOT NULL AND EXISTS(
    SELECT
    1
    FROM
    module
    WHERE
    module.task_id = task.id AND(
    module_name = 'coolit' OR module_name = 'findit'
    )
    )
GROUP BY
    level_result.idea_id,
    level_result.participant_id
UNION ALL
SELECT LEVEL
           .id AS level_id,
       level_result.participant_id,
       COUNT(*) AS count,
    MAX(
        IFNULL(
            IFNULL(
                JSON_UNQUOTE(
                    JSON_EXTRACT(
                        level_result.parameter,
                        '$.stars'
                    )
                ),
                JSON_UNQUOTE(
                    JSON_EXTRACT(
                        level_result.parameter,
                        '$.state.stars'
                    )
                )
            ),
            0
        )
    ) AS stars,
    SUM(
        IFNULL(
            JSON_UNQUOTE(
                JSON_EXTRACT(
                    level_result.parameter,
                    '$.gameplayResult.points'
                )
            ),
            0
        )
    ) AS points,
    MAX(
        CASE WHEN level_result.state = 'CORRECT' THEN 1 ELSE 0
    END
) AS has_won,
SUM(
    IFNULL(
        JSON_UNQUOTE(
            JSON_EXTRACT(
                level_result.parameter,
                '$.playTime'
            )
        ),
        0
    )
) AS playtime,
(
    SELECT
        JSON_REMOVE(x.parameter, '$.vehicle') AS parameter
    FROM
        task_participant_iteration_step x
    WHERE
        x.task_id = level_result.task_id AND x.participant_id = level_result.participant_id AND x.iteration = MAX(level_result.iteration) AND JSON_EXTRACT(x.parameter, '$.vehicle') = LEVEL.parameter
    ORDER BY
        x.step
    DESC
LIMIT 1
) AS parameter, MAX(level_result.modification_date) AS timestampe
FROM
    task_participant_iteration_step AS level_result
    INNER JOIN task ON task.id = level_result.task_id
    INNER JOIN task_participant_state state ON
    state.task_id = level_result.task_id AND state.participant_id = level_result.participant_id
    INNER JOIN(
    SELECT
    MIN(LEVEL.id) AS id,
    LEVEL.task_id,
    JSON_EXTRACT(LEVEL.parameter, '$.vehicle') AS parameter
    FROM
    task_participant_iteration_step AS LEVEL
    INNER JOIN task ON task.id = LEVEL.task_id
    WHERE
    task.task_type = 'PLAYING' AND EXISTS(
    SELECT
    1
    FROM
    module
    WHERE
    module.task_id = task.id AND(module_name = 'moveit')
    )
    GROUP BY LEVEL
    .task_id,
    JSON_EXTRACT(LEVEL.parameter, '$.vehicle')
    ) AS LEVEL
    ON LEVEL
    .task_id = level_result.task_id AND LEVEL.parameter = JSON_EXTRACT(
    level_result.parameter,
    '$.vehicle'
    )
WHERE
    task.task_type = 'PLAYING' AND EXISTS(
    SELECT
    1
    FROM
    module
    WHERE
    module.task_id = task.id AND(module_name = 'moveit')
    )
GROUP BY
    level_result.task_id,
    level_result.participant_id,
    LEVEL.parameter
UNION ALL
SELECT LEVEL
           .id AS level_id,
       level_result.participant_id,
       COUNT(*) AS count,
    MAX(
        IFNULL(
            IFNULL(
                JSON_UNQUOTE(
                    JSON_EXTRACT(
                        level_result.parameter,
                        '$.stars'
                    )
                ),
                JSON_UNQUOTE(
                    JSON_EXTRACT(
                        level_result.parameter,
                        '$.state.stars'
                    )
                )
            ),
            0
        )
    ) AS stars,
    SUM(
        IFNULL(
            JSON_UNQUOTE(
                JSON_EXTRACT(
                    level_result.parameter,
                    '$.gameplayResult.points'
                )
            ),
            0
        )
    ) AS points,
    MAX(
        CASE WHEN level_result.state = 'CORRECT' THEN 1 ELSE 0
    END
) AS has_won,
SUM(
    IFNULL(
        JSON_UNQUOTE(
            JSON_EXTRACT(
                level_result.parameter,
                '$.playTime'
            )
        ),
        0
    )
) AS playtime,
(
    SELECT
        x.parameter
    FROM
        task_participant_iteration_step x
    WHERE
        x.task_id = level_result.task_id AND x.participant_id = level_result.participant_id AND x.iteration = MAX(level_result.iteration)
    ORDER BY
        x.step
    DESC
LIMIT 1
) AS parameter, MAX(level_result.modification_date) AS timestampe
FROM
    task_participant_iteration_step AS level_result
    INNER JOIN task ON task.id = level_result.task_id
    INNER JOIN task_participant_state state ON
    state.task_id = level_result.task_id AND state.participant_id = level_result.participant_id
    INNER JOIN(
    SELECT
    MIN(LEVEL.id) AS id,
    LEVEL.task_id
    FROM
    task_participant_iteration_step AS LEVEL
    INNER JOIN task ON task.id = LEVEL.task_id
    WHERE
    task.task_type = 'PLAYING' AND EXISTS(
    SELECT
    1
    FROM
    module
    WHERE
    module.task_id = task.id AND(module_name = 'shopit')
    )
    GROUP BY LEVEL
    .task_id
    ) AS LEVEL
    ON LEVEL
    .task_id = level_result.task_id
WHERE
    task.task_type = 'PLAYING' AND EXISTS(
    SELECT
    1
    FROM
    module
    WHERE
    module.task_id = task.id AND(module_name = 'shopit')
    )
GROUP BY
    level_result.task_id,
    level_result.participant_id;

SELECT
    media.id,
    'IMAGE' AS TYPE,
    media.link AS url,
    media.image AS data,
    media.keywords AS name,
    NULL AS description,
    media.image_timestamp AS TIMESTAMP
FROM
    idea AS media
WHERE
    media.link IS NOT NULL OR media.image IS NOT NULL;

SELECT
    question.id,
    question.task_id,
    question.keywords AS title,
    question.description,
    NULL AS hint,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            question.parameter,
            '$.explanation'
        )
    ) AS explanation,
    CASE WHEN question.link IS NOT NULL OR question.image IS NOT NULL THEN question.id ELSE NULL
        END AS media_id,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            question.parameter,
            '$.questionType'
        )
    ) AS answer_type,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            question.parameter,
            '$.hasAnswer'
        )
    ) AS has_correct_answer,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            question.parameter,
            '$.correctValue'
        )
    ) AS correct_answer,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            question.parameter,
            '$.dependency'
        )
    ) AS dependence_question_id,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            question.parameter,
            '$.dependenceValue'
        )
    ) AS dependence_answer,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            question.parameter,
            '$.minValue'
        )
    ) AS min_value,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            question.parameter,
            '$.maxValue'
        )
    ) AS max_value,
    10 AS points,
    0 AS `order`,
    question.modification_date AS TIMESTAMP
FROM
    idea AS question
    INNER JOIN task ON task.id = question.task_id
WHERE
    task.task_type = 'INFORMATION' AND question.participant_id IS NULL AND EXISTS(
    SELECT
    1
    FROM
    module
    WHERE
    module.task_id = task.id AND(
    module_name IN('quiz', 'survey', 'talk')
    )
    ) AND NOT EXISTS(
    SELECT
    1
    FROM
    hierarchy
    WHERE
    hierarchy.sub_idea_id = question.id
    );

SELECT
    answer.id,
    hierarchy.category_idea_id AS question_id,
    answer.keywords AS title,
    CASE WHEN answer.link IS NOT NULL OR answer.image IS NOT NULL THEN answer.id ELSE NULL END AS media_id,
    JSON_UNQUOTE(
        JSON_EXTRACT(
            answer.parameter,
            '$.isCorrect'
        )
    ) AS is_correct,
    0 AS `order`,
    answer.modification_date AS TIMESTAMP
FROM
    idea AS answer
    INNER JOIN task ON task.id = answer.task_id
    INNER JOIN hierarchy ON hierarchy.sub_idea_id = answer.id
WHERE
    task.task_type = 'INFORMATION' AND answer.participant_id IS NULL AND EXISTS(
    SELECT
    1
    FROM
    module
    WHERE
    module.task_id = task.id AND(
    module_name IN('quiz', 'survey', 'talk')
    )
    );
