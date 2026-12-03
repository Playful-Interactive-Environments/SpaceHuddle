<?php

namespace App\Domain\Folder\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Folder\Data\FolderData;
use App\Domain\Session\Type\SessionRoleType;
use App\Domain\User\Repository\UserRepository;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class FolderRepository implements RepositoryInterface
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
            "folder",
            FolderData::class,
            "user_id",
            UserRepository::class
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
        if ($authorisation->isUser()) {
            $authorisation_conditions = [
                "user_id" => $authorisation->id,
            ];
        }

        return $authorisation_conditions;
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
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser() && !is_null($authorisation->id)) {
            $existCount = $this->queryFactory->newSelect("folder")
                ->select([1])
                ->andWhere(["id" => $id, "user_id" => $authorisation->id])
                ->execute()->rowCount();
            if ($existCount === 1) {
                return strtoupper(SessionRoleType::OWNER);
            }
        }

        return strtoupper(SessionRoleType::UNKNOWN);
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
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = $this->getAuthorisationCondition($authorisation);
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["*"])
            ->andWhere($conditions)
            ->andWhere($authorisation_conditions)
            ->orderBy($sortConditions);

        return $query;
    }

    /**
     * Get list of entities for the parent ID.
     *
     * @param string|null $parentId The entity parent ID.
     * @throws GenericException
     * @return array<object> The result entity list.
     */
    public function getAll(?string $parentId): array
    {
        if ($parentId) {
            return $this->getList(["parent_id" => $parentId]);
        }

        return $this->getList();
    }

    /**
     * Delete dependent data.
     *
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $query = $this->queryFactory->newSelect("folder");
        $query->select(["id"]);
        $query->andWhere(["parent_id" => $id]);

        $result = $query->execute()->fetchAll("assoc");
        foreach ($result as $resultItem) {
            $subFolderId = $resultItem["id"];
            $this->deleteById($subFolderId);
        }

        $this->queryFactory->newDelete("folder_session")
            ->andWhere(["folder_id" => $id])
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
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser()) {
            return [
                "id" => $data->id ?? null,
                "user_id" => $authorisation->id ?? null,
                "parent_id" => $data->parentId ?? null,
                "name" => $data->name ?? null,
            ];
        }

        return [
            "id" => $data->id ?? null,
            "parent_id" => $data->parentId ?? null,
            "name" => $data->name ?? null,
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
            "parent_id",
            "name",
        ];
    }
}
