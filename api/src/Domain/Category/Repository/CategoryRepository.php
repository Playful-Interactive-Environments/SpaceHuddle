<?php

namespace App\Domain\Category\Repository;

use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Category\Data\CategoryData;
use App\Domain\Idea\Data\IdeaData;
use App\Domain\Idea\Repository\IdeaTableTrait;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\Task\Type\TaskType;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class CategoryRepository implements RepositoryInterface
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
    protected string $taskType = TaskType::CATEGORISATION;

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
            CategoryData::class,
            "task_id",
            TaskRepository::class
        );

        $this->taskType = strtoupper($this->taskType);
        $this->taskTypeSelection = strtoupper($this->taskTypeSelection);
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

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([
            "idea.id",
            "idea.keywords",
            "idea.description",
            "idea.color",
            "idea.order",
            "idea.parameter",
            "idea.participant_id",
            "idea.state",
            "IFNULL(idea_media_state.media_count, 0) AS media_count",
            "idea_media_state.media_timestamp",
            "idea.task_id",
            "idea.timestamp",
        ])
            ->innerJoin("task", "task.id = idea.task_id")
            ->leftJoin("idea_media_state", "idea_media_state.idea_id = idea.id")
            ->andWhere(["task.task_type" => $this->taskType])
            ->andWhere($conditions)
            ->orderBy($sortConditions);

        return $query;
    }

    /**
     * Get list of ideas for the category ID.
     *
     * @param string $categoryId The category ID.
     * @return array<IdeaData> The result entity list.
     */
    public function getIdeas(string $categoryId): array
    {
        $taskType = strtoupper(TaskType::BRAINSTORMING);
        $query = $this->queryFactory->newSelect("idea");
        $query->select([
            "idea.id",
            "idea.keywords",
            "idea.description",
            "IFNULL(idea_media_state.media_count, 0) AS media_count",
            "idea_media_state.media_timestamp",
            "idea.order",
            "idea.color",
            "idea.parameter",
            "idea.participant_id",
            "idea.reference_id",
            "idea.state",
            "idea.task_id",
            "idea.timestamp",
            "hierarchy.order",
        ])
            ->innerJoin("task", "task.id = idea.task_id")
            ->innerJoin("hierarchy", "hierarchy.sub_idea_id = idea.id")
            ->leftJoin("idea_media_state", "idea_media_state.idea_id = idea.id")
            ->andWhere([
                "task.task_type" => $taskType,
                "hierarchy.category_idea_id" => $categoryId,
            ])
            ->orderBy(["hierarchy.order"]);

        return $this->fetchList($query, IdeaData::class);
    }

    /**
     * Get last modification date of ideas for the category ID.
     *
     * @param string $categoryId The category ID.
     * @return ModificationData Modification Data
     */
    public function getIdeasModification(string $categoryId): ModificationData
    {
        $taskType = strtoupper(TaskType::BRAINSTORMING);
        $query = $this->queryFactory->newSelect("idea");
        $query->select([
            "idea.timestamp",
        ])
            ->innerJoin("task", "task.id = idea.task_id")
            ->innerJoin("hierarchy", "hierarchy.sub_idea_id = idea.id")
            ->andWhere([
                "task.task_type" => $taskType,
                "hierarchy.category_idea_id" => $categoryId,
            ])
            ->orderBy(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Checks if the ideas fit the category.
     *
     * @param string $categoryId The category ID.
     * @param array $ideas The list of ideas to add.
     * @param bool $lookForConnected If true, only ideas already associated with the category are valid.
     * @return bool If true, the data match.
     */
    public function ideasAgreeWithCategory(string $categoryId, array $ideas, bool $lookForConnected = false): bool
    {
        $taskTypeCategory = strtoupper(TaskType::CATEGORISATION);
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
                "category" => [
                    "table" => "idea",
                    "type" => "INNER",
                    "conditions" => ["category.id" => $categoryId],
                ],
                "category_task" => [
                    "table" => "task",
                    "type" => "INNER",
                    "conditions" => "category_task.id = category.task_id",
                ],
                "category_topic" => [
                    "table" => "topic",
                    "type" => "INNER",
                    "conditions" => "category_topic.id = category_task.topic_id",
                ],
            ])
            ->whereInList("idea.id", $ideas)
            ->andWhere([
                "category_topic.session_id = idea_topic.session_id",
                "category_task.task_type" => $taskTypeCategory,
            ]);

        if ($lookForConnected) {
            $query->innerJoin(
                "hierarchy",
                "hierarchy.sub_idea_id = idea.id AND hierarchy.category_idea_id = category.id"
            );
        }

        return $query->execute()->rowCount() == sizeof($ideas);
    }

    /**
     * Add a list of ideas to a category.
     *
     * @param string $categoryId The category ID.
     * @param array $ideas The list of ideas to add.
     * @return void
     */
    public function addIdeas(string $categoryId, array $ideas): void
    {
        $taskId = $this->queryFactory->newSelect("idea")
            ->select(["task_id"])
            ->andWhere(["id" => $categoryId])
            ->execute()
            ->fetchColumn(0);

        $rows = $this->queryFactory->newSelect("hierarchy")
            ->select(["sub_idea_id"])
            ->whereInList("sub_idea_id", $ideas)
            ->andWhere(["category_idea_id" => $categoryId])
            ->execute()
            ->fetchAll("assoc");
        $existingIdeas = [];
        if ($rows) {
            $existingIdeas = array_column($rows, "sub_idea_id");
        }

        foreach ($ideas as $index => $value) {
            if (in_array($value, $existingIdeas)) {
                $this->queryFactory->newUpdate(
                    "hierarchy",
                    [
                        "order" => $index,
                        "timestamp" => date('Y-m-d H:i:s'),
                    ]
                )
                    ->andWhere([
                        "category_idea_id" => $categoryId,
                        "sub_idea_id" => $value,
                    ])
                    ->execute();
            } else {
                $this->queryFactory->newInsert(
                    "hierarchy",
                    [
                        "category_idea_id" => $categoryId,
                        "sub_idea_id" => $value,
                        "order" => $index,
                    ]
                )->execute();
            }
        }

        // each idea can only be assigned to one category
        // delete an idea from the previous category when reassigning it
        $subQueryIdeas = $this->queryFactory->newSelect("idea")
            ->select(["id"])
            ->where(function ($exp, $q) {
                return $exp->equalFields("idea.id", "hierarchy.category_idea_id");
            })
            ->andWhere(["idea.task_id" => $taskId]);

        $this->queryFactory->newDelete("hierarchy")
            ->where(function ($exp, $q) use ($subQueryIdeas) {
                return $exp->exists($subQueryIdeas);
            })
            ->whereInList("sub_idea_id", $ideas)
            ->andWhere([
                "category_idea_id !=" => $categoryId,
            ])
            ->execute();
    }

    /**
     * Delete a list of ideas from a category.
     *
     * @param string $categoryId The category ID.
     * @param array $ideas The list of ideas to add.
     * @return void
     */
    public function deleteIdeas(string $categoryId, array $ideas): void
    {
        $this->queryFactory->newDelete("hierarchy")
            ->whereInList("sub_idea_id", $ideas)
            ->andWhere(["category_idea_id" => $categoryId])
            ->execute();
    }
}
