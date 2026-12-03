<?php

namespace App\Domain\Vote\Data;

use App\Domain\Idea\Data\IdeaAbstract;
use Selective\ArrayReader\ArrayReader;

/**
 * Describes a voting result.
 *
 * @OA\Schema(description="description of the aggregated voting result")
 */
class VoteResultData
{
    /**
     * Evaluated idea.
     *
     * @var IdeaAbstract|null
     * @OA\Property(ref="#/components/schemas/IdeaAbstract")
     */
    public ?IdeaAbstract $idea;

    /**
     * Sum of the idea rating.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $ratingSum;

    /**
     * Sum of the detailed (decimal) ratings, e.g. the weighted rating.
     *
     * @var float|null
     * @OA\Property()
     */
    public ?float $detailRatingSum;

    /**
     * Number of participants who have cast a vote.
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $countParticipant;

    /**
     * Sum of the points spent on the idea (missionmap).
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $pointsSum;

    /**
     * Creates a new vote result.
     *
     * @param array $data Vote result data.
     */
    public function __construct(array $data = [])
    {
        $this->idea = new IdeaAbstract($data);

        $reader = new ArrayReader($data);
        $this->ratingSum = $reader->findInt("rating");
        $this->detailRatingSum = $reader->findFloat("detail_rating");
        $this->countParticipant = $reader->findInt("count_participant");
        $this->pointsSum = $reader->findInt("points");
    }
}
