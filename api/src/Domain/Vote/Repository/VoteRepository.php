<?php

namespace App\Domain\Vote\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\Task\Type\TaskType;
use App\Domain\Vote\Data\VoteData;
use App\Domain\Vote\Data\VoteResultData;
use App\Domain\Vote\Data\VoteResultDetailData;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;
use Selective\ArrayReader\ArrayReader;

/**
 * Repository.
 */
class VoteRepository implements RepositoryInterface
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
            "vote",
            VoteData::class,
            "task_id",
            TaskRepository::class
        );
    }

    /**
     * Checks if the task fit the voting task type.
     *
     * @param string $taskId The voting task ID.
     * @return bool If true, the data match.
     */
    public function taskHasCorrectTaskType(string $taskId): bool
    {
        $taskTypeVotes = strtoupper(TaskType::VOTING);
        $taskTypeInformation = strtoupper(TaskType::INFORMATION);
        $taskTypePlaying = strtoupper(TaskType::PLAYING);
        $taskTypeBrainstorming = strtoupper(TaskType::BRAINSTORMING);
        $query = $this->queryFactory->newSelect("task");
        $query->select(["id"])
            ->whereInList("task_type", [$taskTypeVotes, $taskTypeInformation, $taskTypePlaying, $taskTypeBrainstorming])
            ->andWhere([
                "id" => $taskId,
            ]);

        return $query->execute()->rowCount() == 1;
    }

    /**
     * Checks if the voting is already done.
     *
     * @param string $taskId Task Id to be checked.
     * @param string $ideaId Idea Id to be checked.
     * @return bool If true, the vote exists.
     */
    public function votingExists(string $taskId, string $ideaId): bool
    {
        $conditions = [
            "task_id" => $taskId,
            "idea_id" => $ideaId,
        ];
        $participantId = $this->getActingParticipantIdForTask($taskId);
        if ($participantId) {
            $conditions["participant_id"] = $participantId;
        } else {
            array_push($conditions, "participant_id IS NULL");
        }

        $query = $this->queryFactory->newSelect("vote");
        $query->select(["id"])
            ->andWhere($conditions);

        return $query->execute()->rowCount() >= 1;
    }

    /**
     * Checks if the ideas fit the voting task.
     *
     * @param string $taskId The voting task ID.
     * @param string $ideaId The ideas to be voted.
     * @return bool If true, the data match.
     */
    public function ideaAgreeWithTask(string $taskId, string $ideaId): bool
    {
        $taskTypeIdeas = strtoupper(TaskType::BRAINSTORMING);
        $taskTypeVotes = strtoupper(TaskType::VOTING);
        $query = $this->queryFactory->newSelect("idea");
        $query->select(["idea.id"])
            ->join([
                "idea_task" => [
                    "table" => "task",
                    "type" => "INNER",
                    "conditions" => "idea_task.id = idea.task_id",
                ],
                "idea_topic" => [
                    "table" => "topic",
                    "type" => "INNER",
                    "conditions" => "idea_topic.id = idea_task.topic_id",
                ],
                "vote_task" => [
                    "table" => "task",
                    "type" => "INNER",
                    "conditions" => ["vote_task.id" => $taskId],
                ],
                "vote_topic" => [
                    "table" => "topic",
                    "type" => "INNER",
                    "conditions" => "vote_topic.id = vote_task.topic_id",
                ],
            ])
            ->andWhere([
                "vote_topic.session_id = idea_topic.session_id",
                "idea.id" => $ideaId,
            ]);

        return $query->execute()->rowCount() == 1;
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
        if ($authorisation->isParticipant()) {
            $authorisation_conditions = [
                "participant_id" => $authorisation->id,
            ];
        }

        return $authorisation_conditions;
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
        return $this->getAuthorisationQuery($conditions, $sortConditions);
    }

    /**
     * Get result for as specific parameter.
     *
     * @param string $taskId The task ID.
     * @param string $parameterName Name of the vote parameter (dot notation for nested values).
     * @throws GenericException
     * @return list<array<string, mixed>> The voting result (sum, count, avg and ideaId per idea).
     */
    public function getParameterResult(string $taskId, string $parameterName): array
    {
        // votes counted in results (moderator test votes only if the task includes them)
        $query = $this->queryFactory->newSelect("vote_counted");
        $query->select(["vote_counted.idea_id", "vote_counted.points", "vote_counted.parameter"])
            ->andWhere(["vote_counted.task_id" => $taskId]);

        $rows = $query->execute()->fetchAll("assoc");
        $sum = [];
        foreach ($rows ?: [] as $resultItem) {
            $reader = new ArrayReader($resultItem);
            $ideaId = $reader->findString("idea_id");
            if (!array_key_exists($ideaId, $sum)) {
                $sum[$ideaId] = ["sum" => 0, "count" => 0];
            }
            if ($parameterName === "points") {
                // missionmap points are stored in the column vote.points
                $value = $reader->findInt("points");
            } else {
                $value = (object)json_decode($reader->findString("parameter") ?? "{}");
                foreach (explode(".", $parameterName) as $parameterNamePart) {
                    if (is_object($value) && property_exists($value, $parameterNamePart)) {
                        $value = $value->$parameterNamePart;
                    } else {
                        $value = null;
                        break;
                    }
                }
            }
            if (is_numeric($value) && $value > 0) {
                $sum[$ideaId]["sum"] += $value;
                $sum[$ideaId]["count"]++;
            }
        }
        $result = [];
        foreach ($sum as $ideaId => $item) {
            $item["ideaId"] = $ideaId;
            $item["avg"] = $item["count"] > 0 ? $item["sum"] / $item["count"] : 0;
            $result[] = $item;
        }

        return $result;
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
        return $this->lastModificationByConditionsAuthorised($conditions);
    }

    /**
     * Insert a vote for the acting participant (participant or the moderator participant of the user,
     * whose votes are test data and only count if the task includes moderator data).
     *
     * @param object $data The vote data
     * @param bool $insertDependencies Insert dependent data
     * @return object|null The new vote
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        $participantId = isset($data->taskId) ? $this->getActingParticipantIdForTask($data->taskId) : null;
        if (!$participantId) {
            throw new \DomainException("No participant for the vote found.");
        }
        $data->participantId = $participantId;
        $data->id = uuid_create();
        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->unsetUnused($this->formatDatabaseInput($data), $usedKeys);
        $this->queryFactory->newInsert($this->getEntityName(), $row)->execute();

        return $this->getById($data->id);
    }

    /**
     * Read the result of the voting for the task ID.
     *
     * @param string $taskId The task ID.
     * @return array<object> The voting result.
     */
    public function getResult(string $taskId): array
    {
        $query = $this->queryFactory->newSelect("vote_result");
        $query->select([
            "idea.id",
            "idea.keywords",
            "idea.description",
            "idea.order",
            "idea.parameter",
            "vote_result.sum_rating AS rating",
            "vote_result.sum_detail_rating AS detail_rating",
            "vote_result.count_participant AS count_participant",
            "vote_result.sum_points AS points",
        ])
            ->innerJoin("idea", "idea.id = vote_result.idea_id")
            ->andWhere([
                "vote_result.task_id" => $taskId,
            ])
            ->orderBy(["detail_rating" => "desc", "rating" => "desc"]);

        return $this->fetchList($query, VoteResultData::class);
    }

    /**
     * Read the result details of the voting for the task ID.
     *
     * @param string $taskId The task ID.
     * @return array<object> The voting result.
     */
    public function getResultDetails(string $taskId): array
    {
        // votes counted in results (moderator test votes only if the task includes them)
        $query = $this->queryFactory->newSelect("vote_counted");
        $query->select([
            "idea.id",
            "idea.keywords",
            "idea.description",
            "idea.order",
            "idea.parameter",
            "vote_counted.rating",
            "AVG(COALESCE(vote_counted.detail_rating, vote_counted.rating)) AS detail_rating",
            "COUNT(vote_counted.participant_id) AS count_participant",
        ])
            ->innerJoin("idea", "idea.id = vote_counted.idea_id")
            ->andWhere([
                "vote_counted.task_id" => $taskId,
            ])
            ->groupBy(["vote_counted.idea_id", "vote_counted.rating"])
            ->orderBy(["idea.order" => "asc", "rating" => "desc"]);

        return $this->fetchList($query, VoteResultDetailData::class);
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
            "task_id" => $data->taskId ?? null,
            "participant_id" => $data->participantId ?? null,
            "idea_id" => $data->ideaId ?? null,
            "rating" => $data->rating ?? null,
            "detail_rating" => $data->detailRating ?? null,
            "points" => $data->points ?? null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null,
        ];
    }
}
