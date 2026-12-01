<?php

namespace App\Domain\Answer\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Describes a answer.
 * @OA\Schema(description="room description")
 */
class AnswerData
{
    /**
     * The answer ID.
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * Title of the answer.
     * @var string|null
     * @OA\Property()
     */
    public ?string $title;

    /**
     * has the answer an image?
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $mediaId;

    /**
     * Is the answer correct?
     * @var bool
     * @OA\Property()
     */
    public bool $isCorrect;

    /**
     * Planned answer order
     * @var int|null
     * @OA\Property()
     */
    public ?int $order;

    /**
     * The question ID.
     * @var string|null
     * @OAProperty(example="uuid")
     */
    public ?string $questionId;

    /**
     * Additional answer data.
     * @var object|null
     * @OAProperty(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * Only for chosen answers of a choice: position (order question) or rating.
     * @var int|null
     * @OAProperty()
     */
    public ?int $rating;

    /**
     * Only for chosen answers of a choice: detail rating.
     * @var float|null
     * @OAProperty()
     */
    public ?float $detailRating;

    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->title = $reader->findString("title");
        $this->mediaId = $reader->findString("media_id");
        $this->questionId = $reader->findString("question_id");
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
        $this->rating = $reader->findInt("rating");
        $this->detailRating = $reader->findFloat("detail_rating");
        $this->isCorrect = $reader->findBool("is_correct", false) ?? false;
        $this->order = $reader->findInt("order", null);
    }
}
