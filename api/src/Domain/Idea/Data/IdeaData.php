<?php

namespace App\Domain\Idea\Data;

use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Represents an idea.
 *
 * @OA\Schema(description="total idea description")
 */
class IdeaData extends IdeaAbstract
{
    /**
     * Current status of the idea.
     *
     * @var string|null
     * @OA\Property(ref="#/components/schemas/IdeaState")
     */
    public ?string $state;

    /**
     * Tags of the idea.
     *
     * @var array<IdeaTagResultData>
     * @OA\Property(
     *       type="array",
     *       @OA\Items(
     *          ref="#/components/schemas/IdeaTagResultData"
     *        )
     *     )
     */
    public array $tags = [];

    /**
     * Time of idea storage.
     *
     * @var string|null
     * @OA\Property(format="date")
     */
    public ?string $timestamp;

    /**
     * Idea count.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $count;

    /**
     * To visually distinguish in the front end, each participant is assigned its own avatar.
     *
     * @var array<AvatarData>
     * @OA\Property(
     *       type="array",
     *       @OA\Items(
     *         ref="#/components/schemas/AvatarData"
     *       )
     *     )
     */
    public array $avatar;

    /**
     * Order group name.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $orderGroup;

    /**
     * Order text.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $orderText;

    /**
     * Category.
     *
     * @OA\Property(ref="#/components/schemas/CategoryInfoData")
     */
    public ?CategoryInfoData $category;

    /**
     * Reference id of the parent idea.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $referenceId;

    /**
     * Participant is the creator of the task.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $participantId;

    /**
     * Participant is the creator of the task.
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $isOwn;

    /**
     * Creates a new idea.
     *
     * @param array $data Idea data.
     */
    public function __construct(array $data = [])
    {
        parent::__construct($data);

        $reader = new ArrayReader($data);
        $this->state = strtoupper($reader->findString("state"));
        $this->timestamp = $reader->findString("timestamp");
        $this->count = $reader->findInt("count");
        $this->participantId = $reader->findString("participant_id");
        $this->referenceId = $reader->findString("reference_id");
        $this->isOwn = false;
        if ($reader->findString("category_id")) {
            $this->category = new CategoryInfoData($data);
        }
        $avatar = new AvatarData($data, "participant_");
        if (str_contains($avatar->color ?? "", ",")) {
            $colors = explode(",", $avatar->color);
            $symbols = explode(",", $avatar->symbol);
            $avatarList = [];
            for ($i = 0; $i < sizeof($colors); $i++) {
                if ($colors[$i]) {
                    $avatarItem = new AvatarData(["color" => $colors[$i], "symbol" => $symbols[$i]]);
                    array_push($avatarList, $avatarItem);
                }
            }
            $this->avatar = $avatarList;
        } else {
            $this->avatar = [$avatar];
        }
        $this->tags = [];
    }
}
