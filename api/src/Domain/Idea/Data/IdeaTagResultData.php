<?php

namespace App\Domain\Idea\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Represents a voting.
 * @OA\Schema(description="basic voting description")
 */
class IdeaTagResultData
{
    /**
     * Type of the tag.
     * @var string|null
     * @OA\Property(ref="#/components/schemas/IdeaTagType")
     */
    public ?string $type;

    /**
     * Name of the tag.
     * @var string|null
     * @OA\Property()
     */
    public ?string $name;

    /**
     * How many times the tag was used.
     * @var int|null
     * @OA\Property()
     */
    public ?int $count;

    /**
     * Creates a new idea_tag.
     * @param array $data IdeaTag data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->type = $reader->findString("type");
        $this->name = $reader->findString("name");
        $this->count = $reader->findInt("count");
    }
}
