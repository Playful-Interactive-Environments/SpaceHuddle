<?php

namespace App\Action\Answer;

use App\Action\Base\ActionTrait;
use App\Domain\Answer\Service\AnswerSingleReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the detail data for the answer with the specified id.
 *
 * @OA\Get(
 *   path="/answer/{id}/",
 *   summary="Detail data for the answer with the specified id.",
 *   tags={"Answer"},
 *   @OA\Parameter(in="path", name="id", description="ID of answer to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/AnswerData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class AnswerReadSingleAction
{
    use ActionTrait;
    protected AnswerSingleReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param AnswerSingleReader $service The service
     */
    public function __construct(Responder $responder, AnswerSingleReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
