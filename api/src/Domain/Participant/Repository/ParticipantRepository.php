<?php

namespace App\Domain\Participant\Repository;

use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\EncryptTrait;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\KeyGeneratorTrait;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Participant\Data\ParticipantData;
use App\Domain\Participant\Data\ParticipantTaskData;
use App\Domain\Participant\Type\AvatarSymbol;
use App\Domain\Session\Repository\SessionRepository;
use App\Domain\Topic\Data\TopicData;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class ParticipantRepository implements RepositoryInterface
{
    use KeyGeneratorTrait;
    use EncryptTrait;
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
            "participant",
            ParticipantData::class,
            "session_id",
            SessionRepository::class
        );
    }

    /**
     * Connect to session.
     *
     * @param object $data The data to be inserted
     * @throws GenericException
     * @return ParticipantData|null The new created entity
     */
    public function connect(object $data): ?ParticipantData
    {
        $query = $this->queryFactory->newSelect("session");
        $query->select(["id"])
            ->andWhere([
                "connection_key" => $data->sessionKey,
            ]);
        $result = $query->execute()->fetch("assoc");
        if (is_array($result)) {
            $sessionId = $result["id"];
            if (!isset($data->ip)) {
                $data->ip = $this->getClientIp();
            }
            // todo: set unique client ip -> currently not working, several users get the same participant id
            // $participant = $this->isRegistered($sessionId, $data->ip);
            $data->sessionId = $sessionId;
            $data->ipHash = self::encryptText($data->ip);
            $data->browserKey = $this->generateNewConnectionKey("browser_key", $data->sessionKey . ".");
            $data->color = $this->getRandomColor();
            $data->symbol = AvatarSymbol::getRandomValue();

            return $this->insert($data);
        }

        return null;
    }

    /**
     * Get a random color for the participant.
     *
     * @return string The color in hex format
     */
    public function getRandomColor(): string
    {
        return sprintf('#%02X%02X%02X', mt_rand(0, 204), mt_rand(0, 204), mt_rand(0, 204));
    }

    /**
     * Create the participant that represents a moderator (session_role) in a session.
     * Moderator participants are the author of content created by moderators. They have no ip_hash.
     *
     * @param string $sessionId The session ID.
     * @param string|null $color Avatar color (random if null).
     * @param string|null $symbol Avatar symbol.
     * @throws GenericException
     * @return ParticipantData|null The new participant.
     */
    public function insertModerator(string $sessionId, ?string $color = null, ?string $symbol = null): ?ParticipantData
    {
        $connectionKey = $this->queryFactory->newSelect("session")
            ->select(["connection_key"])
            ->andWhere(["id" => $sessionId])
            ->execute()
            ->fetchColumn(0);
        $participant = $this->insert((object)[
            "sessionId" => $sessionId,
            "browserKey" => $this->generateNewConnectionKey("browser_key", $connectionKey . "."),
            "color" => $color ?? $this->getRandomColor(),
            "symbol" => $symbol ?? "user",
        ]);
        if ($participant instanceof ParticipantData) {
            // set separately: the flag must not be changeable via the participant API
            $this->queryFactory->newUpdate("participant", ["is_moderator" => 1])
                ->andWhere(["id" => $participant->id])
                ->execute();
            $participant->avatar->isModerator = true;
        }

        return $participant;
    }

    /**
     * Determine participant IP address.
     *
     * @return string Client IP
     */
    public function getClientIp(): string
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            // ip from share internet
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // ip pass from proxy
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            // REMOTE_ADDR is not set on the command line (tests, console)
            $ip = $_SERVER['REMOTE_ADDR'] ?? "127.0.0.1";
        }

        return $ip;
    }

    /**
     * Reconnect to session.
     *
     * @param string $browserKey Connection key generated individually for the participant.
     * @throws GenericException
     * @return ParticipantData|null The participant entity
     */
    public function reconnect(string $browserKey): ?ParticipantData
    {
        $result = $this->get(["browser_key" => $browserKey]);
        if (!is_object($result)) {
            throw new \DomainException("Entity $this->entityName not found");
        }

        return $result;
    }

    /**
     * Checks whether the session key exists.
     *
     * @param string $sessionKey The session key.
     * @return bool True if session key exists.
     */
    public function checkSessionKey(string $sessionKey): bool
    {
        $authorisation = $this->getAuthorisation();
        $query = $this->queryFactory->newSelect("session");
        $query->select(["id"])
            ->andWhere([
                "connection_key" => $sessionKey,
            ]);
        if (!$authorisation->isUser()) {
            $query->andWhere([
                "(max_participants is null OR max_participants > "
                . "(select count(*) from participant where participant.session_id = session.id))",
            ]);
        }

        return $query->execute()->rowCount() > 0;
    }

    /**
     * Checks whether the browser key exists.
     *
     * @param string $browserKey The browser key.
     * @return bool True if browser key exists.
     */
    public function checkBrowserKey(string $browserKey): bool
    {
        $query = $this->queryFactory->newSelect("participant");
        $query->select(["id"])
            ->andWhere([
                "browser_key" => $browserKey,
            ]);

        return $query->execute()->rowCount() > 0;
    }

    /**
     * Checks if the session assigned to the session key is still valid.
     *
     * @param string $sessionKey The session key.
     * @return bool True if session is valid.
     */
    public function checkExpirationDateForConnect(string $sessionKey): bool
    {
        $query = $this->queryFactory->newSelect("session");
        $query->select(["id"])
            ->andWhere([
                "connection_key" => $sessionKey,
                "expiration_date >= current_timestamp()",
            ]);

        return $query->execute()->rowCount() > 0;
    }

    /**
     * Checks if the session assigned to the browser key is still valid.
     *
     * @param string $browserKey The browser key.
     * @return bool True if session is valid.
     */
    public function checkExpirationDateForReconnect(string $browserKey): bool
    {
        $query = $this->queryFactory->newSelect("participant");
        $query->select(["participant.id"])
            ->innerJoin("session", "session.id = participant.session_id")
            ->andWhere([
                "participant.browser_key" => $browserKey,
                "session.expiration_date >= current_timestamp()",
            ]);

        return $query->execute()->rowCount() > 0;
    }

    /**
     * Checks if a participant is registered.
     *
     * @param string|null $sessionId The session's ID.
     * @param string|null $ip The participant's IP hash.
     * @return ParticipantData|null Returns an object if registered, otherwise null.
     */
    protected function isRegistered(?string $sessionId = null, ?string $ip = null): ?ParticipantData
    {
        $result = self::checkEncryptTextAndGetRow(["session_id" => $sessionId], $ip, "ip_hash");
        if (is_array($result)) {
            return new ParticipantData($result);
        }

        return null;
    }

    /**
     * Delete dependent data.
     *
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        // Dependent rows are removed by the foreign keys (ON DELETE CASCADE / SET NULL):
        // task_state, vote, choice_question, level_result, level_trace, idea_tag, room_member, session_role,
        // tutorial_participant and chat (as target) are deleted; idea, level and chat (as author) keep their rows.
        // Only the avatar media has no foreign key to the participant.
        $mediaId = $this->queryFactory->newSelect("participant")->select(["media_id"])
            ->andWhere(["id" => $id])->execute()->fetchColumn(0);
        if ($mediaId) {
            $this->queryFactory->newUpdate("participant", ["media_id" => null])
                ->andWhere(["id" => $id])
                ->execute();
            $this->queryFactory->newDelete("media")
                ->andWhere(["id" => $mediaId])
                ->execute();
        }
    }

    /**
     * List all tasks for the currently logged-in participant.
     *
     * @param string $id The entity ID.
     * @return SelectQuery<mixed> The result query.
     */
    public function getTaskQuery(string $id): SelectQuery
    {
        return $this->queryFactory->newSelect("task")
            ->innerJoin("topic", "topic.id = task.topic_id")
            ->innerJoin("session", "session.id = topic.session_id")
            ->innerJoin("participant", "participant.session_id = session.id")
            ->andWhere([
                "participant.id" => $id,
                "session.expiration_date >= current_timestamp()",
                "task.is_active = 1",
                "(task.expiration_time IS NULL OR task.expiration_time >= current_timestamp())",
            ]);
    }

    /**
     * List all tasks for the currently logged-in participant.
     *
     * @param string $id The entity ID.
     * @return array The list of tasks in JSON format.
     */
    public function getTasks(string $id): array
    {
        $query = $this->getTaskQuery($id)
            ->select(["topic.*", "task.*"]);

        return $this->fetchList($query, ParticipantTaskData::class);
    }

    /**
     * Has entity changes.
     *
     * @param string $id The entity ID.
     * @return ModificationData Modification Data
     */
    public function getTasksModification(string $id): ModificationData
    {
        $query = $this->getTaskQuery($id)
            ->select(["task.timestamp"])
            ->orderBy(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * List all topics for the current participant.
     *
     * @param string $id The entity ID.
     * @return SelectQuery<mixed> The result query.
     */
    public function getTopicQuery(string $id): SelectQuery
    {
        return $this->queryFactory->newSelect("topic")
            ->innerJoin("session", "session.id = topic.session_id")
            ->innerJoin("participant_topic", [
                "participant_topic.id = topic.id",
            ])
            ->andWhere([
                "participant_topic.participant_id" => $id,
                "session.expiration_date >= current_timestamp()",
            ]);
    }

    /**
     * List all topics for the current participant.
     *
     * @param string $id The entity ID.
     * @return array A list of topics in JSON format.
     */
    public function getTopics(string $id): array
    {
        $query = $this->getTopicQuery($id)
            ->select(["topic.*"])
            ->orderBy(["topic.order"]);

        return $this->fetchList($query, TopicData::class);
    }

    /**
     * Has entity changes.
     *
     * @param string $id The entity ID.
     * @return ModificationData Modification Data
     */
    public function getTopicsModification(string $id): ModificationData
    {
        $query = $this->getTopicQuery($id)
            ->select(["topic.timestamp"])
            ->orderBy(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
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
            "id" => $data->id ?? null,
            "session_id" => $data->sessionId ?? null,
            "browser_key" => $data->browserKey ?? null,
            "color" => $data->color ?? null,
            "symbol" => $data->symbol ?? null,
            "language" => $data->language ?? null,
            "nickname" => $data->nickname ?? null,
            "media_id" => $data->mediaId ?? null,
            "points_earned" => $data->pointsEarned ?? 0,
            "points_spent" => $data->pointsSpent ?? 0,
            "ip_hash" => $data->ipHash ?? null,
        ];
    }

    /**
     * Convert to array.
     *
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseUpdateInput(object $data): array
    {
        return [
            "id" => $data->id ?? null,
            "color" => $data->color ?? null,
            "symbol" => $data->symbol ?? null,
            "language" => $data->language ?? null,
            "nickname" => $data->nickname ?? null,
            "media_id" => $data->mediaId ?? null,
            "points_earned" => $data->pointsEarned ?? null,
            "points_spent" => $data->pointsSpent ?? null,
        ];
    }
}
