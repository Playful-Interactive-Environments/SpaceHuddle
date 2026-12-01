<?php

namespace App\Action\TaskTrace;

use App\Action\Base\ActionTrait;
use App\Domain\TaskTrace\Service\TaskTraceRunReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * List of the runs (iterations) of the task.
 *
 * @OA\Get(
 *   path="/task/{taskId}/trace/runs/",
 *   summary="List of the runs (iterations) of the task.",
 *   tags={"Task"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/TaskTraceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class TaskTraceRunReadAllAction
{
    use ActionTrait;

    protected TaskTraceRunReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param TaskTraceRunReader $service The service
     */
    public function __construct(Responder $responder, TaskTraceRunReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
