<?php

namespace App\Action\TaskTrace;

use App\Action\Base\ActionTrait;
use App\Domain\TaskTrace\Service\TaskTraceUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Update a run or a step of the task.
 *
 * @OA\Put(
 *   path="/task/{taskId}/trace/",
 *   summary="Update a run or a step of the task.",
 *   tags={"Task"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/TaskTraceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class TaskTraceUpdateAction
{
    use ActionTrait;

    protected TaskTraceUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param TaskTraceUpdater $service The service
     */
    public function __construct(Responder $responder, TaskTraceUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
