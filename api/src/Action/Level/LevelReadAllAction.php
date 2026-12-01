<?php

namespace App\Action\Level;

use App\Action\Base\ActionTrait;
use App\Domain\Level\Service\LevelReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the levels for the specified task.
 *
 * @OA\Get(
 *   path="/task/{taskId}/levels/",
 *   summary="List of all levels for the task.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/LevelData")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelReadAllAction
{
    use ActionTrait;
    protected LevelReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelReader $service The service
     */
    public function __construct(Responder $responder, LevelReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
