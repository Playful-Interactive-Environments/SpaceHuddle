<?php

namespace App\Domain\Task\Data;

use App\Domain\Module\Data\ModuleData;
use Selective\ArrayReader\ArrayReader;

/**
 * Represents a task.
 *
 * @OA\Schema(description="task description")
 */
class TaskData
{
    /**
     * The task id.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * The topic id.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $topicId;

    /**
     * The session id.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $sessionId;

    /**
     * The type of the task.
     *
     * @var string|null
     * @OA\Property(ref="#/components/schemas/TaskType")
     */
    public ?string $taskType;

    /**
     * The name of the task.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $name;

    /**
     * The description of the task.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $description;

    /**
     * The keywords of the task.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $keywords;

    /**
     * Variable json parameters depending on the task type.
     *
     * @var object|null
     * @OA\Property(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * Planned task order.
     *
     * @var int|null
     * @OA\Property(example=1)
     */
    public ?int $order;

    /**
     * Planned topic order.
     *
     * @var int|null
     * @OA\Property(example=1)
     */
    public ?int $topicOrder;

    /**
     * Is task active?
     *
     * @var bool|null
     * @OA\Property(example=1)
     */
    public ?bool $isActive;

    /**
     * The dependence to other tasks.
     *
     * @OA\Property(ref="#/components/schemas/DependenceData")
     */
    public DependenceData $dependence;

    /**
     * Is task active?
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $activeUserId;

    /**
     * Module that is active on the public screen.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $activeModuleId;

    /**
     * Active question of a moderated quiz flow.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $activeQuestionId;

    /**
     * Do the data of moderator participants (tests) count in results and statistics?
     *
     * @var bool
     * @OA\Property()
     */
    public bool $includeModerator;

    /**
     * How long is the task active?
     *
     * @var int|null
     * @OA\Property(example=-1)
     */
    public ?int $remainingTime;

    /**
     * Control public screen and participant view synchronously.
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $syncPublicParticipant;

    /**
     * List of connected modules.
     *
     * @var array<ModuleData>
     * @OA\Property(
     *       type="array",
     *       @OA\Items(
     *         ref="#/components/schemas/ModuleData"
     *       )
     *     )
     */
    public array $modules;

    /**
     * List of connected modules.
     *
     * @var array<InputData>
     * @OA\Property(
     *       type="array",
     *       @OA\Items(
     *         ref="#/components/schemas/InputData"
     *       )
     *     )
     */
    public array $input;

    /**
     * Number of participants who have worked on this task.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $participantCount;

    /**
     * Creates a new task.
     *
     * @param array $data Task data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->topicId = $reader->findString("topic_id");
        $this->sessionId = $reader->findString("session_id");
        $this->taskType = strtoupper($reader->findString("task_type") ?? "");
        $this->name = $reader->findString("name");
        $this->description = $reader->findString("description");
        $this->keywords = $reader->findString("keywords");
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
        $this->order = $reader->findInt("order");
        $this->topicOrder = $reader->findInt("topic_order");
        $this->isActive = $reader->findBool("is_active");
        $this->activeUserId = $reader->findString("active_user_id");
        $this->activeModuleId = $reader->findString("active_module_id");
        $this->activeQuestionId = $reader->findString("active_question_id");
        $this->includeModerator = (bool)$reader->findInt("include_moderator", 0);
        $expirationTime = $reader->findString("expiration_time");
        $this->participantCount = $reader->findInt("participant_count");
        $this->dependence = new DependenceData($data);

        $this->remainingTime = null;
        $expirationTimestamp = $expirationTime ? strtotime($expirationTime) : false;
        if ($expirationTimestamp) {
            $this->remainingTime = $expirationTimestamp - strtotime("now");
            if ($this->remainingTime <= 0) {
                // the timer has expired: the task is switched off automatically (as status "off" without timer)
                $this->remainingTime = null;
                $this->isActive = false;
            }
        }

        $this->syncPublicParticipant = $reader->findString("synchro_task") !== null;
        $this->modules = [];
        $this->input = [];
    }
}
