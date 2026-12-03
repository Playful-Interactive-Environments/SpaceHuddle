<?php

namespace App\Domain\LevelResult\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Describes a user role for a session.
 *
 * @OA\Schema(description="description of the user role for the session")
 */
class LevelResultData
{
    /**
     * The level id.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $levelId;

    /**
     * The participant ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $participantId;

    /**
     * Last modification.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $timestamp;

    /**
     * How many times the level was played by the participant.
     *
     * @var int
     * @OA\Property()
     */
    public int $count;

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
     * How long did the participant play the level?
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $playtime;

    /**
     * Did the participant win the level?
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $hasWon;

    /**
     * Variable json parameters depending on the task type.
     *
     * @var object|null
     * @OA\Property(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * Participant is the creator of the task.
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $isOwn;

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
        $this->levelId = $reader->findString("level_id");
        $this->participantId = $reader->findString("participant_id");
        $this->timestamp = $reader->findString("timestamp");
        $this->count = $reader->findInt("count") ?? 0;
        $this->stars = $reader->findInt("stars") ?? 0;
        $this->points = $reader->findInt("points") ?? 0;
        $this->playtime = $reader->findInt("playtime") ?? null;
        $this->hasWon = $reader->findBool("has_won") ?? null;
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
        $this->isOwn = false;
        $this->avatar = $reader->findString("symbol") ? new AvatarData($data) : null;
    }
}
