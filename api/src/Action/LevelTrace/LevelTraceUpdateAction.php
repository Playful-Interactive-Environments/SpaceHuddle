<?php

namespace App\Action\LevelTrace;

use App\Action\Base\ActionTrait;
use App\Domain\LevelTrace\Service\LevelTraceUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a level trace.
 *
 * @OA\Put(
 *   path="/level/{levelId}/trace/",
 *   summary="Update the last trace of a authorized participant for a level.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="levelId", description="ID of the level", required=true),
 *     @OA\RequestBody(
 *       required=true,
 *       @OA\MediaType(
 *           mediaType="application/json",
 *           @OA\Schema(ref="#/components/schemas/LevelTraceData")
 *       )
 *     ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/LevelTraceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelTraceUpdateAction
{
    use ActionTrait;
    protected LevelTraceUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelTraceUpdater $service The service
     */
    public function __construct(Responder $responder, LevelTraceUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
