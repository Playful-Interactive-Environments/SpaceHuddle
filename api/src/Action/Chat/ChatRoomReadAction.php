<?php

namespace App\Action\Chat;

use App\Action\Base\ActionTrait;
use App\Domain\Chat\Service\ChatRoomReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the chats for the specified room.
 *
 * @OA\Get(
 *   path="/room/{roomId}/chats/",
 *   summary="List of all chats for the room.",
 *   tags={"Chat"},
 *   @OA\Parameter(in="path", name="roomId", description="ID of the room", required=true),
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
class ChatRoomReadAction
{
    use ActionTrait;
    protected ChatRoomReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChatRoomReader $service The service
     */
    public function __construct(Responder $responder, ChatRoomReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
