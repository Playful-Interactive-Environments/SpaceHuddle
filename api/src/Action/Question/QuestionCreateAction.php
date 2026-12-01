<?php


namespace App\Action\Question;

use App\Action\Base\ActionTrait;
use App\Domain\Question\Service\QuestionCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new question for the specified task.
 *
 * @OA\Post(
 *   path="/task/{taskId}/question/",
 *   summary="Create a new question for the task.",
 *   tags={"Question"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *    @OA\RequestBody(
 *      required=true,
 *      @OA\MediaType(
 *          mediaType="application/json",
 *          @OA\Schema(ref="#/components/schemas/QuestionData"),
 *      )
 *    ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/QuestionData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class QuestionCreateAction
{
    use ActionTrait;
    protected QuestionCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param QuestionCreator $service The service
     */
    public function __construct(Responder $responder, QuestionCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
