<?php

namespace App\Domain\Media\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Describes a room.
 *
 * @OA\Schema(description="room description")
 */
class MediaData
{
    /**
     * The media ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * Type of the media.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $type;

    /**
     * Name of the media.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $name;

    /**
     * Description of the media.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $description;

    /**
     * Base64 based data of the media.
     *
     * @var string|null
     * @OA\Property(type="string", format="binary")
     */
    public ?string $data;

    /**
     * Linked data url to the media data.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $url;

    /**
     * Time of media storage.
     *
     * @var string|null
     * @OA\Property(format="date")
     */
    public ?string $timestamp;

    /**
     * Creates a new vote.
     *
     * @param array $data Vote data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->type = $reader->findString("type");
        $this->name = $reader->findString("name");
        $this->description = $reader->findString("description");
        $this->data = $reader->findString("data");
        $this->url = $reader->findString("url");
        $this->timestamp = $reader->findString("timestamp");
    }
}
