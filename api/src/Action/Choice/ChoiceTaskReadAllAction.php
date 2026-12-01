<?php

namespace App\Action\Choice;

use App\Action\Base\ActionTrait;
use App\Domain\Choice\Service\ChoiceTaskReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the folders for the specified session.
 *
 * @OA\Get(
 *   path="/task/{taskId}/choices/",
 *   summary="List of all choices for the question.",
 *   tags={"Choice"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/ChoiceData")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChoiceTaskReadAllAction
{
    use ActionTrait;
    protected ChoiceTaskReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChoiceTaskReader $service The service
     */
    public function __construct(Responder $responder, ChoiceTaskReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
