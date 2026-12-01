<?php

namespace App\Action\Chat;

use App\Action\Base\ActionTrait;
use App\Domain\Chat\Service\ChatReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the chats for the specified session.
 *
 * @OA\Get(
 *   path="/session/{sessionId}/chats/",
 *   summary="List of all chats for the session.",
 *   tags={"Chat"},
 *   @OA\Parameter(in="path", name="sessionId", description="ID of the session", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/ChatData"))
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChatReadAllAction
{
    use ActionTrait;
    protected ChatReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChatReader $service The service
     */
    public function __construct(Responder $responder, ChatReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
