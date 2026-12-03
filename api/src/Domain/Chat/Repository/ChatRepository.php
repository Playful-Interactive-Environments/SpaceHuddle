<?php

namespace App\Domain\Chat\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Chat\Data\ChatData;
use App\Domain\Session\Repository\SessionRepository;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class ChatRepository implements RepositoryInterface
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
            "chat",
            ChatData::class,
            "session_id",
            SessionRepository::class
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
        if ($authorisation->isParticipant()) {
            return [
                "OR" => [
                    "chat.is_public" => 1,
                    "chat.participant_id" => $authorisation->id,
                    "chat.target_participant_id" => $authorisation->id,
                ],
            ];
        }

        return [
            "OR" => [
                "chat.is_public" => 1,
                "chat.participant_id IS NULL",
                "chat.target_participant_id IS NULL",
            ],
        ];
    }

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return SelectQuery<mixed> The result Query.
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = $this->getAuthorisationCondition($authorisation);

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([
            "chat.*",
            "participant.color",
            "participant.symbol",
            "participant.nickname",
            "target_participant.color AS target_color",
            "target_participant.symbol as target_symbol",
            "target_participant.nickname as target_nickname",
        ])
            ->leftJoin("participant", "participant.id = chat.participant_id")
            ->join([
                "target_participant" => [
                    "table" => "participant",
                    "type" => "LEFT",
                    "conditions" => ["target_participant.id = chat.target_participant_id"],
                ],
            ])
            ->andWhere($authorisation_conditions)
            ->andWhere($conditions)
            ->orderBy($sortConditions);

        return $query;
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
        return $this->getList(
            ["chat.session_id" => $parentId, "chat.room_id IS NULL"],
            ["chat.timestamp" => "ASC"]
        );
    }

    /**
     * Get chat messages for a specific room.
     *
     * @param string $roomId The entity room ID.
     * @throws GenericException
     * @return array<object> The result entity list.
     */
    public function getRoomChat(string $roomId): array
    {
        return $this->getList(["chat.room_id" => $roomId], ["chat.timestamp" => "ASC"]);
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
            "participant_id" => $data->participantId ?? null,
            "target_participant_id" => $data->targetParticipantId ?? null,
            "room_id" => $data->roomId ?? null,
            "is_public" => isset($data->isPublic) ? $this->convertBoolToTinyInt((bool)$data->isPublic) : null,
            "text" => $data->text ?? null,
        ];
    }
}
