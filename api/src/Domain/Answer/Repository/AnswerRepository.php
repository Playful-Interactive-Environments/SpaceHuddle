<?php

namespace App\Domain\Answer\Repository;

use App\Domain\Answer\Data\AnswerData;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Media\Repository\MediaRepository;
use App\Domain\Question\Repository\QuestionRepository;
use App\Factory\QueryFactory;

/**
 * Repository.
 */
class AnswerRepository implements RepositoryInterface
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
            "answer",
            AnswerData::class,
            "question_id",
            QuestionRepository::class
        );
    }

    /**
     * Delete dependent data.
     *
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $mediaId = $this->queryFactory->newSelect("answer")->select(["media_id"])
            ->andWhere(["id" => $id])->execute()->fetchColumn(0);
        if ($mediaId) {
            $this->queryFactory->newUpdate("answer", ["media_id" => null])
                ->andWhere(["id" => $id])
                ->execute();
            $this->queryFactory->newDelete("media")
                ->andWhere(["id" => $mediaId])
                ->execute();
        }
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
                $this->queryFactory->newUpdate("answer", ["media_id" => $newMediaId])
                    ->andWhere(["id" => $newId])
                    ->execute();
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
            "question_id" => $data->questionId ?? null,
            "title" => $data->title ?? null,
            "media_id" => $data->mediaId ?? null,
            "is_correct" => isset($data->isCorrect) ? $this->convertBoolToTinyInt((bool)$data->isCorrect) : null,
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
            "media_id",
            "is_correct",
            "order",
            "parameter",
        ];
    }
}
