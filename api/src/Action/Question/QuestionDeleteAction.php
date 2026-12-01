<?php

namespace App\Action\Question;

use App\Action\Base\ActionTrait;
use App\Domain\Question\Service\QuestionDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting a question.
 *
 * @OA\Delete(
 *   path="/question/{id}/",
 *   summary="Delete a question.",
 *   tags={"Question"},
 *   @OA\Parameter(in="path", name="id", description="ID of question to delete", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class QuestionDeleteAction
{
    use ActionTrait;
    protected QuestionDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param QuestionDeleter $service The service
     */
    public function __construct(Responder $responder, QuestionDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
