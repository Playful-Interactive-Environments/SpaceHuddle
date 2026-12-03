<?php

namespace App\Domain\Base\Repository;

use App\Data\AuthorisationData;
use App\Factory\QueryFactory;

/**
 * Description of the common repository functionality.
 */
interface RepositoryInterface
{
    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(
        QueryFactory $queryFactory,
    );

    /**
     * Sets the authorisation data for the repository.
     *
     * @param AuthorisationData $authorisation Current authorisation data.
     * @return void
     */
    public function setAuthorisation(AuthorisationData $authorisation): void;

    /**
     * Gets the authorisation data from the repository.
     *
     * @return AuthorisationData
     */
    public function getAuthorisation(): AuthorisationData;

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return object|array<object>|null The result entity(s).
     */
    public function get(array $conditions = [], array $sortConditions = []): object|array|null;

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return array<object> The result entity(s).
     */
    public function getList(array $conditions = [], array $sortConditions = []): array;

    /**
     * Get list of entities for the parent ID.
     *
     * @param string $parentId The entity parent ID.
     * @throws GenericException
     * @return array<object> The result entity list.
     */
    public function getAll(string $parentId): array;

    /**
     * Get entity by ID.
     *
     * @param string $id The entity ID.
     * @throws GenericException
     * @return object|null The result entity.
     */
    public function getById(string $id): ?object;

    /**
     * Insert entity row.
     *
     * @param object $data The data to be inserted
     * @param bool $insertDependencies If false, ignore insertDependencies function
     * @throws GenericException
     * @return object|null The new created entity
     */
    public function insert(object $data, bool $insertDependencies = true): ?object;

    /**
     * Update entity row.
     *
     * @param object|array $data The entity to change.
     * @throws GenericException
     * @return object|null The result entity.
     */
    public function update(object|array $data): ?object;

    /**
     * Check entity.
     *
     * @param array $conditions The WHERE conditions to add with AND
     * @throws GenericException
     * @return bool True if exists
     */
    public function exists(array $conditions = []): bool;

    /**
     * Check entity ID.
     *
     * @param string $id The entity ID.
     * @throws GenericException
     * @return bool True if exists
     */
    public function existsId(string $id): bool;

    /**
     * Delete entity row.
     *
     * @param string $id The entity ID.
     * @param bool $returnParent If true, return parentId
     * @throws GenericException
     * @return string|null Deleted entity ID
     */
    public function deleteById(string $id, bool $returnParent = false): ?string;

    /**
     * Get the entity table name.
     *
     * @throws GenericException
     * @return string entity table name
     */
    public function getEntityName(): string;

    /**
     * Get the parent repository.
     *
     * @throws GenericException
     * @return RepositoryInterface parent repository
     */
    public function getParentRepository(): RepositoryInterface;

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
    ): ?string;

    /**
     * Checks whether the user is authorised to delete the entry with the specified primary key.
     *
     * @param string|null $id Primary key to be checked.
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationDeleteRole(?string $id): ?string;

    /**
     * Checks whether the user is authorised to read the entry with the specified primary key.
     *
     * @param string|null $id Primary key to be checked.
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationReadRole(?string $id): ?string;
}
