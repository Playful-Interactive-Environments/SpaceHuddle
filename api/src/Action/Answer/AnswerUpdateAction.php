<?php

namespace App\Action\Answer;

use App\Action\Base\ActionTrait;
use App\Domain\Answer\Service\AnswerUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a answer.
 *
 * @OA\Put(
 *   path="/answer/",
 *   summary="Update a answer.",
 *   tags={"Answer"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/AnswerData"),
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/AnswerData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class AnswerUpdateAction
{
    use ActionTrait;
    protected AnswerUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param AnswerUpdater $service The service
     */
    public function __construct(Responder $responder, AnswerUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
