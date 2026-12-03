<?php

namespace App\Domain\TaskState\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Describes a user role for a session.
 *
 * @OA\Schema(description="description of the user role for the session")
 */
class TaskStateGroupData
{
    /**
     * The task id.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $taskId;

    /**
     * Name of the task.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $name;

    /**
     * Keywords of the task.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $keywords;

    /**
     * The type of the task.
     *
     * @var string|null
     * @OA\Property(ref="#/components/schemas/TaskType")
     */
    public ?string $taskType;

    /**
     * How many times the task was called.
     *
     * @var int
     * @OA\Property()
     */
    public int $callCount;

    /**
     * How many times the task result was finished.
     *
     * @var int
     * @OA\Property()
     */
    public int $resultCount;

    /**
     * How many participants opened the task.
     *
     * @var int
     * @OA\Property()
     */
    public int $participantCount;

    /**
     * How many stars has won in total.
     *
     * @var int
     * @OA\Property()
     */
    public int $starsSum;

    /**
     * How many stars has won in average.
     *
     * @var int
     * @OA\Property()
     */
    public int $starsAvg;

    /**
     * How many points has won in total.
     *
     * @var int
     * @OA\Property()
     */
    public int $pointsSum;

    /**
     * How many points has won in average.
     *
     * @var int
     * @OA\Property()
     */
    public int $pointsAvg;

    /**
     * Has the task been finished by the participant.
     *
     * @var int
     * @OA\Property()
     */
    public int $isFinishedCount;

    /**
     * Has the task been won by the participant.
     *
     * @var int
     * @OA\Property()
     */
    public int $hasWonCount;

    /**
     * Creates a new user role for a session.
     *
     * @param array $data Selection data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->taskId = $reader->findString("task_id");
        $this->name = $reader->findString("name");
        $this->keywords = $reader->findString("keywords");
        $this->taskType = $reader->findString("task_type");
        $this->callCount = $reader->findInt("call_count") ?? 0;
        $this->resultCount = $reader->findInt("result_count") ?? 0;
        $this->participantCount = $reader->findInt("participant_count") ?? 0;
        $this->starsSum = $reader->findInt("stars_sum") ?? 0;
        $this->starsAvg = $reader->findInt("stars_avg") ?? 0;
        $this->pointsSum = $reader->findInt("points_sum") ?? 0;
        $this->pointsAvg = $reader->findInt("points_avg") ?? 0;
        $this->isFinishedCount = $reader->findInt("is_finished_count") ?? 0;
        $this->hasWonCount = $reader->findInt("has_won_count") ?? 0;
    }
}
