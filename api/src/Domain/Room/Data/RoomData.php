<?php

namespace App\Domain\Room\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Describes a room.
 *
 * @OA\Schema(description="room description")
 */
class RoomData
{
    /**
     * The room ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * Name of the room.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $name;

    /**
     * Description of the room.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $description;

    /**
     * Is the room public?
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $isPublic;

    /**
     * Is the room public?
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $isPrivate;

    /**
     * Variable json parameters depending on the task type.
     *
     * @var object|null
     * @OA\Property(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * The tasks in the room.
     *
     * @var array
     * @OA\Property(type="array", @OA\Items(ref="#/components/schemas/TaskData"))
     */
    public array $tasks = [];

    /**
     * Creates a new vote.
     *
     * @param array $data Vote data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->name = $reader->findString("name");
        $this->description = $reader->findString("description");
        $this->isPublic = $reader->findBool("is_public");
        $this->isPrivate = $reader->findBool("is_private");
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
        $this->tasks = [];
    }
}
