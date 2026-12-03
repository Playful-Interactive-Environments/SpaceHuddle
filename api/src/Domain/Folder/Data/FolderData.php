<?php

namespace App\Domain\Folder\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Describes a folder.
 *
 * @OA\Schema(description="folder description")
 */
class FolderData
{
    /**
     * The folder ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * The parent folder ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $parentId;

    /**
     * Name of the folder.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $name;

    /**
     * The constructor.
     *
     * @param array $data The data
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->name = $reader->findString("name");
        $this->parentId = $reader->findString("parent_id");
    }
}
