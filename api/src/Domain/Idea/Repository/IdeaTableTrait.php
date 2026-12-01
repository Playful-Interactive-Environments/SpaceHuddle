<?php

namespace App\Domain\Idea\Repository;

use DomainException;
use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Media\Data\MediaData;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\Media\Repository\MediaRepository;
use App\Domain\Task\Type\TaskType;
use Selective\ArrayReader\ArrayReader;

trait IdeaTableTrait
{
    /**
     * The type of selection task.
     * @var string
     */
    protected string $taskTypeSelection = TaskType::SELECTION;

    /**
     * The type of information task.
     * @var string
     */
    protected string $taskTypeInformation = TaskType::INFORMATION;

    /**
     * The type of playing task.
     * @var string
     */
    protected string $taskTypePlaying = TaskType::PLAYING;

    /**
     * Get entity by ID.
     * @param string $id The entity ID.
     * @return object|null The result entity.
     */
    public function getById(string $id): ?object
    {
        $result = $this->get([
            "idea.id" => $id
        ]);
        if (!is_object($result)) {
            throw new DomainException("Entity $this->entityName not found");
        }
        return $result;
    }

    /**
     * Has entity changes
     * @param array $conditions The WHERE conditions to add with AND.
     * @return ModificationData Modification Data
     * @throws GenericException
     */
    public function lastModificationByConditions(array $conditions = []): ModificationData
    {
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = $this->getAuthorisationCondition($authorisation);

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["idea.timestamp"])
            ->innerJoin("task", "task.id = idea.task_id")
            ->andWhere($authorisation_conditions)
            ->andWhere(["task.task_type" => $this->taskType])
            ->andWhere($conditions)
            ->order(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Get media data for entity
     * @param string $id The entity ID.
     * @return array<object> The result image.
     */
    public function getMediaData(string $id): array
    {
        $query = $this->queryFactory->newSelect("idea_media");
        $query->select([
            "media.id",
            "media.type",
            "media.name",
            "media.description",
            "media.data",
            "media.url",
            "media.timestamp"
        ])
            ->innerJoin("media", "idea_media.media_id = media.id")
            ->andWhere([
                "idea_media.idea_id" => $id
            ]);

        return $this->fetchList($query, MediaData::class);
    }

    /**
     * Add the media data for a entity row.
     * @param object $data The data to be inserted
     */
    public function addMediaData(object $data): array | object | null
    {
        $media = new MediaRepository($this->queryFactory);
        $media_data = (object) [
            "type" => $data->type ?? null,
            "name" => $data->name ?? null,
            "description" => $data->description ?? null,
            "data" => $data->data ?? null,
            "url" => $data->url ?? null,
            "timestamp" => date("Y-m-d H:i:s")
        ];
        $media_data = $media->insert($media_data);

        $this->queryFactory->newInsert("idea_media", [
            "idea_id" => $data->idea_id ?? null,
            "media_id" => $media_data->id ?? null
        ])
            ->execute();

        return $media_data;
    }

    /**
     * Checks if the task fit the idea task type.
     * @param string $taskId The task ID.
     * @return bool If true, the data match.
     */
    public function taskHasCorrectTaskType(string $taskId): bool
    {
        $query = $this->queryFactory->newSelect("task");
        $query->select(["id"])
            ->whereInList(
                "task_type",
                [$this->taskType, $this->taskTypeSelection, $this->taskTypeInformation, $this->taskTypePlaying]
            )
            ->andWhere([
                "id" => $taskId
            ]);

        return ($query->execute()->rowCount() == 1);
    }

    /**
     * Delete dependent data.
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $query = $this->queryFactory->newSelect("idea");
        $query->select(["id"]);
        $query->andWhere(["reference_id" => $id]);

        $references = $query->execute()->fetchAll("assoc");
        if (is_array($references)) {
            foreach ($references as $reference) {
                $parentId = $reference["id"];
                if ($parentId) {
                    // ideas that reference the deleted idea (copies) are deleted as well
                    $this->deleteById($parentId);
                }
            }
        }

        $task = new TaskRepository($this->queryFactory);
        $task->removeInputDependency(null, $id);

        $this->queryFactory->newDelete("vote")
            ->andWhere(["idea_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("hierarchy")
            ->andWhere(["category_idea_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("hierarchy")
            ->andWhere(["sub_idea_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("idea_selection")
            ->andWhere(["idea_id" => $id])
            ->execute();

        $mediaIdList = array_column($this->queryFactory->newSelect("idea_media")->select(["media_id"])
            ->andWhere(["idea_id" => $id])->execute()->fetchAll("assoc"), "media_id");

        $this->queryFactory->newDelete("idea_media")
            ->andWhere(["idea_id" => $id])
            ->execute();

        if (sizeof($mediaIdList) > 0) {
            $this->queryFactory->newDelete("media")
                ->whereInList("media.id", $mediaIdList)
                ->execute();
        }

        $this->queryFactory->newDelete("idea_tag")
            ->andWhere(["idea_id" => $id])
            ->execute();
    }


    /**
     * Checks whether the user has already submitted the idea.
     * @param object $data The data to be inserted
     * @return bool If true, the idea has already been submitted.
     */
    public function isNew(object $data): bool
    {
        if (isset($data->taskId)) {
            $authorisation = $this->getAuthorisation();
            $participant_id = $data->participantId ?? null;
            if ($authorisation->isParticipant()) {
                $participant_id = $data->participantId ?? $authorisation->id;
            }
            $condition = [
                "task_id" => $data->taskId,
                "participant_id" => $participant_id,
                "keywords" => $data->keywords ?? null,
                "description" => $data->description ?? null
            ];
            foreach ($condition as $key => $value) {
                if (is_null($value)) {
                    $condition["$key is"] = $value;
                    unset($condition[$key]);
                }
            }

            $query = $this->queryFactory->newSelect("idea");
            $query->select(["id"])
                ->andWhere($condition);

            return ($query->execute()->rowCount() == 0);
        }
        return false;
    }

    /**
     * Convert to array.
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        $input = [
            "id" => $data->id ?? null,
            "task_id" => $data->taskId ?? null,
            "participant_id" => $data->participantId ?? null,
            "reference_id" => $data->referenceId ?? null,
            "state" => $data->state ?? null,
            "keywords" => $data->keywords ?? null,
            "description" => $data->description ?? null,
            "color" => $data->color ?? null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null,
            "order" => $data->order ?? null,
            "timestamp" => $data->timestamp ?? null
        ];
        if (!$input["participant_id"]) {
            unset($input["participant_id"]);
        }
        return $input;
    }

    /**
     * Include dependent data.
     * @param string $oldId Old idea primary key
     * @param string $newId New idea primary key
     * @param string $batchId The batch id the clone belongs to
     * @return void
     */
    protected function cloneDependencies(
        string $oldId,
        string $newId,
        string $batchId
    ): void {
        $rows_media = $this->queryFactory->newSelect("idea_media")
            ->select([
                "idea_media.media_id",
            ])
            ->andWhere(["idea_media.idea_id" => $oldId])
            ->execute()
            ->fetchAll("assoc");

        if (is_array($rows_media) and sizeof($rows_media) > 0) {
            $media = new MediaRepository($this->queryFactory);
            foreach ($rows_media as $resultItem) {
                $reader = new ArrayReader($resultItem);
                $media_id = $reader->findString("media_id");
                $newMediaId = $media->clone($media_id, null, true, $batchId);
                if ($newMediaId) {
                    $this->queryFactory->newInsert(
                        "idea_media",
                        [
                            "idea_id" => $newId,
                            "media_id" => $newMediaId
                        ]
                    )
                        ->execute()
                        ->rowCount();
                }
            }
        }
    }

    /**
     * List of columns to be cloned
     * @return array<string> The array
     */
    protected function cloneColumns(): array
    {
        return [
            "state",
            "keywords",
            "description",
            "color",
            "parameter",
            "order"
        ];
    }
}
