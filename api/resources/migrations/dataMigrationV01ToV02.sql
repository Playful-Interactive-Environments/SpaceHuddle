SELECT DISTINCT
    SUBSTRING_INDEX(
        SUBSTRING_INDEX(j.key_value, '"', -2),
        '"',
        1
    ) AS json_key
FROM
    (
        SELECT
            SUBSTRING_INDEX(
                SUBSTRING_INDEX(parameter, ':', numbers.n),
                ':',
                -1
            ) AS key_value
        FROM
            task_participant_state
                JOIN(
                SELECT
                    1 AS n
                UNION ALL
                SELECT
                    2
                UNION ALL
                SELECT
                    3
                UNION ALL
                SELECT
                    4
                UNION ALL
                SELECT
                    5
                UNION ALL
                SELECT
                    6
                UNION ALL
                SELECT
                    7
                UNION ALL
                SELECT
                    8
                UNION ALL
                SELECT
                    9
                UNION ALL
                SELECT
                    10
                UNION ALL
                SELECT
                    11
                UNION ALL
                SELECT
                    12
                UNION ALL
                SELECT
                    13
                UNION ALL
                SELECT
                    14
                UNION ALL
                SELECT
                    15
                UNION ALL
                SELECT
                    16
                UNION ALL
                SELECT
                    17
                UNION ALL
                SELECT
                    18
                UNION ALL
                SELECT
                    19
                UNION ALL
                SELECT
                    20
            ) numbers
                    ON
                        CHAR_LENGTH(parameter) - CHAR_LENGTH(
                            REPLACE
                            (parameter, ':', '')
                                                 ) >= numbers.n
    ) AS j;


SELECT DISTINCT
    json_key,
    CASE WHEN count1 > count2 THEN parent_key ELSE NULL
        END AS parent_key
FROM
    (
        SELECT DISTINCT
            json_key,
            parent_key,
            CHAR_LENGTH(test) - CHAR_LENGTH(
                REPLACE
                (test, '{', '')
                                ) AS count1,
            CHAR_LENGTH(test) - CHAR_LENGTH(
                REPLACE
                (test, '}', '')
                                ) AS count2
        FROM
            (
                SELECT DISTINCT
                    json_key,
                    parent_key,
                    SUBSTRING_INDEX(parameter, parent_key, -1) AS test
                FROM
                    (
                        SELECT DISTINCT
                            json_key,
                            SUBSTRING_INDEX(
                                SUBSTRING_INDEX(
                                    LEFT(
                        parameter,
                        LENGTH(parameter) - LOCATE('{', REVERSE(parameter))
                    ),
                                    '"',
                                    -2
                                ),
                                '"',
                                1
                            ) AS parent_key,
                            parameter
                        FROM
                            (
                                SELECT
                                    json_key,
                                    SUBSTRING_INDEX(
                                        parameter,
                                        CONCAT('"', j.json_key, '":'),
                                        1
                                    ) AS parameter
                                FROM
                                    (
                                        SELECT
                                            SUBSTRING_INDEX(
                                                SUBSTRING_INDEX(j.key_value, '"', -2),
                                                '"',
                                                1
                                            ) AS json_key,
                                            REPLACE
                                            (parameter, ' ', '') AS parameter
                                        FROM
                                            (
                                                SELECT
                                                    SUBSTRING_INDEX(
                                                        SUBSTRING_INDEX(parameter, ':', numbers.n),
                                                        ':',
                                                        -1
                                                    ) AS key_value,
                                                    parameter
                                                FROM
                                                    task_participant_state
                                                        JOIN(
                                                        SELECT
                                                            1 AS n
                                                        UNION ALL
                                                        SELECT
                                                            2
                                                        UNION ALL
                                                        SELECT
                                                            3
                                                        UNION ALL
                                                        SELECT
                                                            4
                                                        UNION ALL
                                                        SELECT
                                                            5
                                                        UNION ALL
                                                        SELECT
                                                            6
                                                        UNION ALL
                                                        SELECT
                                                            7
                                                        UNION ALL
                                                        SELECT
                                                            8
                                                        UNION ALL
                                                        SELECT
                                                            9
                                                        UNION ALL
                                                        SELECT
                                                            10
                                                        UNION ALL
                                                        SELECT
                                                            11
                                                        UNION ALL
                                                        SELECT
                                                            12
                                                        UNION ALL
                                                        SELECT
                                                            13
                                                        UNION ALL
                                                        SELECT
                                                            14
                                                        UNION ALL
                                                        SELECT
                                                            15
                                                        UNION ALL
                                                        SELECT
                                                            16
                                                        UNION ALL
                                                        SELECT
                                                            17
                                                        UNION ALL
                                                        SELECT
                                                            18
                                                        UNION ALL
                                                        SELECT
                                                            19
                                                        UNION ALL
                                                        SELECT
                                                            20
                                                    ) numbers
                                                            ON
                                                                CHAR_LENGTH(parameter) - CHAR_LENGTH(
                                                                    REPLACE
                                                                    (parameter, ':', '')
                                                                                         ) >= numbers.n
                                            ) AS j
                                    ) AS j
                            ) AS j
                    ) AS j
            ) AS j
    ) AS j;
