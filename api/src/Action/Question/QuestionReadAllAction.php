<?php

namespace App\Action\Question;

use App\Action\Base\ActionTrait;
use App\Domain\Question\Service\QuestionReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the questions for the specified task.
 *
 * @OA\Get(
 *   path="/task/{taskId}/questions/",
 *   summary="List of all questions for the task.",
 *   tags={"Question"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/QuestionData")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class QuestionReadAllAction
{
    use ActionTrait;
    protected QuestionReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param QuestionReader $service The service
     */
    public function __construct(Responder $responder, QuestionReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
