<?php

namespace App\Domain\Hierarchy\Repository;

use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Hierarchy\Data\HierarchyData;
use App\Domain\Idea\Repository\IdeaTableTrait;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\Task\Type\TaskType;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class HierarchyRepository implements RepositoryInterface
{
    use RepositoryTrait, IdeaTableTrait {
        IdeaTableTrait::getById insteadof RepositoryTrait;
        IdeaTableTrait::deleteDependencies as private parentDeleteDependencies;
        IdeaTableTrait::cloneDependencies insteadof RepositoryTrait;
        IdeaTableTrait::cloneColumns insteadof RepositoryTrait;
        IdeaTableTrait::formatDatabaseInput insteadof RepositoryTrait;
    }

    /**
     * The type of task involved (required by the IdeaTableTrait).
     * Hierarchy entries are ideas, therefore the brainstorming type is used.
     *
     * @var string
     */
    protected string $taskType = TaskType::BRAINSTORMING;

    /**
     * Delete dependent data.
     *
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $children = $this->getList([
            "hierarchy.category_idea_id" => $id,
        ]);

        $this->parentDeleteDependencies($id);

        foreach ($children as $child) {
            $this->deleteById($child->id);
        }
    }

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
            HierarchyData::class,
            "task_id",
            TaskRepository::class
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
        if (count($sortConditions) == 0) {
            $sortConditions = ["order"];
        }

        $subQueryIdeas = $this->queryFactory->newSelect("idea AS parent_idea")
            ->select(["id"])
            ->where([
                function ($exp, $q) {
                    return $exp->equalFields("parent_idea.id", "hierarchy.category_idea_id");
                },
                function ($exp, $q) {
                    return $exp->equalFields("parent_idea.task_id", "idea.task_id");
                },
            ]);

        $subQueryChildCount = $this->queryFactory->newSelect("hierarchy AS children")
            ->select(function ($q) {
                return ['count' => $q->func()->count('children.sub_idea_id')];
            })
            ->where([
                function ($exp, $q) {
                    return $exp->equalFields("children.category_idea_id", "idea.id");
                },
            ]);

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([
            "idea.id",
            "idea.task_id",
            "idea.keywords",
            "idea.description",
            "idea.order",
            "idea.parameter",
            "idea.state",
            "IFNULL(idea_media_state.media_count, 0) AS media_count",
            "idea_media_state.media_timestamp",
            "idea.timestamp",
            "participant.symbol",
            "participant.color",
            "participant.nickname",
            "idea.participant_id",
            "hierarchy.category_idea_id AS parent_id",
            "child_count" => $subQueryChildCount,
        ])
            ->leftJoin("participant", "participant.id = idea.participant_id")
            ->leftJoin("hierarchy", [
                "hierarchy.sub_idea_id = idea.id",
                function ($exp, $q) use ($subQueryIdeas) {
                    return $exp->exists($subQueryIdeas);
                },
            ])
            ->leftJoin("idea_media_state", "idea_media_state.idea_id = idea.id")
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
        $query->select(["timestamp"])
            ->andWhere($conditions)
            ->orderBy(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Add additional result properties.
     *
     * @param HierarchyData $data Idea data
     * @throws GenericException
     */
    protected function addResultProperties(HierarchyData $data): void
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant()) {
            // HierarchyData has no participantId property, the participant is stored in the avatar.
            $data->isOwn = (isset($data->avatar) && $data->avatar->id == $authorisation->id);
        }
    }

    /**
     * Get list of entities for the parent ID.
     *
     * @param string $taskId The entity parent ID.
     * @param string|null $hierarchyParentId The hierarchy parent ID.
     * @throws GenericException
     * @return array<HierarchyData> The result entity list.
     */
    public function getAllForParent(string $taskId, ?string $hierarchyParentId): array
    {
        $conditions = [
            "idea.task_id" => $taskId,
        ];
        if (isset($hierarchyParentId)) {
            if ($hierarchyParentId != "all") {
                $conditions["hierarchy.category_idea_id"] = $hierarchyParentId;
            }
        } else {
            array_push($conditions, "hierarchy.category_idea_id IS NULL");
        }

        return $this->getList($conditions, ["idea.order"]);
    }

    /**
     * Include dependent data.
     *
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function insertDependencies(string $id, array|object|null $parameter): void
    {
        if (is_object($parameter) and isset($parameter->parentId)) {
            $this->queryFactory->newInsert("hierarchy", [
                "category_idea_id" => $parameter->parentId,
                "sub_idea_id" => $id,
                "order" => $parameter->order,
            ])->execute();
        }
    }

    /**
     * Update dependent data.
     *
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function updateDependencies(string $id, array|object|null $parameter): void
    {
        $subQueryIdeas = $this->queryFactory->newSelect("idea AS parent_idea")
            ->select(["child_idea.id"])
            ->join([
                "child_idea" => [
                    "table" => "idea",
                    "type" => "INNER",
                    "conditions" => [
                        function ($exp, $q) {
                            return $exp->equalFields("parent_idea.task_id", "child_idea.task_id");
                        },
                    ],
                ],
            ])
            ->where([
                function ($exp, $q) {
                    return $exp->equalFields("child_idea.id", "hierarchy.sub_idea_id");
                },
                function ($exp, $q) {
                    return $exp->equalFields("parent_idea.id", "hierarchy.category_idea_id");
                },
            ]);

        if (is_object($parameter)) {
            if (isset($parameter->parentId)) {
                $this->queryFactory->newUpdate("hierarchy", [
                    "category_idea_id" => $parameter->parentId,
                    "order" => $parameter->order,
                    "timestamp" => date('Y-m-d H:i:s'),
                ])->andWhere([
                    "sub_idea_id" => $id,
                    function ($exp, $q) use ($subQueryIdeas) {
                        return $exp->exists($subQueryIdeas);
                    },
                ])->execute();
            } else {
                $this->queryFactory->newDelete("hierarchy")->andWhere([
                    "sub_idea_id" => $id,
                    function ($exp, $q) use ($subQueryIdeas) {
                        return $exp->exists($subQueryIdeas);
                    },
                ])->execute();
            }
        }
    }
}
