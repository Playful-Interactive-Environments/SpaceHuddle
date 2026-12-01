<?php


namespace App\Action\RoomMember;

use App\Action\Base\AuthorisationActionTrait;
use App\Domain\RoomMember\Service\RoomMemberCreatorOwn;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for add own participant to the specified room.
 *
 * @OA\Post(
 *   path="/room/{roomId}/authorized_participant/",
 *   summary="Add a own participant to the room.",
 *   tags={"Room Member"},
 *   @OA\Parameter(in="path", name="roomId", description="ID of the room", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/AvatarData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class RoomMemberCreateOwnAction
{
    use AuthorisationActionTrait;
    protected RoomMemberCreatorOwn $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param RoomMemberCreatorOwn $service The service
     */
    public function __construct(Responder $responder, RoomMemberCreatorOwn $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
