<?php

namespace App\Action\RoomMember;

use App\Action\Base\ActionTrait;
use App\Domain\RoomMember\Service\RoomMemberDeleterOwn;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting members.
 *
 * @OA\Delete(
 *   path="/room/{roomId}/authorized_participant/",
 *   summary="Remove member from a room.",
 *   tags={"Room Member"},
 *   @OA\Parameter(in="path", name="roomId", description="ID of the room", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class RoomMemberDeleteOwnAction
{
    use ActionTrait;
    protected RoomMemberDeleterOwn $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param RoomMemberDeleterOwn $service The service
     */
    public function __construct(Responder $responder, RoomMemberDeleterOwn $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
