<?php

namespace App\Action\Chat;

use App\Action\Base\ActionTrait;
use App\Domain\Chat\Service\ChatDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting a chat.
 *
 * @OA\Delete(
 *   path="/chat/{id}/",
 *   summary="Delete a chat.",
 *   tags={"Chat"},
 *   @OA\Parameter(in="path", name="id", description="ID of chat to delete", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChatDeleteAction
{
    use ActionTrait;
    protected ChatDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChatDeleter $service The service
     */
    public function __construct(Responder $responder, ChatDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
