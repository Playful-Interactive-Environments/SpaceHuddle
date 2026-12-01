<?php


namespace App\Action\Answer;

use App\Action\Base\ActionTrait;
use App\Domain\Answer\Service\AnswerCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new answer for the specified question.
 *
 * @OA\Post(
 *   path="/question/{questionId}/answer/",
 *   summary="Create a new answer for the question.",
 *   tags={"Answer"},
 *   @OA\Parameter(in="path", name="questionId", description="ID of the question", required=true),
 *    @OA\RequestBody(
 *      required=true,
 *      @OA\MediaType(
 *          mediaType="application/json",
 *          @OA\Schema(ref="#/components/schemas/AnswerData"),
 *      )
 *    ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/AnswerData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class AnswerCreateAction
{
    use ActionTrait;
    protected AnswerCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param AnswerCreator $service The service
     */
    public function __construct(Responder $responder, AnswerCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
