<?php

namespace App\Domain\Vote\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Represents a voting.
 *
 * @OA\Schema(description="basic voting description")
 */
class VoteData
{
    /**
     * ID of the voting.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * ID of the idea.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $ideaId;

    /**
     * Rating of the idea.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $rating;

    /**
     * Detailed (decimal) rating of the idea, e.g. the play time or a weighted rating.
     *
     * @var float|null
     * @OA\Property()
     */
    public ?float $detailRating;

    /**
     * Points spent on the idea (missionmap).
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $points;

    /**
     * Variable json parameters depending on the task type.
     *
     * @var object|null
     * @OA\Property(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * Time of idea storage.
     *
     * @var string|null
     * @OA\Property(format="date")
     */
    public ?string $timestamp;

    /**
     * To visually distinguish in the front end, each participant is assigned its own avatar.
     *
     * @OA\Property(ref="#/components/schemas/AvatarData")
     */
    public ?AvatarData $avatar;

    /**
     * Creates a new vote.
     *
     * @param array $data Vote data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->ideaId = $reader->findString("idea_id");
        $this->rating = $reader->findInt("rating");
        $detailRating = $data["detail_rating"] ?? null;
        $this->detailRating = is_numeric($detailRating) ? (float)$detailRating : null;
        $this->points = $reader->findInt("points");
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
        $this->timestamp = $reader->findString("timestamp");
        $this->avatar = new AvatarData($data);
    }
}
