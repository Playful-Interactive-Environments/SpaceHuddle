<?php

namespace App\Domain\RoomMember\Repository;

use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Participant\Data\AvatarData;
use App\Domain\Room\Repository\RoomRepository;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Members of a room (table room_member: room_id, participant_id).
 *
 * Moderators manage the member list ("members": list of participant ids).
 * Participants can only join or leave a room themselves. A private room without members is deleted.
 */
class RoomMemberRepository implements RepositoryInterface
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
            "room_member",
            AvatarData::class,
            "room_id",
            RoomRepository::class
        );
    }

    /**
     * Members with avatar.
     *
     * @param array<string, mixed> $conditions Conditions
     * @param array<string, string> $sortConditions Sort conditions
     * @return SelectQuery<mixed> The query
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([
            "participant.id",
            "participant.color",
            "participant.symbol",
            "participant.nickname",
            "participant.media_id",
        ])
            ->innerJoin("participant", "participant.id = room_member.participant_id")
            ->andWhere($conditions)
            ->orderBy($sortConditions);

        return $query;
    }

    /**
     * Last modification of the members of a room.
     *
     * @param array<string, mixed> $conditions Conditions
     * @return ModificationData Modification
     */
    public function lastModificationByConditions(array $conditions = []): ModificationData
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["room_member.timestamp"])
            ->andWhere($conditions)
            ->orderBy(["room_member.timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Last modification of the members of a room.
     *
     * @param string $id Room id
     * @return ModificationData Modification
     */
    public function lastModificationById(string $id): ModificationData
    {
        return $this->lastModificationByConditions(["room_member.room_id" => $id]);
    }

    /**
     * Add members (moderator) or join the room (participant).
     *
     * @param object $data Data {roomId, members?}
     * @param bool $insertDependencies Not used
     * @return object|null The room
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        $roomId = $data->roomId ?? "";
        if ($this->getAuthorisation()->isParticipant()) {
            $this->insertOwn($roomId);
        } else {
            $this->addMembers($roomId, $this->memberList($data));
        }

        return $this->getRoom($roomId);
    }

    /**
     * Join a room as participant.
     *
     * @param string $roomId Room id
     * @return void
     */
    public function insertOwn(string $roomId): void
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant()) {
            $this->addMembers($roomId, [$authorisation->id]);
        }
    }

    /**
     * Replace the member list (moderator).
     *
     * @param object|array<string, mixed> $data Data {roomId, members}
     * @return object|null The room
     */
    public function update(object|array $data): ?object
    {
        $data = (object)$data;
        $roomId = $data->roomId ?? "";
        if ($this->getAuthorisation()->isUser()) {
            $members = $this->memberList($data);
            $query = $this->queryFactory->newDelete("room_member")->andWhere(["room_id" => $roomId]);
            if (count($members) > 0) {
                $query->whereNotInList("participant_id", $members);
            }
            $query->execute();
            $this->addMembers($roomId, $members);
        }

        return $this->getRoom($roomId);
    }

    /**
     * Remove members (moderator) or leave the room (participant).
     *
     * @param object $data Data {roomId, members?}
     * @return void
     */
    public function delete(object $data): void
    {
        $roomId = $data->roomId ?? "";
        if ($this->getAuthorisation()->isParticipant()) {
            $this->deleteOwn($roomId);

            return;
        }
        $members = $this->memberList($data);
        if (count($members) > 0) {
            $this->queryFactory->newDelete("room_member")
                ->andWhere(["room_id" => $roomId])
                ->whereInList("participant_id", $members)
                ->execute();
        }
    }

    /**
     * Leave a room as participant. A private room without members is deleted.
     *
     * @param string $roomId Room id
     * @return void
     */
    public function deleteOwn(string $roomId): void
    {
        $authorisation = $this->getAuthorisation();
        if (!$authorisation->isParticipant()) {
            return;
        }
        $this->queryFactory->newDelete($this->getEntityName())
            ->andWhere(["room_id" => $roomId, "participant_id" => $authorisation->id])
            ->execute();

        $isPrivate = (int)$this->queryFactory->newSelect("room")
            ->select(["is_private"])
            ->andWhere(["id" => $roomId])
            ->execute()
            ->fetchColumn(0) === 1;
        $memberCount = $this->queryFactory->newSelect("room_member")
            ->select(["participant_id"])
            ->andWhere(["room_id" => $roomId])
            ->execute()
            ->rowCount();
        if ($isPrivate && $memberCount === 0) {
            $roomRepository = new RoomRepository($this->queryFactory);
            $roomRepository->setAuthorisation($authorisation);
            $roomRepository->deleteById($roomId);
        }
    }

    /**
     * Members are participants of a session; they are not cloned into another session.
     *
     * @param string $oldId Old room id
     * @param string|null $newParentId New room id
     * @param bool $cloneDependencies Not used
     * @param string|null $batchId Not used
     * @return string|null Always null
     */
    public function clone(
        string $oldId,
        ?string $newParentId = null,
        bool $cloneDependencies = true,
        ?string &$batchId = null,
    ): ?string {
        return null;
    }

    /**
     * Insert members that are not in the room yet (only participants of the session of the room).
     *
     * @param string $roomId Room id
     * @param array<string> $participantIds Participant ids
     * @return void
     */
    private function addMembers(string $roomId, array $participantIds): void
    {
        if (count($participantIds) === 0) {
            return;
        }
        $sessionParticipants = array_column($this->queryFactory->newSelect("participant")
            ->select(["participant.id"])
            ->innerJoin("room", "room.session_id = participant.session_id")
            ->andWhere(["room.id" => $roomId])
            ->whereInList("participant.id", $participantIds)
            ->execute()
            ->fetchAll("assoc"), "id");
        $existing = array_column($this->queryFactory->newSelect("room_member")
            ->select(["participant_id"])
            ->andWhere(["room_id" => $roomId])
            ->execute()
            ->fetchAll("assoc"), "participant_id");
        foreach (array_diff($sessionParticipants, $existing) as $participantId) {
            $this->queryFactory->newInsert("room_member", [
                "room_id" => $roomId,
                "participant_id" => $participantId,
            ])->execute();
        }
    }

    /**
     * Member list of the request.
     *
     * @param object $data Request data
     * @return array<string> Participant ids
     */
    private function memberList(object $data): array
    {
        return array_values(array_filter(array_map(
            fn ($member) => is_array($member) || is_object($member) ? ((array)$member)["id"] ?? null : $member,
            (array)($data->members ?? [])
        )));
    }

    /**
     * Read the room.
     *
     * @param string $roomId Room id
     * @return object|null The room
     */
    private function getRoom(string $roomId): ?object
    {
        $roomRepository = new RoomRepository($this->queryFactory);
        $roomRepository->setAuthorisation($this->getAuthorisation());

        return $roomRepository->getById($roomId);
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
            "room_id" => $data->roomId ?? null,
            "participant_id" => $data->participantId ?? null,
        ];
    }
}
