<?php

namespace App\Action\Level;

use App\Action\Base\ActionTrait;
use App\Domain\Level\Service\LevelUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a level.
 *
 * @OA\Put(
 *   path="/level/",
 *   summary="Update a level.",
 *   tags={"Level"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/LevelData"),
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/LevelData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelUpdateAction
{
    use ActionTrait;
    protected LevelUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelUpdater $service The service
     */
    public function __construct(Responder $responder, LevelUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
