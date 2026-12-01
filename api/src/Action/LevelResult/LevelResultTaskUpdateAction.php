<?php

namespace App\Action\LevelResult;

use App\Action\Base\ActionTrait;
use App\Domain\SessionRole\Service\SessionRoleUpdater;
use App\Domain\LevelResult\Service\LevelResultTaskUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a level participant state.
 *
 * @OA\Put(
 *   path="/task/{taskId}/level_result/",
 *   summary="Update the state of a authorized participant for a level.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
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
class LevelResultTaskUpdateAction
{
    use ActionTrait;
    protected LevelResultTaskUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelResultTaskUpdater $service The service
     */
    public function __construct(Responder $responder, LevelResultTaskUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
