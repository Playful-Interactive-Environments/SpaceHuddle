<?php

namespace App\Action\TaskTrace;

use App\Action\Base\ActionTrait;
use App\Domain\TaskTrace\Service\TaskTraceStepReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * List of the steps of the task.
 *
 * @OA\Get(
 *   path="/task/{taskId}/trace/steps/",
 *   summary="List of the steps of the task.",
 *   tags={"Task"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/TaskTraceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class TaskTraceStepReadAllAction
{
    use ActionTrait;

    protected TaskTraceStepReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param TaskTraceStepReader $service The service
     */
    public function __construct(Responder $responder, TaskTraceStepReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
