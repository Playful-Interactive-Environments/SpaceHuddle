<?php

namespace App\Domain\Question\Data;

use App\Domain\Answer\Data\AnswerData;
use Selective\ArrayReader\ArrayReader;

/**
 * Describes a question.
 *
 * @OA\Schema(description="room description")
 */
class QuestionData
{
    /**
     * The question ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id;

    /**
     * Title of the question.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $title;

    /**
     * The task ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $taskId;

    /**
     * Description of the question.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $description;

    /**
     * Hint for the question.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $hint;

    /**
     * Explanation of the question.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $explanation;

    /**
     * has the question an image?
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $mediaId;

    /**
     * Type of the question.
     *
     * @var string|null
     * @OA\Property(ref="#/components/schemas/QuestionType")
     */
    public ?string $answerType;

    /**
     * Has the question a correct answer?
     *
     * @var bool
     * @OA\Property()
     */
    public bool $hasCorrectAnswer;

    /**
     * Correct answer of the question.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $correctAnswer;

    /**
     * Is the question a dependent from another question?
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $dependenceQuestionId;

    /**
     * Which answer of the dependence question is needed to show this question?
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $dependenceAnswer;

    /**
     * Has the question a minimum value?
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $minValue;

    /**
     * Has the question a maximum value?
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $maxValue;

    /**
     * How many points the question is worth?
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $points;

    /**
     * Planned question order.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $order;

    /**
     * Additional question data.
     *
     * @var object|null
     * @OA\Property(type="object", format="json")
     */
    public ?object $parameter;

    /**
     * Possible answers for the question.
     *
     * @var array<AnswerData>
     * @OA\Property(
     *        type="array",
     *        @OA\Items(
     *          ref="#/components/schemas/AnswerData"
     *        )
     *      )
     */
    public array $answers = [];

    /**
     * The constructor.
     *
     * @param array $data The data
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->title = $reader->findString("title");
        $this->taskId = $reader->findString("task_id");
        $this->description = $reader->findString("description");
        $this->hint = $reader->findString("hint");
        $this->explanation = $reader->findString("explanation");
        $this->mediaId = $reader->findString("media_id");
        $this->answerType = $reader->findString("answer_type");
        $this->hasCorrectAnswer = $reader->findBool("has_correct_answer") ?? false;
        $this->correctAnswer = $reader->findString("correct_answer");
        $this->dependenceQuestionId = $reader->findString("dependence_question_id");
        $this->dependenceAnswer = $reader->findString("dependence_answer");
        $this->minValue = $reader->findInt("min_value");
        $this->maxValue = $reader->findInt("max_value");
        $this->points = $reader->findInt("points");
        $this->order = $reader->findInt("order");
        $this->parameter = (object)json_decode($reader->findString("parameter") ?? "{}");
    }
}
