<?php

namespace App\Action\RoomMember;

use App\Action\Base\ActionTrait;
use App\Data\AuthorisationData;
use App\Domain\RoomMember\Service\RoomMemberUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating the members of a room.
 *
 * @OA\Put(
 *   path="/room/{roomId}/members/",
 *   summary="Update the members for a room.",
 *   tags={"Room Member"},
 *   @OA\Parameter(in="path", name="roomId", description="ID of the room", required=true),
 *    @OA\RequestBody(
 *      @OA\MediaType(
 *        mediaType="application/json",
 *        @OA\Schema(type="array",
 *          @OA\Items( type="string", example="uuid")
 *        )
 *      )
 *    ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/AvatarData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class RoomMemberUpdateAction
{
    use ActionTrait;
    protected RoomMemberUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param RoomMemberUpdater $service The service
     */
    public function __construct(Responder $responder, RoomMemberUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }

    /**
     * Execute specific service functionality.
     *
     * @param AuthorisationData $authorisation Authorisation token data
     * @param array $bodyData Form data from the request body
     * @param array $urlData Url parameter from the request
     * @return mixed service result
     */
    protected function executeService(
        AuthorisationData $authorisation,
        array $bodyData,
        array $urlData,
    ): mixed {
        // body: list of participant ids, or {"members": [participant ids]}
        $members = array_key_exists("members", $bodyData) ? $bodyData["members"] : $bodyData;

        return $this->service->service($authorisation, ["members" => $members], $urlData);
    }
}
