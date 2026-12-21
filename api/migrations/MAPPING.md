# Data mapping v1 → v2

Coverage matrix for the v2 data migration. Rule: **no v1 data is lost.** Every v1 table, column and
`parameter` key needs a target here. "dropped" is only allowed with an explicit decision.

Sources:
- v1 schema: `migrations/sql/Version20260101000000_Baseline.sql`
- v2 schema: `migrations/sql/Version20260102000100_V2Schema.sql` (revised `resources/schema/schema2.sql`)
- parameter keys: `php resources/analysis/parameter_keys.php <db>` and the frontend modules
- test data: copy of a local database from March 2024 (`spacehuddle_v1data`, load with `resources/analysis/load_v1_testdata.php`)

Status: ✅ decided · ❓ needs decision by the product owner (see the end of this file)

## General rules

1. **IDs are kept.** A row that moves to another table keeps its UUID (e.g. `question.id` = old `idea.id`,
   `level.id` = old `idea.id`, `choice_question.id` = old `vote.id` / `idea.id`). This keeps all references
   stored in remaining JSON (e.g. `activeQuestion`, levels in game states) valid without rewriting.
2. **Timestamps:** v1 `modification_date` → v2 `timestamp` (last modification, used for change polling).
   Separate v1 creation timestamps (`idea.timestamp`, `vote.timestamp`) → v2 `creation_date`.
3. **JSON keys that become columns/tables are removed** from the JSON (`JSON_REMOVE`).
   **All other keys are kept**: in the `parameter` column of the target, or, if the target has no
   `parameter` column, in the audit table `migration_leftover (table_name, row_id, parameter)`.
4. **Enum values without an equivalent** in v2 (e.g. task state `read_only`/`done`, module state `inactive`)
   are stored as `v1State` in `parameter` resp. `migration_leftover`, and the migration logs the count.
5. Invalid JSON in a v1 `parameter` column is not discarded: it is stored as `{"v1Raw": "<text>"}`.
6. Each migration step checks row counts source vs. target (`postUp`) and aborts on a difference that is
   not explained by this mapping.

## Dropped tables

| v1 table | Target | Decision |
|---|---|---|
| `resource` | dropped | ✅ 2026-12-01: never used by the frontend; endpoints already removed in SpaceHuddle2 |
| `random_idea` | dropped | ✅ 2026-12-01: never used by the frontend; the v1 backend only deleted rows |
| `module_state` | dropped | ✅ 2026-12-01: never used by the frontend; the v1 backend only deleted rows |
| `clone_helper` | not migrated (temporary working table, empty outside a clone operation) | ✅ |

The migration logs the number of rows if one of these tables is not empty. The v1 tables are only removed
by the separate migration `V2DropLegacy`.

## Tables 1:1 (with renames)

| v1 | v2 | Column mapping |
|---|---|---|
| `user` | `user` | `id, username, password, role, confirmed, creation_date` 1:1 · `parameter.locale` → `language` · `parameter.invited` → `invited` · other keys → leftover · `modification_date` → `timestamp` ✅ |
| `session` | `session` | `id, title, description, theme, connection_key, max_participants, topic_activation, visibility, allow_anonymous, expiration_date, creation_date` 1:1 · `subject` → `session_tag(session_id, name)` · `public_screen_module_id` → `public_screen_task_id` (= `module.task_id`) and `module.is_main` ✅ A · `parameter.startingPoints` → `start_points` · `calculate_points` = 1 if `startingPoints` set, else 0 · other keys → leftover ✅ |
| `session_role` | `session_role` | 1:1 · new `participant_id`: a moderator participant is created per (session, user), see `participant` ✅ |
| `topic` | `topic` | 1:1 · `state` (`active`/`inactive`/NULL) → `is_active` (NULL → 1) · `active_task_id` 1:1 ✅ |
| `task` | `task` | see "task" below |
| `module` | `module` | `id, task_id, order, sync_public_participant, parameter` 1:1 · `module_name` → `name` · `state` `inactive` → `parameter.v1State` · `is_main` = 1 for the module with the lowest `order` of a task (or the public screen module) · `brainhex` → `personalityTest` with `parameter.test = 'brainhex'` and `parameter.v1ModuleName = 'brainhex'`; the brainhex keys of questions, answer options and participant results are renamed (`playerType` → `resultType`, `playerTypes` / `playerTypeExceptions` / `playerTypeValues` → `resultTypes` / `resultTypeExceptions` / `resultTypeValues`), step 0.1a · `gallery` / `card_shuffle_animation` → `visualisation_master` with `parameter.visModule` = display `gallery` / `cardShuffle` (unless the task already has a visualisation_master), step 0.1b ✅ |
| `participant` | `participant` | `id, session_id, browser_key, color, symbol, ip_hash` 1:1 · `parameter.locale`/`language` → `language` · `parameter.gameplayResult.points` → `points_earned` · `pointsSpent` → `points_spent` · `state` `inactive` → leftover `v1State` · other keys → leftover ✅ |
| `tutorial`, `tutorial_participant` | same | 1:1 ✅ |
| `hierarchy` | `hierarchy` | only rows of **categorisation** (category idea → idea). Rows of the quiz family become `answer.question_id` ✅ |
| `selection` + `selection_idea` | `idea_selection(task_id, idea_id, order)` | `task_id` = the SELECTION task whose `parameter.selectionId` points to the selection. `selection.name` → task `name` if the task has none. A selection without a task gets a new SELECTION task in its topic (keeps the data) ✅ |

**Moderator participants** (new): one `participant` per (`session_id`, `user_id`) from `session_role`:
new UUID, `browser_key` = new UUID, `ip_hash` NULL, default color/symbol, `is_moderator` = 1. `session_role.participant_id` points to it. ✅

Data of moderator participants are test data: results and statistics (views `vote_counted`, `vote_result`, `task_info`,
task state statistics) only count them if `task.include_moderator` = 1 (default 0, new column). Lists of single rows return
`avatar.isModerator`; `DELETE /task/{taskId}/moderator_data/` deletes the test data of a task.

## task

| v1 | v2 |
|---|---|
| `id, topic_id, task_type, name, description, keywords, order, expiration_time` | 1:1 |
| `state` | `is_active` = (`state` = 'ACTIVE'); `READ_ONLY`/`DONE` additionally `parameter.v1State` (frontend only uses ACTIVE/WAIT) ✅ |
| `dependenceStart`, `dependenceDuration` | `dependence_start`, `dependence_duration` ✅ |
| `active_module_id` | `active_module_id` (kept, FK module, nullable) ✅ |
| `parameter.input[]` | `task_input` (see below), removed from JSON ✅ |
| `parameter.selectionId` (string or array) | `idea_selection` / `task_input`, removed from JSON ✅ |
| `parameter.syncUserId` | `active_user_id`, removed from JSON ✅ |
| `parameter.activeQuestion` | `active_question_id` (FK question, id kept), removed from JSON ✅ |
| `parameter.activeArea, totalTime, orderType, orderAsc, stateFilter, textFilter, collapseIdeas, displayFinished, …` | stay in `task.parameter` (display settings, no references) ✅ |

**task_input** (one row per `parameter.input[]` entry):

| `view.type` | `input_task_id` | `input_idea_id` |
|---|---|---|
| `TASK`, `VOTE` | `view.id` | NULL |
| `SELECTION` | SELECTION task of the selection `view.id` | NULL |
| `HIERARCHY` | task of the category idea `view.id` | `view.id` |

`maxCount` → `max_count`, `filter` → `filter` (JSON array as text), `order` → `order` (sort order string, e.g.
`timestamp`), other keys of the entry (e.g. `refId`) → leftover. Inputs that point to a deleted object are
logged and stored in leftover ✅

## idea (split by feature)

| v1 rows | v2 target |
|---|---|
| ideas of BRAINSTORMING, CATEGORISATION, VOTING tasks and categories | `idea` · `timestamp` → `creation_date` · `parameter.color` → `color` · rest stays in `parameter` (missionmap: `points, position, influenceAreas, …`) ✅ |
| `image`, `image_timestamp` | `media(type 'image', data, timestamp)` + `idea_media` ✅ |
| `link` | `media(type 'image', url)` + `idea_media` (`type 'video'` for video URLs; `MediaType` only knows image/video) ✅ |
| root ideas of modules quiz, survey, talk, personalityTest (incl. former brainhex) | `question`: `keywords` → `title`, `description`, image/link → `media_id`, `order`, `parameter.questionType` → `answer_type`, `hasAnswer` → `has_correct_answer`, `correctValue` → `correct_answer`, `minValue`/`maxValue`, `dependency` → `dependence_question_id`, `dependenceValue` → `dependence_answer`, `explanation`, rest → `question.parameter` ✅ |
| child ideas (hierarchy) of these modules without participant | `answer`: `keywords` → `title`, `parameter.isCorrect` → `is_correct`, `order`, image → `media_id`, rest → `answer.parameter` ✅ |
| child ideas of these modules **with participant** (free text/number/slider answers) | `choice_question(participant_id, question_id, value = keywords, timestamp)` ✅ |
| ideas of PLAYING tasks with module coolit / findit | `level`: `keywords` → `name`, `description`, `participant_id`, `order`, `parameter` (level design: `state, type, items, …`) 1:1, `state` → `is_active` (≠ `thumbs_down`) + `parameter.v1State` ✅ |
| ideas of shopit (game instances) | `level(type 'game')` with `participant_id` = host (`keywords`), `parameter` = game state, `is_active` = `parameter.active` ✅ B |
| ideas of raffle (winners) | `task_state(has_won = 1)` of the winning participant (`keywords`), `parameter` = `raffle, count, color, symbol, …` ✅ C |
| ideas of `visualisation_master` / other modules | `idea` (unchanged) ✅ |

## vote (split by feature)

| v1 rows | v2 target |
|---|---|
| votes on ideas (VOTING tasks, missionmap) | `vote` · `timestamp` → `creation_date` · `detail_rating` kept · missionmap `parameter.points` → `points` · rest (`explanation`, `explanationIndex`) stays in `parameter` ✅ |
| votes on answers of the quiz family | `choice_question` (one per participant & question) + `choice_answer(answer_id, rating, detail_rating)` ✅ |
| votes on coolit/findit levels (highscores) | `level_result(level_id, participant_id)`: `rating` → `stars`, `detail_rating` → `playtime`, `parameter` (rate, normalisedTime, …) ✅ |

## Participant tracking

| v1 | v2 |
|---|---|
| `task_participant_state` | `task_state`: `count` → `call_count`, `state` (`finished`) → `is_finished`, `parameter.gameplayResult.stars/points` → `stars`/`points`, rest (`score`, `answeredQuestionCount`, `resultTypes`, …) → `parameter` ✅ |
| `task_participant_iteration` | `level_trace` with `step` NULL (one run): `iteration` → `run`, `state` 1:1 (`win`/`loos`/`participated`/`in_progress`), `has_won` = win 1 / loos 0, `parameter.gameplayResult.stars/points` → `stars`/`points`, `parameter` 1:1 (id kept) ✅ D |
| `task_participant_iteration_step` | `level_trace` with `step`: `state` 1:1 (`correct`/`wrong`/`neutral`), `idea_id` → `level_id` (coolit/findit), `idea_id` (missionmap project) or `question_id` (quiz family: answer history), `parameter.stars`, `time`/`playTime` → `playtime`, `parameter` 1:1 (id kept); old coolit steps (2023) without `idea_id` get their level from `parameter.level` and therefore count in the level statistics (decision 2026-12-03) ✅ D |

**Current answers of the quiz family** (`choice_question` / `choice_answer`). The test data shows that steps are an
attempt log (up to 9 per participant and question), while votes and free answers are the current answer:

| Source | `choice_question` |
|---|---|
| votes on answers | one choice per participant & question (id = first vote id) + one `choice_answer` per chosen answer (`rating`, `detail_rating`) |
| votes on a question itself | own choice, `value` = rating |
| free answers (child ideas with participant) | own choice (id = idea id), `value` = keywords |
| only tracking steps, no vote / free answer | choice from the latest step (new id), `parameter.answer[]` → `choice_answer`, scalar answer → `value` |
| all choices | `is_correct` and `points` from the latest step of the participant & question (correct 1 / wrong 0 / neutral NULL); free answers take `is_correct` from their own `parameter.isCorrect` if set |
| — | `level_result` is filled from the traces (count, best stars/points, playtime) and the highscore votes ✅ |

**Which level does a trace belong to?** (decision D, 2026-12-01: `level_trace` with generated levels that describe the tracking)

| Module | Level of a run / step |
|---|---|
| coolit | step: `idea_id`; run: `parameter.level.id` (full copy of the level, kept in `parameter`), else level of the first step |
| findit | step: `idea_id`; run: `parameter.levelId`, else level of the first step |
| moveit | generated level `type 'vehicle'` per task and `parameter.vehicle.category`/`type` (name e.g. `car/sport`) |
| shopit | game instance level if the run refers to one, else generated level `type 'run'` per task |
| quiz, survey, talk, personalityTest (runs, incl. former brainhex) | generated level `type 'run'` per task |
| missionmap and all other modules | generated level `type 'run'` per task; the step keeps the project in `idea_id` |

Generated levels: `name` = module name resp. vehicle, `is_active` = 1, `participant_id` NULL, `parameter.generated` = `"v1-migration"`.

**Moveit and shopit highscores:** v1 stored them as `vote` rows without `idea_id`. In moveit, the vehicle is in `parameter.vehicle`.
- The newest vote per (task, participant, vehicle) becomes a `level_result` row, via the helper table `mig_vehicle_vote`.
  - moveit: on the generated vehicle level;
  - shopit: on the generated `run` level of the task, where the backend also saves new highscores.
  - `stars` = `rating`; the vote JSON and `v1VoteId`/`v1VoteTimestamp`/`v1DetailRating` go into `parameter`.
- Older duplicates go to `migration_leftover`.
- Vehicle levels are also generated for vehicles that only appear in votes.

## Parameter keys found in the test data

Full list: `resources/analysis/output/parameter_keys_testdata_2024.md` (local, not in git).
Keys that become columns are listed in the tables above; all others stay in a `parameter` column.

## Decisions (2026-12-01)

- **A – public screen module:** `public_screen_task_id` = task of the module; the module gets `is_main = 1`. ✅
- **B – shopit game instances** → `level(type 'game')`. ✅
- **C – raffle winners** → `task_state.has_won = 1` + `parameter`. ✅
- **D – tracking** → `level_trace` (as in SpaceHuddle2) with generated levels that describe the tracking,
  e.g. the vehicle type in moveit. Runs and steps are kept 1:1 (`step` NULL = run). ✅

## Result with the test data (copy from March 2024)

All 24 completeness checks of `Version20260102000200_V2Data::postUp()` pass (≈ 13 000 v1 rows). Leftovers:
- `choice_question` (9): free answers with description, media or parameter.
- `selection_idea` (2): a selection contained two quiz questions. `idea_selection` can only reference ideas,
  so these entries are only kept in `migration_leftover`. ✅ 2026-12-01: selections of questions are not supported
  in v2, the leftover is sufficient.

## level_result after the migration vs. live data

- Live (backend, `LevelTraceRepository`): a run (`step` NULL) is one play of a level. `level_result` = count of
  runs, best stars / points, total playtime, won at least once. Values from highscores are only raised.
- Migrated coolit/findit data: in v1 one iteration could contain plays of several levels (one step per level).
  The migration therefore counts the steps per level and uses the best stars / points and the shortest playtime.

## Notes for phase 4 (backend)

- `media` has no owner column: deleting an idea removes `idea_media`, but the backend has to delete orphaned
  `media` rows (or a cleanup job does).
- The LevelTrace endpoints have to support `step`, `state`, `idea_id` and generated levels (`level.type`).
