<?php

namespace App\Domain\Selection\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Idea\Data\IdeaData;
use App\Domain\Idea\Repository\IdeaRepository;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\Task\Type\TaskType;
use App\Factory\QueryFactory;

/**
 * Repository.
 */
class SelectionRepository implements RepositoryInterface
{
    use RepositoryTrait;

    /**
     * The type of task involved.
     *
     * @var string
     */
    protected string $taskType = TaskType::SELECTION;

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "idea_selection",
            IdeaData::class,
            "task_id",
            TaskRepository::class
        );
        $this->taskType = strtoupper($this->taskType);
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
        return $this->getParentRepository()->getAuthorisationRole($id, $detailEntity, $checkReadRole);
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
            "task_id" => $data->taskId ?? null,
            "idea_id" => $data->ideaId ?? null,
            "order" => $data->order ?? null,
        ];
    }

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @param string|null $refId The referenced taskId for sorting by categories.
     * @param string|null $orderType Order by type.
     * @throws GenericException
     * @return array<IdeaData> The result entity(s).
     */
    public function getIdeas(
        array $conditions = [],
        array $sortConditions = [],
        ?string $refId = null,
        ?string $orderType = null,
    ): array {
        $ideaRepository = new IdeaRepository($this->queryFactory);
        $ideaRepository->setAuthorisation($this->authorisation);

        return $ideaRepository->getList(
            $conditions,
            $sortConditions,
            $refId,
            $orderType,
            true
        );
    }

    /**
     * Get last modification date of ideas for the selection ID.
     *
     * @param string $taskId The selection ID.
     * @param AuthorisationData|null $authorisation Authorisation data
     * @return ModificationData Modification Data
     */
    public function getIdeasModification(
        string $taskId,
        ?AuthorisationData $authorisation = null,
    ): ModificationData {
        $query = $this->queryFactory->newSelect("idea");
        $query->select([
            "idea.timestamp",
        ])
            ->innerJoin("idea_selection", "idea_selection.idea_id = idea.id")
            ->andWhere([
                // "task.task_type" => $taskType,
                "idea_selection.task_id" => $taskId,
            ])
            ->orderBy(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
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
    }

    /**
     * Checks if the ideas fit the selection.
     *
     * @param string $selectionId The selection ID.
     * @param array $ideas The list of ideas to add.
     * @param bool $lookForConnected If true, only ideas already associated with the selection are valid.
     * @return bool If true, the data match.
     */
    public function ideasAgreeWithSelection(string $selectionId, array $ideas, bool $lookForConnected = false): bool
    {
        // $taskTypeIdeas = strtoupper(TaskType::BRAINSTORMING);
        $query = $this->queryFactory->newSelect("idea");
        $query->select(["idea.id"])
            ->innerJoin("task", "task.id = idea.task_id")
            ->innerJoin("topic", "topic.id = task.topic_id")
            ->join([
                "selection" => [
                    "table" => "task",
                    "type" => "INNER",
                    "conditions" => ["selection.id" => $selectionId],
                ],
                "selection_topic" => [
                    "table" => "topic",
                    "type" => "INNER",
                    "conditions" => "selection_topic.id = selection.topic_id",
                ],
            ])
            ->whereInList("idea.id", $ideas)
            ->andWhere([
                "selection_topic.session_id = topic.session_id",
            ]);

        if ($lookForConnected) {
            $query->innerJoin(
                "idea_selection",
                ["idea_selection.idea_id = idea.id", "idea_selection.task_id = selection.id"]
            );
        }

        return $query->execute()->rowCount() == sizeof($ideas);
    }

    /**
     * Add a list of ideas to a category.
     *
     * @param string $taskId The selection ID.
     * @param array $ideas The list of ideas to add.
     * @return void
     */
    public function addIdeas(string $taskId, array $ideas): void
    {
        $rows = $this->queryFactory->newSelect("idea_selection")
            ->select(["idea_id", "order"])
            ->whereInList("idea_id", $ideas)
            ->andWhere(["task_id" => $taskId])
            ->execute()
            ->fetchAll("assoc");

        $existingIdeas = [];
        if (sizeof($rows) > 0) {
            $existingIdeas = array_column($rows, "idea_id");
        }

        foreach ($ideas as $index => $value) {
            if (in_array($value, $existingIdeas)) {
                $order = $rows[$index]["order"];
                if ($index != $order) {
                    $this->queryFactory->newUpdate(
                        "idea_selection",
                        [
                            "order" => $index,
                            "timestamp" => date('Y-m-d H:i:s'),
                        ]
                    )
                        ->andWhere([
                            "task_id" => $taskId,
                            "idea_id" => $value,
                        ])
                        ->execute();
                }
            } else {
                $this->queryFactory->newInsert(
                    "idea_selection",
                    [
                        "task_id" => $taskId,
                        "idea_id" => $value,
                        "order" => $index,
                    ]
                )->execute();
            }
        }
    }

    /**
     * Delete a list of ideas from a category.
     *
     * @param string $taskId The selection ID.
     * @param array $ideas The list of ideas to add.
     * @return void
     */
    public function deleteIdeas(string $taskId, array $ideas): void
    {
        $this->queryFactory->newDelete("idea_selection")
            ->whereInList("idea_id", $ideas)
            ->andWhere(["task_id" => $taskId])
            ->execute();
    }
}
