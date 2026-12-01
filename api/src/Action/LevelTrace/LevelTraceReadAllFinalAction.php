<?php

namespace App\Action\LevelTrace;

use App\Action\Base\ActionTrait;
use App\Domain\LevelTrace\Service\LevelTraceFinalReader;
use App\Domain\LevelTrace\Service\LevelTraceReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all final traces for the specified level.
 *
 * @OA\Get(
 *   path="/level/{levelId}/trace/final/",
 *   summary="List of all final traces for the level.",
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
class LevelTraceReadAllFinalAction
{
    use ActionTrait;
    protected LevelTraceFinalReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelTraceFinalReader $service The service
     */
    public function __construct(Responder $responder, LevelTraceFinalReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
