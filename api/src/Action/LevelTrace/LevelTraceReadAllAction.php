<?php

namespace App\Action\LevelTrace;

use App\Action\Base\ActionTrait;
use App\Domain\LevelTrace\Service\LevelTraceReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the traces for the specified level.
 *
 * @OA\Get(
 *   path="/level/{levelId}/trace/",
 *   summary="List of all traces for the level.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="levelId", description="ID of the level", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/LevelTraceData")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelTraceReadAllAction
{
    use ActionTrait;
    protected LevelTraceReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelTraceReader $service The service
     */
    public function __construct(Responder $responder, LevelTraceReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
