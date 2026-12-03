<?php

namespace App\Domain\Tutorial\Repository;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Tutorial\Data\TutorialData;
use App\Domain\User\Repository\UserRepository;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class TutorialRepository implements RepositoryInterface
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
            "tutorial",
            TutorialData::class,
            "user_id",
            UserRepository::class
        );
    }

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return SelectQuery<mixed> The result Query.
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser()) {
            $query = $this->queryFactory->newSelect($this->getEntityName());
            $query->select(["*"])
                ->andWhere(["user_id" => $authorisation->id])
                ->andWhere($conditions)
                ->orderBy($sortConditions);

            return $query;
        } elseif ($authorisation->isParticipant()) {
            $query = $this->queryFactory->newSelect("tutorial_participant");
            $query->select(["*"])
                ->andWhere(["participant_id" => $authorisation->id])
                ->andWhere($conditions)
                ->orderBy($sortConditions);

            return $query;
        }

        return $this->queryFactory->newQuery();
    }

    /**
     * Get list of entities for the parent ID.
     *
     * @param string $parentId The entity parent ID.
     * @throws GenericException
     * @return array<object> The result entity list.
     */
    public function getAll(string $parentId): array
    {
        return $this->getList();
    }

    /**
     * Insert entity row.
     *
     * @param object $data The data to be inserted
     * @param bool $insertDependencies If false, ignore insertDependencies function
     * @throws GenericException
     * @return object|null The new created entity
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isLoggedIn()) {
            $condition = [
                "step" => $data->step,
                "type" => $data->type,
            ];
            $result = $this->get($condition);
            if (is_null($result)) {
                $usedKeys = array_values($this->translateKeys((array)$data));
                $row = $this->formatDatabaseInput($data);
                $row = $this->unsetUnused($row, $usedKeys);
                if ($authorisation->isUser()) {
                    $this->queryFactory
                        ->newInsert($this->getEntityName(), $row)
                        ->execute();
                } else {
                    $this->queryFactory
                        ->newInsert("tutorial_participant", $row)
                        ->execute();
                }

                return $this->get($condition);
            }
        }

        return null;
    }

    /**
     * Convert to array.
     *
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser()) {
            return [
                "user_id" => $authorisation->id ?? null,
                "step" => $data->step ?? null,
                "type" => $data->type ?? null,
                "order" => $data->order ?? 0,
            ];
        }

        return [
            "participant_id" => $authorisation->id ?? null,
            "step" => $data->step ?? null,
            "type" => $data->type ?? null,
            "order" => $data->order ?? 0,
        ];
    }
}
