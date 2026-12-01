<?php

namespace App\Action\LevelResult;

use App\Action\Base\ActionTrait;
use App\Domain\LevelResult\Service\LevelResultReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the results for the specified level.
 *
 * @OA\Get(
 *   path="/level/{levelId}/result/",
 *   summary="List of all results for the level.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="levelId", description="ID of the level", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/LevelResultData")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelResultReadAllAction
{
    use ActionTrait;
    protected LevelResultReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelResultReader $service The service
     */
    public function __construct(Responder $responder, LevelResultReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
