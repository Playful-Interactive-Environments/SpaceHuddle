<?php

namespace App\Domain\Base\Repository;

/**
 * Trait that checks whether data exists.
 */
trait CheckTrait
{
    /**
     * Check entity.
     *
     * @param array $conditions The WHERE conditions to add with AND
     * @throws GenericException
     * @return bool True if exists
     */
    public function exists(array $conditions = []): bool
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([1]);
        $query->andWhere($conditions);

        return (bool)$query->execute()->rowCount() > 0;
    }

    /**
     * Check entity ID.
     *
     * @param string $id The entity ID.
     * @throws GenericException
     * @return bool True if exists
     */
    public function existsId(string $id): bool
    {
        return self::exists(["id" => $id]);
    }
}
