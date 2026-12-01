<?php

namespace App\Domain\Participant\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * For visual differentiation in the frontend, each participant is assigned its own avatar.
 * @OA\Schema(description="For visual differentiation in the frontend, each participant is assigned its own avatar.",)
 */
class AvatarData
{
    /**
     * The avatar id.
     * @var string|null
     */
    public ?string $id;

    /**
     * The avatar color.
     * @var string|null
     * @OA\Property(example="red")
     */
    public ?string $color;

    /**
     * The avatar symbol.
     * @var string|null
     * @OA\Property(ref="#/components/schemas/AvatarSymbol")
     */
    public ?string $symbol;

    /**
     * The avatar nickname.
     * @var string|null
     * @OA\Property()
     */
    public ?string $nickname;

    /**
     * The avatar points.
     * @var int|null
     * @OA\Property()
     */
    public ?int $points;

    /**
     * The constructor.
     *
     * @param array $data The data
     */
    public function __construct(array $data = [], string $prefix = "")
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString($prefix . "participant_id");
        $this->color = $reader->findString($prefix . "color");
        $this->symbol = $reader->findString($prefix . "symbol");
        if (!$this->id && $this->color && $this->symbol) {
            $this->id = $reader->findString($prefix . "id");
        }
        $this->nickname = $reader->findString($prefix . "nickname");
        $this->points = $reader->findInt($prefix . "points_earned");
    }

    public function toString() {
        return "$this->symbol$this->color";
    }
}
