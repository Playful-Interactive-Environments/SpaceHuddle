<?php

namespace App\Domain\User\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\EncryptTrait;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Base\Service\MailTrait;
use App\Domain\Session\Repository\SessionRepository;
use App\Domain\User\Data\UserAdminData;
use App\Domain\User\Data\UserData;
use App\Domain\Session\Type\SessionRoleType;
use App\Domain\User\Type\UserRoleType;
use App\Factory\QueryFactory;

/**
 * Repository.
 */
final class UserRepository implements RepositoryInterface
{
    use EncryptTrait;
    use RepositoryTrait {
        RepositoryTrait::insert as private genericInsert;
        RepositoryTrait::update as private genericUpdate;
    }
    use MailTrait;

    /**
     * The constructor.
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory,)
    {
        $this->setUp($queryFactory, "user", UserData::class);
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @return string|null Role with which the user is authorised to access the entry.
     * @throws GenericException
     */
    public function getAuthorisationRole(?string $id, string | null $detailEntity = null): ?string
    {
        $authorisation = $this->getAuthorisation();
        return SessionRoleType::mapAuthorisationType($authorisation->type);
    }

    /**
     * Insert user row.
     * @param object $data The user data
     * @param bool $insertDependencies If false, ignore insertDependencies function
     * @return object|null The new user
     * @throws GenericException
     */
    public function insert(object $data, bool $insertDependencies = true): object|null
    {
        $user = $this->getUserByName($data->username);
        if ($user && !$user->confirmed && $user->invited) {
            $row = [
                "id" => $user->id,
                "password" => self::encryptText($data->password),
                "language" => $data->language,
                "invited" => 0,
                "timestamp" => date('Y-m-d H:i:s')
            ];
            return $this->genericUpdate($row);
        } else {
            $data->password = self::encryptText($data->password);
            return $this->genericInsert($data, $insertDependencies);
        }
    }

    /**
     * Include dependent data.
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function insertDependencies(string $id, array|object|null $parameter): void
    {
        $sessionRepository = new SessionRepository($this->queryFactory);
        $list = $sessionRepository->getPublicSessions(false);
        foreach ($list as $item) {
            $data = (object)((array)$item);
            $data->templateId = $item->id;
            unset($data->id);
            unset($data->connectionKey);
            unset($data->creationDate);
            unset($data->publicScreenModuleId);
            unset($data->role);
            unset($data->visibility);
            unset($data->topicCount);
            unset($data->taskCount);
            unset($data->allowAnonymous);
            $sessionRepository->setAuthorisation(AuthorisationData::instanceFromUserId($id));
            $sessionRepository->createFromTemplate($data);
        }
    }

    /**
     * Invite a user to participate in a session.
     * @param string $username The email that should be invited.
     * @return string The user ID
     * @throws GenericException
     */
    public function inviteUser(string $username): string
    {
        $id = uuid_create();

        $row = [
            "id" => $id,
            "username" => $username,
            "password" => '',
            "role" => UserRoleType::USER,
            "confirmed" => 0,
            "invited" => 1,
        ];

        $this->queryFactory->newInsert($this->getEntityName(), $row)
            ->execute();

        /*$this->sendMailWithTokenUrl(
            $username,
            "You have been invited to a session in #application",
            "Click this link to confirm the invitation.",
            "confirm invitation",
            "invite",
            "invite",
        );*/
        return $id;
    }

    /**
     * Get user by username.
     * @param string $username The username.
     * @return object|null The user.
     * @throws GenericException
     */
    public function getUserByName(string $username): object|null
    {
        return $this->get(["username" => $username]);
    }

    /**
     * Get list of entities for the parent ID.
     * @param string $parentId The entity parent ID.
     * @return array<UserAdminData> The result entity list.
     * @throws GenericException
     */
    public function getAll(string $parentId): array
    {
        $query = $this->queryFactory->newSelect('user_state');
        $query->select(["*"])->order(["creation_date"]);

        $rows = $query->execute()->fetchAll("assoc");
        $result = [];
        foreach ($rows as $resultItem) {
            array_push($result, new UserAdminData($resultItem));
        }
        return $result;
    }

    /**
     * Is Admin.
     * @return bool Is Admin.
     * @throws GenericException
     */
    public function isAdmin(): bool {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser()) {
            $userData = $this->get(["id" => $authorisation->id]);
            return ($userData->role === UserRoleType::ADMIN);
        }
        return false;
    }

    /**
     * Confirm email address.
     * @param string $id The userId
     * @throws GenericException
     */
    public function confirmUser(string $id): void
    {
        $this->queryFactory->newUpdate("user", ["confirmed" => 1, "timestamp" => date('Y-m-d H:i:s')])
            ->andWhere(["id" => $id, "invited" => 0])
            ->execute();
    }

    /**
     * Confirm invitation.
     * @param string $id The userId
     * @param object $data The user data
     * @throws GenericException
     */
    public function confirmInvitation(string $id, object $data): void
    {
        $this->queryFactory->newUpdate(
            "user",
            [
                "confirmed" => 1,
                "invited" => 0,
                "password" => self::encryptText($data->password),
                "timestamp" => date('Y-m-d H:i:s')
            ]
        )
            ->andWhere(["id" => $id])
            ->execute();
    }

    /**
     * Update user row.
     * @param object|array $data The user
     * @return object|null The updated user.
     * @throws GenericException
     */
    public function update(object|array $data): object|null
    {
        // Updating the password is another use case
        unset($data->password);
        return $this->genericUpdate($data);
    }

    /**
     * Update user row.
     * @param object $data The user
     * @return object|null The updated user.
     * @throws GenericException
     */
    public function updatePassword(object $data): object|null
    {
        $row = [
            "id" => $data->id,
            "password" => self::encryptText($data->password),
            "timestamp" => date('Y-m-d H:i:s')
        ];
        return $this->genericUpdate($row);
    }

    /**
     * Reset Password for username.
     * @param string $username The username
     * @param string $password New password
     * @return object|null The updated user.
     * @throws GenericException
     */
    public function resetPassword(string $username,  string $password): object|null
    {
        $this->queryFactory->newUpdate(
            "user",
            [
                "password" => self::encryptText($password),
                "timestamp" => date('Y-m-d H:i:s')
            ]
        )
            ->andWhere(["username" => $username])
            ->execute();
        return $this->getUserByName($username);
    }

    /**
     * Confirm email address.
     * @param string $username The username
     * @return object|null The updated user.
     * @throws GenericException
     */
    public function confirmEmail(string $username): object|null
    {
        $this->queryFactory->newUpdate("user", ["confirmed" => 1, "timestamp" => date('Y-m-d H:i:s')])
            ->andWhere(["username" => $username])
            ->execute();
        return $this->getUserByName($username);
    }

    /**
     * Check user ID.
     * @param string $username The username.
     * @param bool $checkInvitation Invited user can register them self
     * @return bool True if exists
     * @throws GenericException
     */
    public function existsUsername(string $username, bool $checkInvitation = false): bool
    {
        $condition = ["username" => $username];
        if ($checkInvitation) {
            $condition = [
                "username" => $username,
                "(invited != 1 or confirmed = 1)"
            ];
        }
        return self::exists($condition);
    }

    /**
     * Checks whether the password for the specified user is correct.
     * @param string $username The username.
     * @param string $password The password
     * @return bool True if password matches.
     */
    public function checkPasswordForUsername(string $username, string $password): bool
    {
        return self::checkEncryptText(["username" => $username], $password);
    }

    /**
     * Checks whether the specified user is confirmed.
     * @param string $username The username.
     * @return bool True if user is confirmed.
     */
    public function checkUsernameConfirmed(string $username): bool
    {
        return self::exists(["username" => $username, "confirmed" => 1]);
    }

    /**
     * Delete dependent data.
     * @param string $id Primary key of the linked table entry.
     * @return void
     * @throws GenericException
     */
    protected function deleteDependencies(string $id): void
    {
        $query = $this->queryFactory->newSelect("session_role");
        $query->select(["session_id"]);
        $query->andWhere([
            "user_id" => $id,
            "role in" => [strtoupper(SessionRoleType::OWNER), strtoupper(SessionRoleType::MODERATOR)]
        ]);

        $result = $query->execute()->fetchAll("assoc");
        if (is_array($result)) {
            $session = new SessionRepository($this->queryFactory);
            foreach ($result as $resultItem) {
                $sessionId = $resultItem["session_id"];

                $query = $this->queryFactory->newSelect("session_role");
                $query->select(["session_id"]);
                $query->andWhere([
                    "session_id" => $sessionId,
                    "role in" => [strtoupper(SessionRoleType::OWNER), strtoupper(SessionRoleType::MODERATOR)]
                ]);
                $itemCount = $query->execute()->rowCount();

                if ($itemCount === 1) {
                    $session->deleteById($sessionId);
                }
            }
        }

        $this->queryFactory->newDelete("session_role")
            ->andWhere(["user_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("tutorial")
            ->andWhere(["user_id" => $id])
            ->execute();
    }

    /**
     * Update entity row.
     * @param string|null $language The preferred language
     * @return object|null The result entity.
     */
    public function updateLanguage(string|null $language = null): ?object
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isUser()) {
            $data = [
                "language" => $language ?? null,
                "timestamp" => date('Y-m-d H:i:s')
            ];

            $this->queryFactory->newUpdate($this->getEntityName(), $data)
                ->andWhere(["id" => $authorisation->id])
                ->execute();

            return $this->getById($authorisation->id);
        }
        return null;
    }


    /**
     * Convert to array.
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        return [
            "id" => $data->id ?? null,
            "username" => $data->username ?? null,
            // never default the password: an update without password must not reset it
            "password" => $data->password ?? null,
            "language" => $data->language ?? null,
        ];
    }
}
