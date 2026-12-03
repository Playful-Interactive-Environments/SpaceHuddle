<?php

namespace App\Domain\TaskTrace\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Task view of the participant tracking (rows of level_trace of all levels of a task).
 * A run (iteration) has step = null, a step belongs to the run with the same iteration number.
 *
 * @OA\Schema(description="tracking of a participant for a task (run or step)")
 */
class TaskTraceData
{
    /**
     * The trace id.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * Number of the run.
     *
     * @var int
     * @OA\Property()
     */
    public int $iteration;

    /**
     * Number of the step within the run; null for the run itself.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $step;

    /**
     * Referenced idea, question or designed level (game level, project, question ...).
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $ideaId;

    /**
     * Level in which the trace is stored.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $levelId;

    /**
     * Participant of the trace.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $participantId;

    /**
     * State: IN_PROGRESS, WIN, LOOS, PARTICIPATED (run) resp. CORRECT, WRONG, NEUTRAL (step).
     *
     * @var string
     * @OA\Property()
     */
    public string $state;

    /**
     * Module specific tracking data (incl. gameplayResult).
     *
     * @var object|null
     * @OA\Property(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * Avatar of the participant.
     *
     * @var AvatarData|null
     * @OA\Property(ref="#/components/schemas/AvatarData")
     */
    public ?AvatarData $avatar;

    /**
     * Last modification.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $timestamp;

    /**
     * Creates a new TaskTraceData.
     *
     * @param array<string, mixed> $data The database row (level_trace.* and level_type)
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->iteration = $reader->findInt("run") ?? 0;
        $this->step = $reader->findInt("step");
        $this->levelId = $reader->findString("level_id");
        $levelType = $reader->findString("level_type");
        $this->ideaId = $reader->findString("idea_id")
            ?? $reader->findString("question_id")
            ?? (in_array($levelType, ["design", "game"]) ? $this->levelId : null);
        $this->participantId = $reader->findString("participant_id");
        $this->state = strtoupper($reader->findString("state") ?? "in_progress");
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
        $this->timestamp = $reader->findString("timestamp");
        $this->avatar = $reader->findString("symbol") ? new AvatarData($data) : null;
    }
}
