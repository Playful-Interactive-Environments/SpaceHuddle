<?php

namespace App\Domain\Choice\Repository;

use App\Data\AuthorisationData;
use App\Domain\Answer\Data\AnswerData;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Choice\Data\ChoiceData;
use App\Domain\Question\Repository\QuestionRepository;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Answers of participants to questions (tables choice_question and choice_answer).
 *
 * Input: "value" (free answer) and/or "answers" (list of answer ids or {id, rating, detailRating}).
 * For compatibility "answer" is accepted as well: a scalar is the free answer, an array the chosen answers.
 * Choices are always written for the acting participant (participant or moderator participant).
 */
class ChoiceRepository implements RepositoryInterface
{
    use RepositoryTrait;

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "choice_question",
            ChoiceData::class,
            "question_id",
            QuestionRepository::class
        );
    }

    /**
     * Participants only see their own choices.
     *
     * @param AuthorisationData $authorisation Authorisation data
     * @return array<string, mixed> Condition
     */
    protected function getAuthorisationCondition(AuthorisationData $authorisation): array
    {
        if ($authorisation->isParticipant()) {
            return ["choice_question.participant_id" => $authorisation->id];
        }

        return [];
    }

    /**
     * Select query with participant avatar.
     *
     * @param array<string, mixed> $conditions Conditions
     * @param array<string, string> $sortConditions Sort conditions
     * @return SelectQuery<mixed> The query
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        return $this->getAuthorisationQuery($conditions, $sortConditions);
    }

    /**
     * All choices of the questions of a task (participants: only their own).
     *
     * @param string $taskId The task id
     * @return array<ChoiceData> The choices
     */
    public function getAllForTask(string $taskId): array
    {
        $query = $this->getQuery([], ["choice_question.timestamp" => "ASC"])
            ->innerJoin("question", "question.id = choice_question.question_id")
            ->andWhere(["question.task_id" => $taskId]);

        return $this->fetchList($query);
    }

    /**
     * Add the chosen answers.
     *
     * @param object $data The choice
     * @return void
     */
    protected function addResultProperties(object $data): void
    {
        if (!$data instanceof ChoiceData) {
            return;
        }
        $query = $this->queryFactory->newSelect("choice_answer");
        $query->select(["answer.*", "choice_answer.rating", "choice_answer.detail_rating"])
            ->innerJoin("answer", "choice_answer.answer_id = answer.id")
            ->andWhere(["choice_answer.choice_id" => $data->id])
            ->orderBy(["answer.order" => "ASC"]);
        $data->answers = $this->fetchList($query, AnswerData::class);
    }

    /**
     * Insert a choice for the acting participant.
     *
     * @param object $data The choice data
     * @param bool $insertDependencies Insert the chosen answers
     * @return object|null The new choice
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        $taskId = $this->queryFactory->newSelect("question")
            ->select(["task_id"])
            ->andWhere(["id" => $data->questionId ?? null])
            ->execute()
            ->fetchColumn(0);
        $participantId = $taskId ? $this->getActingParticipantIdForTask($taskId) : null;
        if (!$participantId) {
            throw new \DomainException("No participant for the choice found.");
        }
        $data->participantId = $participantId;
        $this->normaliseInput($data);

        $data->id = uuid_create();
        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->unsetUnused($this->formatDatabaseInput($data), $usedKeys);
        $this->queryFactory->newInsert($this->getEntityName(), $row)->execute();
        if ($insertDependencies) {
            $this->insertDependencies($data->id, $data);
        }

        return $this->getById($data->id);
    }

    /**
     * Update a choice (only the given fields; "answers" replaces the chosen answers).
     *
     * @param object|array<string, mixed> $data The choice data
     * @return object|null The updated choice
     */
    public function update(object|array $data): ?object
    {
        $data = (object)$data;
        $this->normaliseInput($data);
        unset($data->participantId, $data->questionId);

        return $this->updateBase($data);
    }

    /**
     * Base implementation of update (UpdateTrait).
     *
     * @param object $data The choice data
     * @return object|null The updated choice
     */
    private function updateBase(object $data): ?object
    {
        $this->updateDependencies($data->id, $data);
        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->unsetUnused($this->formatDatabaseInput($data), $usedKeys);
        $id = $row["id"];
        unset($row["id"]);
        $row = array_filter($row, fn ($value) => !is_null($value));
        $row["timestamp"] = date("Y-m-d H:i:s");
        $this->queryFactory->newUpdate($this->getEntityName(), $row)
            ->andWhere(["id" => $id])
            ->execute();

        return $this->getById($id);
    }

    /**
     * Map the compatibility field "answer" to "value" / "answers".
     *
     * @param object $data The choice data
     * @return void
     */
    private function normaliseInput(object $data): void
    {
        if (property_exists($data, "answer")) {
            if (is_array($data->answer) || is_object($data->answer)) {
                $data->answers ??= (array)$data->answer;
            } elseif (!property_exists($data, "value")) {
                $data->value = $data->answer;
            }
            unset($data->answer);
        }
    }

    /**
     * Normalise the chosen answers to rows of choice_answer.
     *
     * @param mixed $answers List of answer ids or {id, rating, detailRating}
     * @return array<string, array<string, mixed>> Rows by answer id
     */
    private function answerRows(mixed $answers): array
    {
        $rows = [];
        foreach ((array)$answers as $answer) {
            $answer = is_object($answer) ? (array)$answer : $answer;
            $answerId = is_array($answer) ? ($answer["id"] ?? $answer["answerId"] ?? null) : $answer;
            if (!$answerId) {
                continue;
            }
            $rows[$answerId] = [
                "answer_id" => $answerId,
                "rating" => is_array($answer) ? ($answer["rating"] ?? null) : null,
                "detail_rating" => is_array($answer) ? ($answer["detailRating"] ?? null) : null,
            ];
        }

        return $rows;
    }

    /**
     * Insert the chosen answers.
     *
     * @param string $id Choice id
     * @param array|object|null $parameter Choice data
     * @return void
     */
    protected function insertDependencies(string $id, array|object|null $parameter): void
    {
        $parameter = (object)$parameter;
        if (isset($parameter->answers)) {
            foreach ($this->answerRows($parameter->answers) as $row) {
                $row["choice_id"] = $id;
                $this->queryFactory->newInsert("choice_answer", $row)->execute();
            }
        }
    }

    /**
     * Replace the chosen answers (only if "answers" is part of the update).
     *
     * @param string $id Choice id
     * @param array|object|null $parameter Choice data
     * @return void
     */
    protected function updateDependencies(string $id, array|object|null $parameter): void
    {
        $parameter = (object)$parameter;
        if (property_exists($parameter, "answers")) {
            $this->queryFactory->newDelete("choice_answer")
                ->andWhere(["choice_id" => $id])
                ->execute();
            $this->insertDependencies($id, $parameter);
        }
    }

    /**
     * Chosen answers are deleted by the foreign key (ON DELETE CASCADE).
     *
     * @param string $id Choice id
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
    }

    /**
     * Convert to array.
     *
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        return [
            "id" => $data->id ?? null,
            "participant_id" => $data->participantId ?? null,
            "question_id" => $data->questionId ?? null,
            "value" => isset($data->value) ? (string)$data->value : null,
            // an empty title removes the title (the update ignores null)
            "title" => isset($data->title) ? (string)$data->title : null,
            "hints" => $data->hints ?? null,
            "is_correct" => isset($data->isCorrect) ? $this->convertBoolToTinyInt((bool)$data->isCorrect) : null,
            "points" => $data->points ?? null,
        ];
    }
}
