<?php

namespace App\Domain\Chat\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Describes a chat.
 *
 * @OA\Schema(description="chat description")
 */
class ChatData
{
    /**
     * The chat ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * The room chat ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $roomId;

    /**
     * Text of the chat.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $text;

    /**
     * Is the chat public?
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $isPublic;

    /**
     * To visually distinguish in the front end, each participant is assigned its own avatar.
     *
     * @OA\Property(ref="#/components/schemas/AvatarData")
     */
    public ?AvatarData $avatar;

    /**
     * To visually distinguish in the front end, each participant is assigned its own avatar.
     *
     * @OA\Property(ref="#/components/schemas/AvatarData")
     */
    public ?AvatarData $targetAvatar;

    /**
     * The constructor.
     *
     * @param array $data The data
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->roomId = $reader->findString("room_id");
        $this->text = $reader->findString("text");
        $this->isPublic = $reader->findBool("is_public");
        $this->avatar = new AvatarData($data);
        $this->targetAvatar = new AvatarData($data, "target_");
    }
}
