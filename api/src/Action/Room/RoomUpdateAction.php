<?php

namespace App\Action\Room;

use App\Action\Base\ActionTrait;
use App\Domain\Room\Service\RoomUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a room.
 *
 * @OA\Put(
 *   path="/room/",
 *   summary="Update a room.",
 *   tags={"Room"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/RoomData")
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/RoomData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class RoomUpdateAction
{
    use ActionTrait;
    protected RoomUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param RoomUpdater $service The service
     */
    public function __construct(Responder $responder, RoomUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
