<?php

namespace App\Domain\Level\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Describes a level.
 *
 * @OA\Schema(description="room description")
 */
class LevelData
{
    /**
     * The level ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * Name of the level.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $name;

    /**
     * Description of the idea.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $description;

    /**
     * Is the level active?
     *
     * @var bool
     * @OA\Property()
     */
    public bool $isActive;

    /**
     * Planned level order.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $order;

    /**
     * Variable json parameters depending on the task type.
     *
     * @var object|null
     * @OA\Property(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * Participant id of the creator.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $participantId;

    /**
     * Kind of level: design (level builder), game (game instance), vehicle (moveit), run (generic tracking).
     *
     * @var string
     * @OA\Property()
     */
    public string $type;

    /**
     * Image or video of the level.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $mediaId;

    /**
     * Creation date.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $creationDate;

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
     * @OA\Property(ref="#/components/schemas/AvatarData")
     */
    public ?AvatarData $avatar;

    /**
     * The constructor.
     *
     * @param array $data The data
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->participantId = $reader->findString("participant_id");
        $this->type = $reader->findString("type") ?? "design";
        $this->mediaId = $reader->findString("media_id");
        $this->creationDate = $reader->findString("creation_date");
        $this->name = $reader->findString("name");
        $this->description = $reader->findString("description");
        $this->isActive = $reader->findBool("is_active", false) ?? false;
        $this->order = $reader->findInt("order") ?? 0;
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
        $this->isOwn = false;
        $this->avatar = new AvatarData($data);
    }
}
