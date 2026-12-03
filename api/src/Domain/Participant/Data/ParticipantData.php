<?php

namespace App\Domain\Participant\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Describes a participant.
 *
 * @OA\Schema(description="participant description")
 */
class ParticipantData
{
    /**
     * The participant id.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * Unique key to assign a browser connection to a user.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $browserKey;

    /**
     * To visually distinguish in the front end, each participant is assigned its own avatar.
     *
     * @OA\Property(ref="#/components/schemas/AvatarData")
     */
    public ?AvatarData $avatar;

    /**
     * Current language of the participant.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $language;

    /**
     * Nickname of the participant.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $nickname;

    /**
     * Avatar image of the participant.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $mediaId;

    /**
     * How many points the participant has earned.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $pointsEarned;

    /**
     * How many points the participant has spent.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $pointsSpent;

    /**
     * Creates a new Participant.
     *
     * @param array $data Participant data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->browserKey = $reader->findString("browser_key");
        $this->language = strtoupper((string)$reader->findString("language"));
        $this->nickname = (string)$reader->findString("nickname");
        $this->mediaId = (string)$reader->findString("media_id");
        $this->pointsEarned = (int)$reader->findInt("points_earned");
        $this->pointsSpent = (int)$reader->findInt("points_spent");
        $this->avatar = new AvatarData($data);
    }
}
