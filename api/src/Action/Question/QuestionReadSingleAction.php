<?php

namespace App\Action\Question;

use App\Action\Base\ActionTrait;
use App\Domain\Question\Service\QuestionSingleReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the detail data for the question with the specified id.
 *
 * @OA\Get(
 *   path="/question/{id}/",
 *   summary="Detail data for the question with the specified id.",
 *   tags={"Question"},
 *   @OA\Parameter(in="path", name="id", description="ID of question to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/QuestionData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class QuestionReadSingleAction
{
    use ActionTrait;
    protected QuestionSingleReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param QuestionSingleReader $service The service
     */
    public function __construct(Responder $responder, QuestionSingleReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
