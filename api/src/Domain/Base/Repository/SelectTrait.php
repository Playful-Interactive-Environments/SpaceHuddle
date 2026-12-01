<?php


namespace App\Domain\Base\Repository;

use Cake\Database\Query;
use DomainException;

/**
 * Trait that provides the read database entries functionality.
 */
trait SelectTrait
{
    /**
     * Get entity query.
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @return Query The result query.
     * @throws GenericException
     */
    protected function getAuthorisationQuery(array $conditions = [], array $sortConditions = []): Query
    {
        $tableName = $this->getEntityName();
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = $this->getAuthorisationCondition($authorisation);

        $query = $this->queryFactory->newSelect($tableName);
        $query->select(["$tableName.*", "participant.color", "participant.symbol", "participant.nickname"])
            ->leftJoin("participant", "participant.id = $tableName.participant_id")
            ->andWhere($authorisation_conditions)
            ->andWhere($conditions)
            ->order($sortConditions);

        return $query;
    }

    /**
     * Get entity query.
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @return Query The result query.
     * @throws GenericException
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): Query
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["*"])
            ->andWhere($conditions)
            ->order($sortConditions);

        return $query;
    }

    /**
     * Get entity.
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @return object|array<object>|null The result entity(s).
     * @throws GenericException
     */
    public function get(array $conditions = [], array $sortConditions = []): null|object|array
    {
        return $this->fetchData($this->getQuery($conditions, $sortConditions));
    }

    /**
     * Get entity.
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @return array<object> The result entity(s).
     * @throws GenericException
     */
    public function getList(array $conditions = [], array $sortConditions = []): array
    {
        return $this->fetchList($this->getQuery($conditions, $sortConditions));
    }

    /**
     * Get list of entities for the parent ID.
     * @param string $parentId The entity parent ID.
     * @return array<object> The result entity list.
     * @throws GenericException
     */
    public function getAll(string $parentId): array
    {
        return $this->getList([$this->getParentIdName() => $parentId]);
    }

    /**
     * Get entity by ID.
     * @param string $id The entity ID.
     * @return object|null The result entity.
     * @throws GenericException
     */
    public function getById(string $id): ?object
    {
        $tableName = $this->getEntityName();
        $result = $this->get(["$tableName.id" => $id]);
        if (!is_object($result)) {
            throw new DomainException("Entity $this->entityName not found");
        }
        return $result;
    }

    /**
     * Fetches all entities from the database query and converts them into an object of the generic result class.
     * @param Query $query Database query.
     * @param string|null $resultClass Name of the result class
     * @return array The result entity(s).
     * @throws GenericException
     */
    protected function fetchList(Query $query, ?string $resultClass = null) : array
    {
        if (is_null($resultClass)) {
            $resultClass = $this->getResultClass();
        }

        $rows = $query->execute()->fetchAll("assoc");
        $result = [];
        if (is_array($rows) and sizeof($rows) > 0) {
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
     * @param Query $query Database query.
     * @param string|null $resultClass Name of the result class
     * @return object|array|null The result entity(s).
     */
    protected function fetchData(Query $query, ?string $resultClass = null) : null|object|array
    {
        $result = $this->fetchList($query, $resultClass);
        if (sizeof($result) > 0) {
            if (sizeof($result) === 1) {
                return $result[0];
            } else {
                return $result;
            }
        }
        return null;
    }

    /**
     * Add additional result properties
     * @param object $data Idea data
     */
    protected function addResultProperties(object $data): void
    {
    }
}
