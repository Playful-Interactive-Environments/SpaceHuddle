<?php

namespace App\Action\Answer;

use App\Action\Base\ActionTrait;
use App\Domain\Answer\Service\AnswerReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the folders for the specified session.
 *
 * @OA\Get(
 *   path="/question/{questionId}/answers/",
 *   summary="List of all answers for the question.",
 *   tags={"Answer"},
 *   @OA\Parameter(in="path", name="questionId", description="ID of the question", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/AnswerData")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class AnswerReadAllAction
{
    use ActionTrait;
    protected AnswerReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param AnswerReader $service The service
     */
    public function __construct(Responder $responder, AnswerReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
