<?php

namespace App\Action\LevelTrace;

use App\Action\Base\ActionTrait;
use App\Domain\LevelTrace\Service\LevelTraceLastReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the last trace for the specified level.
 *
 * @OA\Get(
 *   path="/level/{levelId}/trace/last/",
 *   summary="Read the last trace for the level.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="levelId", description="ID of level to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/LevelTraceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelTraceReadLastAction
{
    use ActionTrait;
    protected LevelTraceLastReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelTraceLastReader $service The service
     */
    public function __construct(Responder $responder, LevelTraceLastReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
