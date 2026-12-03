<?php

namespace App\Domain\Question\Repository;

use App\Domain\Answer\Data\AnswerData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Media\Repository\MediaRepository;
use App\Domain\Question\Data\QuestionData;
use App\Domain\Task\Repository\TaskRepository;
use App\Factory\QueryFactory;
use Selective\ArrayReader\ArrayReader;

/**
 * Repository.
 */
class QuestionRepository implements RepositoryInterface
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
            "question",
            QuestionData::class,
            "task_id",
            TaskRepository::class
        );
    }

    /**
     * Get all questions of a task in question order.
     *
     * @param string $parentId The task ID.
     * @throws GenericException
     * @return array<object> The questions.
     */
    public function getAll(string $parentId): array
    {
        return $this->getList(
            ["question.task_id" => $parentId],
            ["question.order" => "ASC", "question.timestamp" => "ASC"]
        );
    }

    /**
     * Add additional result properties.
     *
     * @param QuestionData $data Idea data
     */
    protected function addResultProperties(QuestionData $data): void
    {
        $query = $this->queryFactory->newSelect("answer");
        $query->select(["*"])
            ->andWhere(["question_id" => $data->id])
            ->orderBy(["order" => "ASC"]);

        $data->answers = $this->fetchList($query, AnswerData::class);
    }

    /**
     * Include dependent data.
     *
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function insertDependencies(string $id, array|object|null $parameter): void
    {
        // answers can be created together with the question
        $answers = is_object($parameter) ? ($parameter->answers ?? []) : ($parameter["answers"] ?? []);
        foreach ((array)$answers as $index => $answer) {
            $answer = (array)$answer;
            $this->queryFactory->newInsert("answer", [
                "id" => uuid_create(),
                "question_id" => $id,
                "title" => $answer["title"] ?? "",
                "media_id" => $answer["mediaId"] ?? null,
                "is_correct" => isset($answer["isCorrect"])
                    ? $this->convertBoolToTinyInt((bool)$answer["isCorrect"])
                    : 0,
                "order" => $answer["order"] ?? $index,
                "parameter" => isset($answer["parameter"]) ? json_encode($answer["parameter"]) : null,
            ])->execute();
        }
    }

    /**
     * Delete dependent data.
     *
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $mediaId = $this->queryFactory->newSelect("question")->select(["media_id"])
            ->andWhere(["id" => $id])->execute()->fetchColumn(0);
        if ($mediaId) {
            $this->queryFactory->newUpdate("question", ["media_id" => null])
                ->andWhere(["id" => $id])
                ->execute();
            $this->queryFactory->newDelete("media")
                ->andWhere(["id" => $mediaId])
                ->execute();
        }

        $mediaIdList = array_column(
            $this->queryFactory->newSelect("answer")
                ->select(["media_id"])
                ->andWhere(["question_id" => $id])
                ->whereNotNull("media_id")
                ->execute()
                ->fetchAll("assoc"),
            "media_id"
        );

        if (sizeof($mediaIdList) > 0) {
            $this->queryFactory->newUpdate("answer", ["media_id" => null])
                ->andWhere(["question_id" => $id])
                ->execute();
            $this->queryFactory->newDelete("media")
                ->whereInList("media.id", $mediaIdList)
                ->execute();
        }

        // answers, choices and chosen answers are deleted by the foreign keys (ON DELETE CASCADE)
    }

    /**
     * Include dependent data.
     *
     * @param string $oldId Old table primary key
     * @param string $newId Old table primary key
     * @param string $batchId The batch id the clone belongs to
     * @return void
     */
    protected function cloneDependencies(string $oldId, string $newId, string $batchId): void
    {
        $media = new MediaRepository($this->queryFactory);
        $data = $this->getById($newId);
        if ($data->mediaId) {
            $newMediaId = $media->clone($data->mediaId, null, true, $batchId);
            if ($newMediaId) {
                $this->queryFactory->newUpdate("question", ["media_id" => $newMediaId])
                    ->andWhere(["id" => $newId])
                    ->execute();
            }
        }

        $this->queryFactory->newClone(
            "answer",
            ["question_id" => $oldId],
            [
                "title",
                "media_id",
                "is_correct",
                "order",
                "parameter",
            ],
            "question_id",
            $newId
        );

        $answers = $this->queryFactory->newSelect("answer")
            ->select(["*"])
            ->andWhere(["question_id" => $newId])
            ->execute()
            ->fetchAll("assoc");

        foreach ($answers as $answer) {
            $reader = new ArrayReader($answer);
            $answerId = $reader->findString("id");
            $mediaId = $reader->findString("media_id");
            if ($mediaId) {
                $newMediaId = $media->clone($mediaId, null, true, $batchId);
                if ($newMediaId) {
                    $this->queryFactory->newUpdate("answer", ["media_id" => $newMediaId])
                        ->andWhere(["id" => $answerId])
                        ->execute();
                }
            }
        }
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
            "task_id" => $data->taskId ?? null,
            "title" => $data->title ?? null,
            "description" => $data->description ?? null,
            "hint" => $data->hint ?? null,
            "explanation" => $data->explanation ?? null,
            "media_id" => $data->mediaId ?? null,
            "answer_type" => $data->answerType ?? null,
            "has_correct_answer" => isset($data->hasCorrectAnswer)
                ? $this->convertBoolToTinyInt((bool)$data->hasCorrectAnswer)
                : null,
            "correct_answer" => $data->correctAnswer ?? null,
            "dependence_question_id" => $data->dependenceQuestionId ?? null,
            "dependence_answer" => $data->dependenceAnswer ?? null,
            "min_value" => $data->minValue ?? null,
            "max_value" => $data->maxValue ?? null,
            "points" => $data->points ?? null,
            "order" => $data->order ?? null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null,
        ];
    }

    /**
     * List of columns to be cloned.
     *
     * @return array<string> The array
     */
    protected function cloneColumns(): array
    {
        return [
            "title",
            "description",
            "hint",
            "explanation",
            "media_id",
            "answer_type",
            "has_correct_answer",
            "correct_answer",
            "dependence_answer",
            "min_value",
            "max_value",
            "points",
            "order",
            "parameter",
        ];
    }
}
