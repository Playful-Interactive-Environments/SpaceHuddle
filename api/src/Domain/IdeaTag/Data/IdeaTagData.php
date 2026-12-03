<?php

namespace App\Domain\IdeaTag\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Represents a voting.
 *
 * @OA\Schema(description="basic voting description")
 */
class IdeaTagData
{
    /**
     * ID of the tag.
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
     * Type of the tag.
     *
     * @var string|null
     * @OA\Property(ref="#/components/schemas/IdeaTagType")
     */
    public ?string $type;

    /**
     * Name of the tag.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $name;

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
     * Creates a new idea_tag.
     *
     * @param array $data IdeaTag data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->ideaId = $reader->findString("idea_id");
        $this->type = $reader->findString("type");
        $this->name = $reader->findString("name");
        $this->timestamp = $reader->findString("timestamp");
        $this->avatar = new AvatarData($data);
    }
}
