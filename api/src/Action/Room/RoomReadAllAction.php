<?php

namespace App\Action\Room;

use App\Action\Base\ActionTrait;
use App\Domain\Room\Service\RoomReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the rooms for the specified session.
 *
 * @OA\Get(
 *   path="/session/{sessionId}/rooms/",
 *   summary="List of all rooms for the session.",
 *   tags={"Room"},
 *   @OA\Parameter(in="path", name="sessionId", description="ID of the session", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/RoomData"))
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class RoomReadAllAction
{
    use ActionTrait;
    protected RoomReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param RoomReader $service The service
     */
    public function __construct(Responder $responder, RoomReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
