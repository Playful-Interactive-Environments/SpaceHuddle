<?php

namespace App\Action\Choice;

use App\Action\Base\ActionTrait;
use App\Domain\Choice\Service\ChoiceDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting a choice.
 *
 * @OA\Delete(
 *   path="/choice/{id}/",
 *   summary="Delete a choice.",
 *   tags={"Choice"},
 *   @OA\Parameter(in="path", name="id", description="ID of choice to delete", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChoiceDeleteAction
{
    use ActionTrait;
    protected ChoiceDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChoiceDeleter $service The service
     */
    public function __construct(Responder $responder, ChoiceDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
