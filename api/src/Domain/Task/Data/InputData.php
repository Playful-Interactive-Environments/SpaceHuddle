<?php

namespace App\Domain\Task\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Describes the input data for tasks.
 *
 * @OA\Schema(description="Input data for tasks",)
 */
class InputData
{
    /**
     * Input id.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $id;

    /**
     * Input task id.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $taskId;

    /**
     * Input idea id.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $ideaId;

    /**
     * The maximum number of ideas.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $maxCount = null;

    /**
     * Ideas status filter list.
     *
     * @var array<string>
     * @OA\Property(
     *         type="array",
     *         @OA\Items(
     *           type="string"
     *         )
     *       )
     */
    public array $filter = [];

    /**
     * The order of the ideas.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $order = null;

    /**
     * Type of the input: TASK, VOTE, SELECTION or HIERARCHY.
     *
     * @var string
     * @OA\Property()
     */
    public string $type = "TASK";

    /**
     * The constructor.
     *
     * @param array $data The data
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->taskId = $reader->findString("input_task_id");
        $this->ideaId = $reader->findString("input_idea_id");
        $this->maxCount = $reader->findInt("max_count");
        $this->filter = json_decode($reader->findString("filter") ?? "[]");
        $this->order = $reader->findString("order");
        // type of the input (as in v1 parameter.input[].view.type)
        $inputTaskType = strtoupper($reader->findString("input_task_type") ?? "");
        $this->type = match (true) {
            $this->ideaId !== null => "HIERARCHY",
            $inputTaskType === "SELECTION" => "SELECTION",
            $inputTaskType === "VOTING" => "VOTE",
            default => "TASK",
        };
    }
}
