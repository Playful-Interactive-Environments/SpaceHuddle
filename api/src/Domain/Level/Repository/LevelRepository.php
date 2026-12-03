<?php

namespace App\Domain\Level\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Level\Data\LevelData;
use App\Domain\Task\Repository\TaskRepository;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class LevelRepository implements RepositoryInterface
{
    use RepositoryTrait {
        RepositoryTrait::update as private genericUpdate;
        RepositoryTrait::deleteById as private genericDeleteById;
    }

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "level",
            LevelData::class,
            "task_id",
            TaskRepository::class
        );
    }

    /**
     * Gets the authorisation condition for the entity.
     *
     * @param AuthorisationData $authorisation Current authorisation data.
     * @return array authorisation condition
     */
    protected function getAuthorisationCondition(AuthorisationData $authorisation): array
    {
        $authorisation_conditions = [];
        if ($authorisation->isParticipant()) {
            // own levels, active levels and game instances (shopit: open games can be joined)
            $authorisation_conditions = ["OR" => [
                "level.participant_id" => $authorisation->id,
                "level.is_active" => 1,
                "level.type" => "game",
            ]];
        }

        return $authorisation_conditions;
    }

    /**
     * Get entity query.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return SelectQuery<mixed> The result query.
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        return $this->getAuthorisationQuery($conditions, $sortConditions);
    }

    /**
     * Add additional result properties.
     *
     * @param LevelData $data Idea data
     */
    protected function addResultProperties(LevelData $data): void
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant()) {
            $data->isOwn = ($data->participantId == $authorisation->id);
        }
    }

    /**
     * Update a level. Participants may change their own levels and game instances (type game).
     *
     * @param object|array<string, mixed> $data The level data
     * @return object|null The level
     */
    public function update(object|array $data): ?object
    {
        $this->checkParticipantChange(is_array($data) ? ($data["id"] ?? "") : ($data->id ?? ""));

        return $this->genericUpdate($data);
    }

    /**
     * Delete a level. Participants may delete their own levels and game instances (type game).
     *
     * @param string $id Level id
     * @param bool $returnParent Return the parent id
     * @return string|null Parent id
     */
    public function deleteById(string $id, bool $returnParent = false): ?string
    {
        $this->checkParticipantChange($id);

        return $this->genericDeleteById($id, $returnParent);
    }

    /**
     * Participants may only change their own levels and shared game instances.
     *
     * @param string $id Level id
     * @return void
     */
    private function checkParticipantChange(string $id): void
    {
        $authorisation = $this->getAuthorisation();
        if (!$authorisation->isParticipant()) {
            return;
        }
        $row = $this->queryFactory->newSelect("level")
            ->select(["participant_id", "type"])
            ->andWhere(["id" => $id])
            ->execute()
            ->fetch("assoc");
        if ($row && $row["type"] !== "game" && $row["participant_id"] !== $authorisation->id) {
            throw new \DomainException("Participants can only change their own levels.");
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
        $this->queryFactory->newDelete("level_result")
            ->andWhere(["level_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("level_trace")
            ->andWhere(["level_id" => $id])
            ->execute();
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
            "participant_id" => $data->participantId ?? null,
            "media_id" => $data->mediaId ?? null,
            "type" => $data->type ?? null,
            "name" => $data->name ?? null,
            "description" => $data->description ?? null,
            "is_active" => isset($data->isActive) ? $this->convertBoolToTinyInt((bool)$data->isActive) : null,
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
            "type",
            "media_id",
            "name",
            "description",
            "is_active",
            "order",
            "parameter",
        ];
    }
}
