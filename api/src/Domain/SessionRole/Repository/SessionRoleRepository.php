<?php

namespace App\Domain\SessionRole\Repository;

use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\EncryptTrait;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Participant\Repository\ParticipantRepository;
use App\Domain\Session\Repository\SessionRepository;
use App\Domain\SessionRole\Data\SessionRoleData;
use App\Domain\User\Repository\UserRepository;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class SessionRoleRepository implements RepositoryInterface
{
    use RepositoryTrait;
    use EncryptTrait;

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "session_role",
            SessionRoleData::class,
            "session_id",
            SessionRepository::class
        );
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
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([
            "session_role.*",
            "user.username",
            "participant.color",
            "participant.symbol",
            "participant.nickname",
            "participant.is_moderator",
            "user.invited",
        ])
            ->innerJoin("user", "session_role.user_id = user.id")
            ->innerJoin("participant", "participant.id = session_role.participant_id")
            ->andWhere($conditions)
            ->orderBy($sortConditions);

        return $query;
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
        $query->select(["session_role.timestamp"])
            ->andWhere($conditions)
            ->orderBy(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Get entity by ID.
     *
     * @param string $id The entity ID.
     * @throws GenericException
     * @return SessionRoleData|null The result entity.
     */
    public function getById(string $id): ?SessionRoleData
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser()) {
            $result = $this->get([
                "session_role.session_id" => $id,
                "session_role.user_id" => $authorisation->id,
            ]);
            if (!is_object($result)) {
                throw new \DomainException("Entity $this->entityName not found");
            }

            return $result;
        }

        return null;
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
        return $this->getList(["session_role.session_id" => $parentId]);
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
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser()) {
            return $this->lastModificationByConditions([
                "session_role.session_id" => $id,
                "session_role.user_id" => $authorisation->id,
            ]);
        }

        return ModificationData::getEmpty();
    }

    /**
     * Get entity by session ID and username.
     *
     * @param string $sessionId The session ID.
     * @param string $username The username.
     * @throws GenericException
     * @return SessionRoleData|null The result entity.
     */
    public function getByUsername(string $sessionId, string $username): ?SessionRoleData
    {
        $userId = $this->getUserId($username);
        if (is_null($userId)) {
            return null;
        }
        $result = $this->get([
            "session_role.session_id" => $sessionId,
            "session_role.user_id" => $userId,
        ]);

        return $result;
    }

    /**
     * Get session name by session ID.
     *
     * @param string $sessionId The session ID.
     * @return string The session name.
     */
    public function getSessionName(string $sessionId): string
    {
        $query = $this->queryFactory->newSelect("session");
        $query->select(["title"])
            ->andWhere(["id" => $sessionId]);

        $rows = $query->execute()->fetchAll("assoc");
        if (sizeof($rows) > 0) {
            return $rows[0]["title"];
        }

        return "";
    }

    /**
     * Verifies that the username entered is the logged in user.
     *
     * @param string $username Username to check.
     * @throws GenericException
     * @return bool If true, the username entered is the logged in user.
     */
    public function isOwnUsername(string $username): bool
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser()) {
            $query = $this->queryFactory->newSelect("user");
            $query->select(["id"])
                ->andWhere([
                    "username" => $username,
                    "id" => $authorisation->id,
                ]);

            return $query->execute()->rowCount() == 1;
        }

        return false;
    }

    /**
     * Evaluates whether the give username is valid.
     *
     * @param string $username Username to be checked.
     * @return string|null User Id
     */
    public function getUserId(string $username): ?string
    {
        $query = $this->queryFactory->newSelect("user");
        $query->select(["id"])
            ->andWhere([
                "username" => $username,
            ]);

        $result = $query->execute()->fetch("assoc");
        if (is_array($result)) {
            return $result["id"];
        }

        return null;
    }

    /**
     * Insert session row.
     *
     * @param object $data The session role data
     * @param bool $insertDependencies If false, ignore insertDependencies function
     * @throws GenericException
     * @return object|null The new session
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        $result = $this->getByUsername($data->sessionId, $data->username);
        if (is_null($result)) {
            $data->userId = $this->getUserId($data->username);
            $isInvited = false;

            if (is_null($data->userId)) {
                $userRepository = new UserRepository($this->queryFactory);
                $data->userId = $userRepository->inviteUser($data->username);
                $isInvited = true;
            }

            $participantRepository = new ParticipantRepository($this->queryFactory);
            $participantRepository->setAuthorisation($this->getAuthorisation());
            // default symbol for moderator and facilitator
            $participant = $participantRepository->insertModerator(
                $data->sessionId,
                null,
                strtoupper($data->role ?? "") == "FACILITATOR" ? "user-ninja" : "user"
            );
            $data->participantId = $participant->id;

            $usedKeys = array_values($this->translateKeys((array)$data));
            $row = $this->formatDatabaseInput($data);
            $row = $this->unsetUnused($row, $usedKeys);

            $query = $this->queryFactory->newInsert($this->getEntityName(), $row);
            $query->execute();

            $result = $this->getByUsername($data->sessionId, $data->username);
            if ($isInvited) {
                $result->invited = true;
            }
        } else {
            $result = $this->update($data);
        }

        return $result;
    }

    /**
     * Update entity row.
     *
     * @param object|array $data The entity to change.
     * @throws GenericException
     * @return object|null The result entity.
     */
    public function update(object|array $data): ?object
    {
        if (!is_array($data)) {
            $username = $data->username;
            $usedKeys = array_values($this->translateKeys((array)$data));
            $data = $this->formatDatabaseInput($data);
            $data = $this->unsetUnused($data, $usedKeys);
        } else {
            $username = $data["username"];
        }
        $data["user_id"] = $this->getUserId($username);

        $query = $this->queryFactory->newUpdate(
            $this->getEntityName(),
            [
                "role" => $data["role"],
                "timestamp" => date('Y-m-d H:i:s'),
            ]
        )
            ->andWhere([
                "session_id" => $data["session_id"],
                "user_id" => $data["user_id"],
            ]);
        $query->execute();

        return $this->getByUsername($data["session_id"], $username);
    }

    /**
     * Delete entity row.
     *
     * @param object $data The session role data
     * @throws GenericException
     * @return void
     */
    public function delete(object $data): void
    {
        $data->userId = $this->getUserId($data->username);
        $participantId = $this->queryFactory->newSelect("session_role")
            ->select(["participant_id"])
            ->andWhere([
                "session_id" => $data->sessionId,
                "user_id" => $data->userId,
            ])
            ->execute()
            ->fetch("assoc")["participant_id"];
        $this->queryFactory->newDelete($this->getEntityName())
            ->andWhere([
                "session_id" => $data->sessionId,
                "user_id" => $data->userId,
            ])
            ->execute();
        $this->deleteModeratorParticipant($participantId);
    }

    /**
     * Delete entity row for logged in user.
     *
     * @param string $sessionId The session role data
     * @throws GenericException
     * @return void
     */
    public function deleteOwn(string $sessionId): void
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser()) {
            $participantId = $this->queryFactory->newSelect("session_role")
                ->select(["participant_id"])
                ->andWhere([
                    "session_id" => $sessionId,
                    "user_id" => $authorisation->id,
                ])
                ->execute()
                ->fetch("assoc")["participant_id"];
            $this->queryFactory->newDelete($this->getEntityName())
                ->andWhere([
                    "session_id" => $sessionId,
                    "user_id" => $authorisation->id,
                ])
                ->execute();
            $this->deleteModeratorParticipant($participantId);
        }
    }

    /**
     * Clone entity row.
     *
     * @param string $oldId Old table primary key
     * @param string|null $newParentId New parent key value to be inserted
     * @param bool $cloneDependencies If false, ignore cloneDependencies function
     * @param string|null $batchId The batch id the clone belongs to
     * @return string|null The new created entity id
     */
    public function clone(
        string $oldId,
        ?string $newParentId = null,
        bool $cloneDependencies = true,
        ?string &$batchId = null,
    ): ?string {
        // Every role in the new session gets its own moderator participant (same avatar as in the old session).
        $participantRepository = new ParticipantRepository($this->queryFactory);
        $participantRepository->setAuthorisation($this->getAuthorisation());
        $roles = $this->queryFactory->newSelect("session_role")
            ->select(["session_role.user_id", "session_role.role", "participant.symbol", "participant.color"])
            ->innerJoin("participant", "session_role.participant_id = participant.id")
            ->andWhere(["session_role.session_id" => $oldId])
            ->execute()
            ->fetchAll("assoc");
        foreach ($roles as $role) {
            $exists = $this->queryFactory->newSelect("session_role")
                ->select(["user_id"])
                ->andWhere(["session_id" => $newParentId, "user_id" => $role["user_id"]])
                ->execute()
                ->rowCount() > 0;
            if ($exists) {
                continue;
            }
            $participant = $participantRepository->insertModerator($newParentId, $role["color"], $role["symbol"]);
            $this->queryFactory->newInsert("session_role", [
                "session_id" => $newParentId,
                "user_id" => $role["user_id"],
                "participant_id" => $participant->id,
                "role" => $role["role"],
            ])->execute();
        }

        return null;
    }

    /**
     * Delete the moderator participant of a removed session role (dependent rows are deleted by the foreign keys).
     *
     * @param string|null $participantId The participant ID.
     * @return void
     */
    private function deleteModeratorParticipant(?string $participantId): void
    {
        if ($participantId) {
            $participantRepository = new ParticipantRepository($this->queryFactory);
            $participantRepository->setAuthorisation($this->getAuthorisation());
            $participantRepository->deleteById($participantId);
        }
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
            "session_id" => $data->sessionId ?? null,
            "user_id" => $data->userId ?? null,
            "participant_id" => $data->participantId ?? null,
            "role" => $data->role ?? null,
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
            "user_id",
            "participant_id",
            "role",
        ];
    }
}
