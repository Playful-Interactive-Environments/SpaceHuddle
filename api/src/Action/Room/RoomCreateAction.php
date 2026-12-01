<?php


namespace App\Action\Room;

use App\Action\Base\ActionTrait;
use App\Domain\Room\Service\RoomCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new room for the specified session.
 *
 * @OA\Post(
 *   path="/session/{sessionId}/room/",
 *   summary="Create a new room for the session.",
 *   tags={"Room"},
 *   @OA\Parameter(in="path", name="sessionId", description="ID of the session", required=true),
 *     @OA\RequestBody(
 *       required=true,
 *       @OA\MediaType(
 *           mediaType="application/json",
 *           @OA\Schema(ref="#/components/schemas/RoomData")
 *       )
 *     ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/RoomData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class RoomCreateAction
{
    use ActionTrait;
    protected RoomCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param RoomCreator $service The service
     */
    public function __construct(Responder $responder, RoomCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
