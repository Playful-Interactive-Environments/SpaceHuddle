<?php

namespace App\Domain\Base\Repository;

use App\Domain\Base\Data\ModificationData;
use Cake\Database\Query\SelectQuery;

/**
 * Trait that provides the update database entries functionality.
 */
trait ModificationTrait
{
    /**
     * format timestamp.
     *
     * @param SelectQuery<mixed> $query Cake PHP SelectQuery
     * @return ModificationData Modification Data
     */
    private function getLastModificationTimestamp(SelectQuery $query): ModificationData
    {
        $now = date_create()->getTimestamp();
        $rows = $query->execute()->fetchAll();
        if (sizeof($rows) > 0) {
            return new ModificationData([
                "lastModification" => strtotime($rows[0][0]),
                "callTimestamp" => $now,
                "rowCount" => sizeof($rows),
            ]);
        }

        return ModificationData::getEmpty();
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
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["timestamp"])
            ->andWhere($conditions)
            ->orderBy(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Has entity changes.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @throws GenericException
     * @return ModificationData Modification Data
     */
    public function lastModificationByConditionsAuthorised(array $conditions = []): ModificationData
    {
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = $this->getAuthorisationCondition($authorisation);

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["timestamp"])
            ->andWhere($conditions)
            ->andWhere($authorisation_conditions)
            ->orderBy(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Has entity changes.
     *
     * @param string $id The entity ID.
     * @throws GenericException
     * @return ModificationData Modification Data
     */
    public function lastModificationById(string $id): ModificationData
    {
        return $this->lastModificationByConditions(["id" => $id]);
    }

    /**
     * Has changes for the parent ID.
     *
     * @param string $parentId The entity parent ID.
     * @throws GenericException
     * @return ModificationData Modification Data
     */
    public function lastModificationByParentId(string $parentId): ModificationData
    {
        return $this->lastModificationByConditions([$this->getParentIdName() => $parentId]);
    }
}
