<?php

namespace App\Domain\IdeaTag\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Idea\Repository\IdeaRepository;
use App\Domain\IdeaTag\Data\IdeaTagData;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class IdeaTagRepository implements RepositoryInterface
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
            "idea_tag",
            IdeaTagData::class,
            "idea_id",
            IdeaRepository::class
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
            $authorisation_conditions = [
                "idea_tag.participant_id" => $authorisation->id,
            ];
        }

        return $authorisation_conditions;
    }

    /**
     * Get entity.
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
     * Has entity changes.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @throws GenericException
     * @return ModificationData Modification Data
     */
    public function lastModificationByConditions(array $conditions = []): ModificationData
    {
        return $this->lastModificationByConditionsAuthorised($conditions);
    }

    /**
     * Checks if the voting is already done.
     *
     * @param string $ideaId Idea Id to be checked.
     * @param string $tag Tag to be checked.
     * @return bool If true, the vote exists.
     */
    public function tagExists(string $ideaId, string $tag): bool
    {
        $authorisation = $this->getAuthorisation();
        $conditions = [
            "idea_id" => $ideaId,
            "name" => $tag,
        ];
        $participantId = $this->getActingParticipantIdForIdea($ideaId);
        if ($participantId) {
            $conditions["participant_id"] = $participantId;
        }

        $query = $this->queryFactory->newSelect("idea_tag");
        $query->select(["id"])
            ->andWhere($conditions);

        return $query->execute()->rowCount() >= 1;
    }

    /**
     * Convert to array.
     *
     * @param object $data The entity data
     * @param bool $insertDependencies
     * @return array<string, mixed> The array
     */
    /**
     * Insert a tag for the acting participant (participant or moderator participant).
     *
     * @param object $data The tag data
     * @param bool $insertDependencies Not used
     * @return object|null The new tag
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        $participantId = $this->getActingParticipantIdForIdea($data->ideaId ?? null);
        if (!$participantId) {
            throw new \DomainException("No participant for the tag found.");
        }
        $data->participantId = $participantId;
        $data->id = uuid_create();
        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->unsetUnused($this->formatDatabaseInput($data), $usedKeys);
        $this->queryFactory->newInsert($this->getEntityName(), $row)->execute();

        return $this->getById($data->id);
    }

    /**
     * Acting participant in the session of an idea.
     *
     * @param string|null $ideaId Idea id
     * @return string|null Participant id
     */
    private function getActingParticipantIdForIdea(?string $ideaId): ?string
    {
        $taskId = $ideaId ? $this->queryFactory->newSelect("idea")->select(["task_id"])
            ->andWhere(["id" => $ideaId])->execute()->fetchColumn(0) : null;

        return $taskId ? $this->getActingParticipantIdForTask($taskId) : null;
    }

    /**
     * Convert the entity data into the database format.
     *
     * @param object $data The entity data
     *
     * @return array The database row
     */
    protected function formatDatabaseInput(object $data): array
    {
        return [
            "id" => $data->id ?? null,
            "idea_id" => $data->ideaId ?? null,
            "participant_id" => $data->participantId ?? null,
            "type" => $data->type ?? null,
            "name" => $data->name ?? null,
        ];
    }
}
