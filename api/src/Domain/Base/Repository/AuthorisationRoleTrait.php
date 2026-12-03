<?php

namespace App\Domain\Base\Repository;

use App\Domain\Session\Type\SessionRoleType;
use Cake\Database\Query\SelectQuery;

/**
 * Trait for checking the access role.
 */
trait AuthorisationRoleTrait
{
    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     *
     * @param string|null $id Primary key to be checked.
     * @param SelectQuery<mixed> $query Database query that determines the role.
     * @param bool $checkParentRole If true, then determine the role from the parent element.
     * @param bool $checkReadRole If true, then determine the parent read role.
     * @param string|null $detailEntity Detail entity which should be modified
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    private function getAuthorisationRoleFromQuery(
        ?string $id,
        SelectQuery $query,
        bool $checkParentRole = true,
        bool $checkReadRole = false,
        ?string $detailEntity = null,
    ): ?string {
        $authorisation = $this->getAuthorisation();
        if (is_null($id)) {
            return SessionRoleType::mapAuthorisationType($authorisation->type);
        }
        $statement = $query->execute();
        $itemCount = $statement->rowCount();
        if ($itemCount > 0) {
            if ($checkParentRole) {
                $parentId = $statement->fetch("assoc")[$this->getParentIdName()];
                if ($checkReadRole) {
                    return $this->getParentRepository()->getAuthorisationReadRole($parentId);
                }

                return $this->getParentRepository()->getAuthorisationRole($parentId, $detailEntity);
            }
            $result = $statement->fetch("assoc");

            return strtoupper($result["role"]);
        }

        return null;
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     *
     * @param string|null $id Primary key to be checked.
     * @param array $conditions The WHERE conditions to add with AND.
     * @param string|null $entityName Name of the rights table.
     * @param bool $checkParentRole If true, then determine the role from the parent element.
     * @param bool $checkReadRole If true, then determine the parent read role.
     * @param string|null $detailEntity Detail entity which should be modified
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    private function getAuthorisationRoleFromCondition(
        ?string $id,
        array $conditions = [],
        ?string $entityName = null,
        bool $checkParentRole = true,
        bool $checkReadRole = false,
        ?string $detailEntity = null,
    ): ?string {
        if (is_null($entityName)) {
            $entityName = $this->getEntityName();
        }
        if (sizeof($conditions) === 0) {
            $conditions = ["id" => $id];
        }
        $query = $this->queryFactory->newSelect($entityName);
        $query->select(["*"])
            ->andWhere($conditions);

        return $this->getAuthorisationRoleFromQuery($id, $query, $checkParentRole, $checkReadRole, $detailEntity);
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     *
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @param bool $checkReadRole If true, then determine the parent read role.
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationRole(
        ?string $id,
        ?string $detailEntity = null,
        bool $checkReadRole = false,
    ): ?string {
        return $this->getAuthorisationRoleFromCondition($id, ["id" => $id], null, true, $checkReadRole, $detailEntity);
    }

    /**
     * Checks whether the user is authorised to delete the entry with the specified primary key.
     *
     * @param string|null $id Primary key to be checked.
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationDeleteRole(?string $id): ?string
    {
        return $this->getAuthorisationRole($id, null, true);
    }

    /**
     * Checks whether the user is authorised to read the entry with the specified primary key.
     *
     * @param string|null $id Primary key to be checked.
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationReadRole(?string $id): ?string
    {
        return $this->getAuthorisationRole($id, null, true);
    }
}
