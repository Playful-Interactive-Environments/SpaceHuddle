<?php

namespace App\Action\Room;

use App\Action\Base\ActionTrait;
use App\Domain\Room\Service\RoomDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting a room.
 *
 * @OA\Delete(
 *   path="/room/{id}/",
 *   summary="Delete a room.",
 *   tags={"Room"},
 *   @OA\Parameter(in="path", name="id", description="ID of room to delete", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class RoomDeleteAction
{
    use ActionTrait;
    protected RoomDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param RoomDeleter $service The service
     */
    public function __construct(Responder $responder, RoomDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
