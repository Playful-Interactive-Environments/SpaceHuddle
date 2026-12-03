<?php

namespace App\Domain\Idea\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Idea\Data\IdeaData;
use App\Domain\Idea\Data\IdeaTagResultData;
use App\Domain\Idea\Type\IdeaSortOrder;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\Task\Type\TaskType;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class IdeaRepository implements RepositoryInterface
{
    use RepositoryTrait, IdeaTableTrait {
        IdeaTableTrait::getById insteadof RepositoryTrait;
        IdeaTableTrait::deleteDependencies insteadof RepositoryTrait;
        IdeaTableTrait::cloneDependencies insteadof RepositoryTrait;
        IdeaTableTrait::cloneColumns insteadof RepositoryTrait;
        IdeaTableTrait::formatDatabaseInput insteadof RepositoryTrait;
        IdeaTableTrait::lastModificationByConditions insteadof RepositoryTrait;
    }

    /**
     * The type of task involved.
     *
     * @var string
     */
    protected string $taskType = TaskType::BRAINSTORMING;

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "idea",
            IdeaData::class,
            "task_id",
            TaskRepository::class
        );

        $this->taskType = strtoupper($this->taskType);
        $this->taskTypeSelection = strtoupper($this->taskTypeSelection);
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
        $isPlayingTask = $this->queryFactory->newSelect("idea")
            ->select("*")
            ->innerJoin("task", "task.id = idea.task_id")
            ->where(["idea.id" => $id, "task.task_type" => strtoupper(TaskType::PLAYING)])
            ->execute()
            ->rowCount();

        $authorisation = $this->getAuthorisation();
        $conditions = ["id" => $id];
        if ($authorisation->isParticipant()) {
            if ($isPlayingTask == 0) {
                $conditions["participant_id"] = $authorisation->id;
            } else {
                array_push($conditions, "participant_id IS NOT NULL");
            }
        }

        return $this->getAuthorisationRoleFromCondition($id, $conditions);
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
        return $this->getAuthorisationRoleFromCondition($id, ["id" => $id], null, true, true);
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
        $authorisation = $this->getAuthorisation();
        $conditions = ["id" => $id];
        if ($authorisation->isParticipant()) {
            $conditions["participant_id"] = $authorisation->id;
        }

        return $this->getAuthorisationRoleFromCondition($id, $conditions);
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

        /*if ($authorisation->isParticipant()) {
            $authorisation_conditions = [
                "idea.participant_id" => $authorisation->id,
                "task.is_active" => 1
            ];
        }*/
        return $authorisation_conditions;
    }

    /**
     * Get entity query.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @param string|null $refId The referenced taskId for sorting by categories.
     * @param string|null $orderType Order by type.
     * @param bool $fromSelection Get idea list from selection.
     * @throws GenericException
     * @return SelectQuery<mixed> The result query.
     */
    protected function getQuery(
        array $conditions = [],
        array $sortConditions = [],
        ?string $refId = null,
        ?string $orderType = null,
        bool $fromSelection = false,
    ): SelectQuery {
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = $this->getAuthorisationCondition($authorisation);
        $orderType = strtolower($orderType ?? "");

        $taskIdColumn = "idea.task_id";
        if ($fromSelection) {
            $taskIdColumn = "idea_selection.task_id";
        }

        $defaultColumns = [
            "idea.id",
            $taskIdColumn,
            "idea.reference_id",
            "idea.keywords",
            "idea.description",
            "idea.order",
            "idea.color",
            "idea.parameter",
            "idea.state",
            "IFNULL(idea_media_state.media_count, 0) AS media_count",
            "idea_media_state.media_timestamp",
            "idea.timestamp",
            "GROUP_CONCAT(participant.symbol) AS participant_symbol",
            "GROUP_CONCAT(participant.color) AS participant_color",
            "GROUP_CONCAT(participant.nickname) AS participant_nickname",
            "participant.id AS participant_id",
            "COUNT(*) AS count",
        ];

        $query = $this->queryFactory->newSelect($this->getEntityName());
        if ($refId && $orderType == IdeaSortOrder::HIERARCHY) {
            $query->select(array_merge($defaultColumns, [
                "category.id as category_id",
                "COALESCE(category.keywords, 'zzz') AS category",
                "category.color AS category_color",
                "category.parameter AS category_parameter",
                "hierarchy.order AS hierarchy_order",
            ]));
        } elseif ($refId && $orderType == IdeaSortOrder::VIEW) {
            $query->select(array_merge($defaultColumns, [
                "selection_view_idea.order AS order",
            ]));
        } else {
            $query->select($defaultColumns);
        }

        $participantConditions = ["participant.id = idea.participant_id"];
        if ($authorisation->isParticipant()) {
            $participantConditions["participant.id"] = $authorisation->id;
        }

        if ($fromSelection) {
            $query->innerJoin("idea_selection", "idea_selection.idea_id = idea.id");
            if (array_key_exists("idea.task_id", $conditions)) {
                $conditions["idea_selection.task_id"] = $conditions["idea.task_id"];
                unset($conditions["idea.task_id"]);
            }
        }

        $query->leftJoin("idea_media_state", "idea_media_state.idea_id = idea.id")
            ->leftJoin("participant", $participantConditions)
            ->andWhere($authorisation_conditions)
            ->andWhere($conditions)
            ->distinct([$taskIdColumn, "idea.keywords", "idea.description", "idea.reference_id"]);

        if ($refId && $orderType == IdeaSortOrder::HIERARCHY) {
            $query
                ->join([
                    "hierarchy" => [
                        "table" => "hierarchy",
                        "type" => "LEFT",
                        "conditions" => ["hierarchy.sub_idea_id = idea.id", "hierarchy.task_id" => $refId],
                    ],
                ])
                ->join([
                    "category" => [
                        "table" => "idea",
                        "type" => "LEFT",
                        "conditions" => ["hierarchy.category_idea_id = category.id", "category.task_id" => $refId],
                    ],
                ])
                ->andWhere(["(category.id IS NOT NULL OR (category.id IS NULL AND hierarchy.sub_idea_id IS NULL))"]);
        } elseif ($refId && $orderType == IdeaSortOrder::VIEW) {
            $query->leftJoin(
                "selection_view_idea",
                ["selection_view_idea.idea_id = idea.id", "selection_view_idea.parent_id" => $refId]
            );
        }

        if (count($sortConditions) > 0) {
            $query->orderBy($sortConditions);
        }

        return $query;
    }

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @param string|null $refId The referenced taskId for sorting by categories.
     * @param string|null $orderType Order by type.
     * @param bool $fromSelection Get idea list from selection.
     * @throws GenericException
     * @return IdeaData|array<IdeaData>|null The result entity(s).
     */
    public function get(
        array $conditions = [],
        array $sortConditions = [],
        ?string $refId = null,
        ?string $orderType = null,
        bool $fromSelection = false,
    ): IdeaData|array|null {
        return $this->fetchData(
            $this->getQuery($conditions, $sortConditions, $refId, $orderType, $fromSelection)
        );
    }

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @param string|null $refId The referenced taskId for sorting by categories.
     * @param string|null $orderType Order by type.
     * @param bool $fromSelection Get idea list from selection.
     * @throws GenericException
     * @return array<object> The result entity(s).
     */
    public function getList(
        array $conditions = [],
        array $sortConditions = [],
        ?string $refId = null,
        ?string $orderType = null,
        bool $fromSelection = false,
    ): array {
        return $this->fetchList(
            $this->getQuery($conditions, $sortConditions, $refId, $orderType, $fromSelection)
        );
    }

    /**
     * Add additional result properties.
     *
     * @param IdeaData $data Idea data
     * @throws GenericException
     */
    protected function addResultProperties(IdeaData $data): void
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant()) {
            $data->isOwn = ($data->participantId == $authorisation->id);
        }

        $query = $this->queryFactory->newSelect("idea_tag");
        $query->select(["type", "name", "COUNT(participant_id) AS count"])
            ->andWhere(["idea_id" => $data->id])
            ->orderBy(["type", "name"])
            ->groupBy(["type", "name"]);

        $data->tags = $this->fetchList($query, IdeaTagResultData::class);
    }

    /**
     * Get list of entities for the parent ID.
     *
     * @param string $parentId The entity parent ID.
     * @param string|null $orderType The order by type (value of IdeaSortOrder).
     * @param string|null $refId The referenced taskId for sorting by categories.
     * @throws GenericException
     * @return array<IdeaData> The result entity list.
     */
    public function getAllOrdered(string $parentId, ?string $orderType, ?string $refId = null): array
    {
        $sortOrder = self::convertOrderType($orderType, $refId);
        $taskType = "";

        $query = $this->queryFactory->newSelect("task");
        $query->select(["task_type"])
            ->andWhere(["id" => $parentId]);
        $rows = $query->execute()->fetchAll("assoc");
        if (sizeof($rows) > 0) {
            if (sizeof($rows) === 1) {
                $taskType = $rows[0]["task_type"];
            }
        }

        $resultList = [];
        if (strtolower($taskType) == $this->taskTypeSelection) {
            $resultList = $this->getList(
                ["idea_selection.task_id" => $parentId],
                $sortOrder,
                $refId,
                $orderType,
                true
            );
        } else {
            $resultList = $this->getList(
                ["idea.task_id" => $parentId],
                $sortOrder,
                $refId,
                $orderType
            );
        }

        $orderTypeList = self::convertToList($orderType);
        if (sizeof($orderTypeList) > 0) {
            return self::addOrderColumn($orderTypeList[0], $resultList, $refId);
        }

        return $resultList;
    }

    /**
     * Converts a comma-separated string parameter to an array.
     *
     * @param string|null $queryParameter Comma-separated string parameter
     * @return string[] Converted array
     */
    public static function convertToList(?string $queryParameter): array
    {
        if (isset($queryParameter)) {
            if (str_starts_with($queryParameter, '[') && str_ends_with($queryParameter, ']')) {
                return explode(',', substr($queryParameter, 1, -1));
            }

            return [$queryParameter];
        }

        return [];
    }

    /**
     * Convert IdeaSortOrder to db sort column name.
     *
     * @param string|null $orderType The order by type (value of IdeaSortOrder).
     * @param string|null $refId The referenced taskId for sorting by categories.
     * @return array db sort column name
     */
    public static function convertOrderType(?string $orderType, ?string $refId = null): array
    {
        $orderList = [];
        $orderTypeList = self::convertToList($orderType);

        foreach ($orderTypeList as $orderType) {
            switch (strtolower($orderType)) {
                case IdeaSortOrder::INPUT:
                case IdeaSortOrder::TIMESTAMP:
                    array_push($orderList, 'timestamp');
                    break;
                case IdeaSortOrder::ALPHABETICAL:
                    array_push($orderList, 'keywords');
                    break;
                case IdeaSortOrder::STATE:
                    array_push($orderList, 'state');
                    break;
                case IdeaSortOrder::PARTICIPANT:
                    array_push($orderList, 'symbol', 'color');
                    break;
                case IdeaSortOrder::COUNT:
                    array_push($orderList, 'count');
                    break;
                case IdeaSortOrder::ORDER:
                    array_push($orderList, 'order');
                    break;
                case IdeaSortOrder::HIERARCHY:
                    if ($refId) {
                        array_push($orderList, 'category');
                    }
                    array_push($orderList, 'hierarchy_order');
                    break;
                case IdeaSortOrder::VIEW:
                    $orderList['selection_view_idea.order'] = 'desc';
                    break;
            }
        }

        return $orderList;
    }

    /**
     * Add grouping Column for IdeaSortOrder.
     *
     * @param string|null $orderType The order by type (value of IdeaSortOrder).
     * @param array $resultList The database result table.
     * @param string|null $refId The referenced taskId for sorting by categories.
     * @return array modified table
     */
    public static function addOrderColumn(?string $orderType, array $resultList, ?string $refId = null): array
    {
        $orderColumn = self::convertOrderType($orderType, $refId);

        if (!$orderColumn) {
            return $resultList;
        }

        foreach ($resultList as $resultItem) {
            $orderText = '';
            $orderContent = null;
            if (strtolower($orderType) == IdeaSortOrder::HIERARCHY) {
                if (property_exists($resultItem, "category") && isset($resultItem->category)) {
                    $orderContent = $resultItem->category->name;
                    $orderText = $resultItem->category->id;
                } else {
                    $orderContent = "undefined";
                    $orderText = $orderContent;
                }
            } elseif (strtolower($orderType) == IdeaSortOrder::VIEW) {
                if (property_exists($resultItem, "order") && isset($resultItem->order)) {
                    $orderContent = $resultItem->order;
                } else {
                    $orderContent = "undefined";
                }
            } elseif (strtolower($orderType) == IdeaSortOrder::INPUT) {
                $orderContent = "-";
            } elseif (sizeof($orderColumn) == 1) {
                $column = $orderColumn[0];
                $orderContent = $resultItem->$column;
            } else {
                switch (strtolower($orderType)) {
                    case IdeaSortOrder::PARTICIPANT:
                        $orderContent = self::getAvatarOrderContent($resultItem);
                        break;
                }
            }

            switch (strtolower($orderType)) {
                case IdeaSortOrder::TIMESTAMP:
                    $orderContent = mb_substr($orderContent, 0, strlen($orderContent) - 3);
                    break;
                case IdeaSortOrder::ALPHABETICAL:
                    $orderContent = mb_substr($orderContent, 0, 1);
                    break;
            }

            $resultItem->orderGroup = $orderContent;
            $resultItem->orderText = '';
            if (strtolower($orderType) == IdeaSortOrder::HIERARCHY) {
                $resultItem->orderText = $orderText;
            } else {
                foreach ($orderColumn as $column) {
                    if (property_exists($resultItem, $column) && isset($resultItem->$column)) {
                        $resultItem->orderText .= json_encode($resultItem->$column);
                    }
                }
            }
        }

        return $resultList;
    }

    /**
     * Order group content of the participant avatars of an idea.
     * Avatars without color or symbol get the default values.
     *
     * @param object $resultItem The idea
     * @return string|null The avatars as text, null if there are no avatars
     */
    private static function getAvatarOrderContent(object $resultItem): ?string
    {
        if (sizeof($resultItem->avatar) == 0) {
            return null;
        }
        $orderContent = "";
        for ($i = 0; $i < sizeof($resultItem->avatar); $i++) {
            if ($resultItem->avatar[$i]->color == null) {
                $resultItem->avatar[$i]->color = "#000000";
            }
            if ($resultItem->avatar[$i]->symbol == null) {
                $resultItem->avatar[$i]->symbol = "user";
            }
            $itemAvatar = $resultItem->avatar[$i]->toString();
            if (strlen($orderContent) > 0) {
                $orderContent = "$orderContent $itemAvatar";
            } else {
                $orderContent = $itemAvatar;
            }
        }

        return $orderContent;
    }
}
