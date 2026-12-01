<?php

namespace App\Action\LevelResult;

use App\Action\Base\ActionTrait;
use App\Domain\SessionRole\Service\SessionRoleUpdater;
use App\Domain\LevelResult\Service\LevelResultUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a level participant state.
 *
 * @OA\Put(
 *   path="/level/{levelId}/result/",
 *   summary="Update the state of a authorized participant for a level.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="levelId", description="ID of the level", required=true),
 *     @OA\RequestBody(
 *       required=true,
 *       @OA\MediaType(
 *           mediaType="application/json",
 *           @OA\Schema(ref="#/components/schemas/LevelResultData")
 *       )
 *     ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/LevelResultData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelResultUpdateAction
{
    use ActionTrait;
    protected LevelResultUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelResultUpdater $service The service
     */
    public function __construct(Responder $responder, LevelResultUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
