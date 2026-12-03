<?php

namespace App\Domain\LevelTrace\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Tracking of a participant for a level: one run (step = null) or one step within a run.
 *
 * @OA\Schema(description="tracking of a participant for a level (run or step of a run)")
 */
class LevelTraceData
{
    /**
     * The trace id.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * Which level is this?
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $levelId = null;

    /**
     * Which participant played?
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $participantId = null;

    /**
     * Number of the run (how many times has the level been played).
     *
     * @var int
     * @OA\Property()
     */
    public int $run;

    /**
     * Number of the step within the run; null for the run itself.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $step;

    /**
     * Idea the step refers to (e.g. a project in missionmap).
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $ideaId;

    /**
     * Question the step refers to (quiz answer history).
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $questionId;

    /**
     * State: in_progress, win, loos, participated (run) resp. correct, wrong, neutral (step).
     *
     * @var string
     * @OA\Property()
     */
    public string $state;

    /**
     * How many stars did the participant receive?
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $stars;

    /**
     * How many points did the participant receive?
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $points;

    /**
     * How long did the participant play?
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $playtime;

    /**
     * Did the participant win?
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $hasWon;

    /**
     * Module specific tracking data.
     *
     * @var object|null
     * @OA\Property(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * Is it the trace of the logged-in participant?
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $isOwn;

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
     * Creates a new LevelTraceData.
     *
     * @param array<string, mixed> $data The database row
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->levelId = $reader->findString("level_id");
        $this->participantId = $reader->findString("participant_id");
        $this->run = $reader->findInt("run") ?? 0;
        $this->step = $reader->findInt("step");
        $this->ideaId = $reader->findString("idea_id");
        $this->questionId = $reader->findString("question_id");
        $this->state = $reader->findString("state") ?? "in_progress";
        $this->stars = $reader->findInt("stars") ?? 0;
        $this->points = $reader->findInt("points") ?? 0;
        $this->playtime = $reader->findInt("playtime") ?? null;
        $this->hasWon = $reader->findBool("has_won");
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
        $this->timestamp = $reader->findString("timestamp");
        $this->isOwn = false;
        $this->avatar = $reader->findString("symbol") ? new AvatarData($data) : null;
    }
}
