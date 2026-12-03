<?php

namespace App\Domain\Base\Repository;

use Cake\Database\Query\SelectQuery;

/**
 * Trait that provides the read database entries functionality.
 */
trait SelectTrait
{
    /**
     * Get entity query.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return SelectQuery<mixed> The result query.
     */
    protected function getAuthorisationQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        $tableName = $this->getEntityName();
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = $this->getAuthorisationCondition($authorisation);

        $query = $this->queryFactory->newSelect($tableName);
        $query->select([
            "$tableName.*",
            "participant.color",
            "participant.symbol",
            "participant.nickname",
            "participant.is_moderator",
        ])
            ->leftJoin("participant", "participant.id = $tableName.participant_id")
            ->andWhere($authorisation_conditions)
            ->andWhere($conditions)
            ->orderBy($sortConditions);

        return $query;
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
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["*"])
            ->andWhere($conditions)
            ->orderBy($sortConditions);

        return $query;
    }

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return object|array<object>|null The result entity(s).
     */
    public function get(array $conditions = [], array $sortConditions = []): object|array|null
    {
        return $this->fetchData($this->getQuery($conditions, $sortConditions));
    }

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return array<object> The result entity(s).
     */
    public function getList(array $conditions = [], array $sortConditions = []): array
    {
        return $this->fetchList($this->getQuery($conditions, $sortConditions));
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
        return $this->getList([$this->getParentIdName() => $parentId]);
    }

    /**
     * Get entity by ID.
     *
     * @param string $id The entity ID.
     * @throws GenericException
     * @return object|null The result entity.
     */
    public function getById(string $id): ?object
    {
        $tableName = $this->getEntityName();
        $result = $this->get(["$tableName.id" => $id]);
        if (!is_object($result)) {
            throw new \DomainException("Entity $this->entityName not found");
        }

        return $result;
    }

    /**
     * Fetches all entities from the database query and converts them into an object of the generic result class.
     *
     * @param SelectQuery<mixed> $query Database query.
     * @param string|null $resultClass Name of the result class
     * @throws GenericException
     * @return array The result entity(s).
     */
    protected function fetchList(SelectQuery $query, ?string $resultClass = null): array
    {
        if (is_null($resultClass)) {
            $resultClass = $this->getResultClass();
        }

        $rows = $query->execute()->fetchAll("assoc");
        $result = [];
        if (sizeof($rows) > 0) {
            foreach ($rows as $resultItem) {
                $data = new $resultClass($resultItem);
                if ($resultClass == $this->getResultClass()) {
                    $this->addResultProperties($data);
                }
                array_push($result, $data);
            }
        }

        return $result;
    }

    /**
     * Fetches all entities from the database query and converts them into an object of the generic result class.
     *
     * @param SelectQuery<mixed> $query Database query.
     * @param string|null $resultClass Name of the result class
     * @return object|array|null The result entity(s).
     */
    protected function fetchData(SelectQuery $query, ?string $resultClass = null): object|array|null
    {
        $result = $this->fetchList($query, $resultClass);
        if (sizeof($result) > 0) {
            if (sizeof($result) === 1) {
                return $result[0];
            }

            return $result;
        }

        return null;
    }

    /**
     * Add additional result properties.
     *
     * @param object $data Idea data
     */
    protected function addResultProperties(object $data): void
    {
    }
}
