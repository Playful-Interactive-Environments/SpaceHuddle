<?php

namespace App\Domain\Choice\Data;

use App\Domain\Answer\Data\AnswerData;
use App\Domain\Participant\Data\AvatarData;
use Selective\ArrayReader\ArrayReader;

/**
 * Answer of a participant to a question (table choice_question).
 *
 * @OA\Schema(description="answer of a participant to a question")
 */
class ChoiceData
{
    /**
     * The choice ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * The question ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $questionId;

    /**
     * The participant ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $participantId;

    /**
     * Free answer (text, number, slider); null if only answer options were chosen.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $value;

    /**
     * Title of a long free answer (displayed like the keywords of an idea); null if the value is short.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $title;

    /**
     * Chosen answer options (with rating = position for order questions).
     *
     * @var array<AnswerData>
     * @OA\Property(type="array", @OA\Items(ref="#/components/schemas/AnswerData"))
     */
    public array $answers = [];

    /**
     * Number of used hints.
     *
     * @var int
     * @OA\Property()
     */
    public int $hints = 0;

    /**
     * Is the answer correct? null if the question has no correct answer.
     *
     * @var bool|null
     * @OA\Property()
     */
    public ?bool $isCorrect;

    /**
     * Points for the answer.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $points;

    /**
     * Avatar of the participant.
     *
     * @var AvatarData|null
     * @OA\Property(ref="#/components/schemas/AvatarData")
     */
    public ?AvatarData $avatar;

    /**
     * Last modification.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $timestamp;

    /**
     * Creates a new choice.
     *
     * @param array<string, mixed> $data The database row
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->questionId = $reader->findString("question_id");
        $this->participantId = $reader->findString("participant_id");
        $this->value = $reader->findString("value");
        $this->title = $reader->findString("title");
        $this->hints = $reader->findInt("hints", 0) ?? 0;
        $this->isCorrect = $reader->findBool("is_correct");
        $this->points = $reader->findInt("points", 0) ?? 0;
        $this->timestamp = $reader->findString("timestamp");
        $this->avatar = $reader->findString("symbol") ? new AvatarData($data) : null;
    }
}
