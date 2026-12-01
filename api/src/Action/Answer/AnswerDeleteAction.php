<?php

namespace App\Action\Answer;

use App\Action\Base\ActionTrait;
use App\Domain\Answer\Service\AnswerDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting a answer.
 *
 * @OA\Delete(
 *   path="/answer/{id}/",
 *   summary="Delete a answer.",
 *   tags={"Answer"},
 *   @OA\Parameter(in="path", name="id", description="ID of answer to delete", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class AnswerDeleteAction
{
    use ActionTrait;
    protected AnswerDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param AnswerDeleter $service The service
     */
    public function __construct(Responder $responder, AnswerDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
