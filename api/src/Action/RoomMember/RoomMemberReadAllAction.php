<?php

namespace App\Action\RoomMember;

use App\Action\Base\ActionTrait;
use App\Domain\RoomMember\Service\RoomMemberReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the members for the specified room.
 *
 * @OA\Get(
 *   path="/room/{roomId}/members/",
 *   summary="List of all members for the room.",
 *   tags={"Room Member"},
 *   @OA\Parameter(in="path", name="roomId", description="ID of the room", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/AvatarData")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class RoomMemberReadAllAction
{
    use ActionTrait;
    protected RoomMemberReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param RoomMemberReader $service The service
     */
    public function __construct(Responder $responder, RoomMemberReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
