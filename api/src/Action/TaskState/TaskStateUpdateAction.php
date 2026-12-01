<?php

namespace App\Action\TaskState;

use App\Action\Base\ActionTrait;
use App\Domain\TaskState\Service\TaskStateUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a task participant state.
 *
 * @OA\Put(
 *   path="/task/{taskId}/state/",
 *   summary="Update the state of a authorized participant for a task.",
 *   tags={"Task State"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *     @OA\RequestBody(
 *       required=true,
 *       @OA\MediaType(
 *           mediaType="application/json",
 *           @OA\Schema(ref="#/components/schemas/TaskStateData")
 *       )
 *     ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/TaskStateData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class TaskStateUpdateAction
{
    use ActionTrait;
    protected TaskStateUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param TaskStateUpdater $service The service
     */
    public function __construct(Responder $responder, TaskStateUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
