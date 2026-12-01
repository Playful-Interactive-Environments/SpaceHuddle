<?php

namespace App\Action\Room;

use App\Action\Base\ActionTrait;
use App\Domain\Room\Service\RoomSingleReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the detail data for the room with the specified id.
 *
 * @OA\Get(
 *   path="/room/{id}/",
 *   summary="Detail data for the room with the specified id.",
 *   tags={"Room"},
 *   @OA\Parameter(in="path", name="id", description="ID of room to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/RoomData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class RoomReadSingleAction
{
    use ActionTrait;
    protected RoomSingleReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param RoomSingleReader $service The service
     */
    public function __construct(Responder $responder, RoomSingleReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
