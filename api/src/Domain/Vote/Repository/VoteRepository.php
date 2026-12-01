<?php

namespace App\Domain\Vote\Repository;

use Cake\Database\Query;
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
                "id" => $taskId
            ]);

        return ($query->execute()->rowCount() == 1);
    }

    /**
     * Checks if the voting is already done.
     * @param string $taskId Task Id to be checked.
     * @param string $ideaId Idea Id to be checked.
     * @return bool If true, the vote exists.
     */
    public function votingExists(string $taskId, string $ideaId): bool
    {
        $authorisation = $this->getAuthorisation();
        $conditions = [
            "task_id" => $taskId,
            "idea_id" => $ideaId
        ];
        if ($authorisation->isParticipant()) {
            $conditions["participant_id"] = $authorisation->id;
        } else {
            array_push($conditions, "participant_id IS NULL");
        }

        $query = $this->queryFactory->newSelect("vote");
        $query->select(["id"])
            ->andWhere($conditions);

        return ($query->execute()->rowCount() >= 1);
    }

    /**
     * Checks if the ideas fit the voting task.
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
                    "conditions" => "idea_task.id = idea.task_id"
                ],
                "idea_topic" => [
                    "table" => "topic",
                    "type" => "INNER",
                    "conditions" => "idea_topic.id = idea_task.topic_id"
                ],
                "vote_task" => [
                    "table" => "task",
                    "type" => "INNER",
                    "conditions" => ["vote_task.id" => $taskId]
                ],
                "vote_topic" => [
                    "table" => "topic",
                    "type" => "INNER",
                    "conditions" => "vote_topic.id = vote_task.topic_id"
                ]
            ])
            ->andWhere([
                "vote_topic.session_id = idea_topic.session_id",
                "idea.id" => $ideaId,
            ]);

        return ($query->execute()->rowCount() == 1);
    }

    /**
     * Gets the authorisation condition for the entity.
     * @param AuthorisationData $authorisation Current authorisation data.
     * @return array authorisation condition
     */
    protected function getAuthorisationCondition(AuthorisationData $authorisation): array
    {
        $authorisation_conditions = [];
        if ($authorisation->isParticipant()) {
            $authorisation_conditions = [
                "participant_id" => $authorisation->id
            ];
        }
        return $authorisation_conditions;
    }

    /**
     * Get entity.
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @param string|null $refId The referenced taskId for sorting by categories.
     * @return Query The result query.
     * @throws GenericException
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): Query
    {
        return $this->getAuthorisationQuery($conditions, $sortConditions);
    }

    /**
     * Get result for as specific parameter.
     * @param string $taskId The task ID.
     * @return array<object> The voting result.
     * @throws GenericException
     */
    public function getParameterResult(string $taskId, string $parameterName): array
    {
        $isPlayingTask = $this->queryFactory->newSelect('task')
            ->select(["id"])
            ->andWhere([
                "id" => $taskId,
                "task_type" => strtoupper(TaskType::PLAYING)
            ])->execute()->count() > 0;


        $query = $this->queryFactory->newSelect($this->getEntityName());
        if (!$isPlayingTask) {
            $query->select(["idea_id", "parameter"])
                ->andWhere([
                    "task_id" => $taskId
                ]);
        } else {
            $query->select(["vote.idea_id", "vote.parameter", "participant.color", "participant.symbol", "participant.nickname"])
                ->innerJoin("participant", "participant.id = vote.participant_id")
                ->andWhere([
                    "task_id" => $taskId
                ]);
        }

        $rows = $query->execute()->fetchAll("assoc");
        $sum = [];
        if (is_array($rows) and sizeof($rows) > 0) {
            foreach ($rows as $resultItem) {
                $reader = new ArrayReader($resultItem);
                $idea_id = $reader->findString("idea_id");
                if (!array_key_exists($idea_id, $sum)) {
                    $sum[$idea_id] = [
                        "sum" => 0,
                        "count" => 0
                    ];
                    if ($isPlayingTask) {
                        $sum[$idea_id]["details"] = [];
                    }
                }
                $parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
                $parameterNameParts = explode('.', $parameterName);
                $parameterNameValue = $parameter;
                foreach ($parameterNameParts as $parameterNamePart) {
                    if (property_exists($parameterNameValue, $parameterNamePart)) {
                        $parameterNameValue = $parameterNameValue->$parameterNamePart;
                    } else break;
                }
                if (is_numeric($parameterNameValue) && $parameterNameValue > 0) {
                    $sum[$idea_id]["sum"] += $parameterNameValue;
                    $sum[$idea_id]["count"] += 1;
                }
                if ($isPlayingTask) {
                    $color = $reader->findString("color");
                    $symbol = $reader->findString("symbol");
                    array_push($sum[$idea_id]["details"], [
                        "value" => $parameterNameValue,
                        "avatar" => [
                            "color" => $color,
                            "symbol" => $symbol
                        ]
                    ]);
                }
            }
        }
        $result = [];
        foreach($sum as $idea_id => $item) {
            $item["ideaId"] = $idea_id;
            $item["avg"] = 0;
            if ($item["count"] > 0)
                $item["avg"] = $item["sum"]  / $item["count"];
            array_push($result, $item);
        }
        return $result;
    }

    /**
     * Has entity changes
     * @param array $conditions The WHERE conditions to add with AND.
     * @return ModificationData Modification Data
     * @throws GenericException
     */
    public function lastModificationByConditions(array $conditions = []): ModificationData
    {
        return $this->lastModificationByConditionsAuthorised($conditions);
    }

    /**
     * Read the result of the voting for the task ID.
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
            "vote_result.count_participant AS count_participant"
        ])
            ->innerJoin("idea", "idea.id = vote_result.idea_id")
            ->andWhere([
                "vote_result.task_id" => $taskId
            ])
            ->order(["detail_rating" => "desc", "rating" => "desc"]);

        return $this->fetchList($query, VoteResultData::class);
    }

    /**
     * Read the result details of the voting for the task ID.
     * @param string $taskId The task ID.
     * @return array<object> The voting result.
     */
    public function getResultDetails(string $taskId): array
    {
        $query = $this->queryFactory->newSelect("vote");
        $query->select([
            "idea.id",
            "idea.keywords",
            "idea.description",
            "idea.order",
            "idea.parameter",
            "vote.rating",
            "AVG(COALESCE(vote.detail_rating, vote.rating)) AS detail_rating",
            "COUNT(vote.participant_id) AS count_participant"
        ])
            ->innerJoin("idea", "idea.id = vote.idea_id")
            ->andWhere([
                "vote.task_id" => $taskId
            ])
            ->group("vote.idea_id", "vote.rating")
            ->order(["idea.order" => "asc", "rating" => "desc"]);

        return $this->fetchList($query, VoteResultDetailData::class);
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
            "task_id" => $data->taskId ?? null,
            "participant_id" => $data->participantId ?? null,
            "idea_id" => $data->ideaId ?? null,
            "rating" => $data->rating ?? null,
            "detail_rating" => $data->detailRating ?? null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null
        ];
    }
}
