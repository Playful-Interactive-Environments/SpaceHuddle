<?php

namespace App\Action\Level;

use App\Action\Base\ActionTrait;
use App\Domain\Level\Service\LevelSingleReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the detail data for the level with the specified id.
 *
 * @OA\Get(
 *   path="/level/{id}/",
 *   summary="Detail data for the level with the specified id.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="id", description="ID of level to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/LevelData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelReadSingleAction
{
    use ActionTrait;
    protected LevelSingleReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelSingleReader $service The service
     */
    public function __construct(Responder $responder, LevelSingleReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
