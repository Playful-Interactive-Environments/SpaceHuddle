<?php

namespace App\Domain\TaskState\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Describes a user role for a session.
 *
 * @OA\Schema(description="description of the user role for the session")
 */
class TaskStateData
{
    /**
     * The task id.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $taskId;

    /**
     * The participant ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $participantId;

    /**
     * How many times the task was called by the participant.
     *
     * @var int
     * @OA\Property()
     */
    public int $callCount;

    /**
     * How many times the task result was finished by the participant.
     *
     * @var int
     * @OA\Property()
     */
    public int $resultCount;

    /**
     * How many stars the participant has won.
     *
     * @var int
     * @OA\Property()
     */
    public int $stars;

    /**
     * How many points the participant has won.
     *
     * @var int
     * @OA\Property()
     */
    public int $points;

    /**
     * Number of runs (level_trace without step) of the participant in the task.
     *
     * @var int
     * @OA\Property()
     */
    public int $runCount;

    /**
     * Number of finished runs (state not in_progress) of the participant in the task.
     *
     * @var int
     * @OA\Property()
     */
    public int $runDoneCount;

    /**
     * Has the task been finished by the participant.
     *
     * @var bool
     * @OA\Property()
     */
    public bool $isFinished;

    /**
     * Has the task been won by the participant.
     *
     * @var bool
     * @OA\Property()
     */
    public bool $hasWon;

    /**
     * Variable json parameters depending on the task type.
     *
     * @var object|null
     * @OA\Property(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * To visually distinguish in the front end, each participant is assigned its own avatar.
     *
     * @var AvatarData|null
     * @OA\Property(ref="#/components/schemas/AvatarData")
     */
    public ?AvatarData $avatar;

    /**
     * Creates a new user role for a session.
     *
     * @param array $data Selection data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->taskId = $reader->findString("task_id");
        $this->participantId = $reader->findString("participant_id");
        $this->callCount = $reader->findInt("call_count") ?? 0;
        $this->resultCount = $reader->findInt("result_count") ?? 0;
        $this->stars = $reader->findInt("stars") ?? 0;
        $this->points = $reader->findInt("points") ?? 0;
        $this->runCount = $reader->findInt("run_count") ?? 0;
        $this->runDoneCount = $reader->findInt("run_done_count") ?? 0;
        $this->isFinished = $reader->findBool("is_finished") ?? false;
        $this->hasWon = $reader->findBool("has_won") ?? false;
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
        $this->avatar = $reader->findString("symbol") ? new AvatarData($data) : null;
    }
}
