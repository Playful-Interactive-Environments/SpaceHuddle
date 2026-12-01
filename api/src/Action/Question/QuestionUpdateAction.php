<?php

namespace App\Action\Question;

use App\Action\Base\ActionTrait;
use App\Domain\Question\Service\QuestionUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a question.
 *
 * @OA\Put(
 *   path="/question/",
 *   summary="Update a question.",
 *   tags={"Question"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/QuestionData"),
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/QuestionData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class QuestionUpdateAction
{
    use ActionTrait;
    protected QuestionUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param QuestionUpdater $service The service
     */
    public function __construct(Responder $responder, QuestionUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
