<?php

namespace App\Action\TaskTrace;

use App\Action\Base\ActionTrait;
use App\Domain\TaskTrace\Service\TaskTraceCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Create a run or a step for the task.
 *
 * @OA\Post(
 *   path="/task/{taskId}/trace/",
 *   summary="Create a run or a step for the task.",
 *   tags={"Task"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/TaskTraceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class TaskTraceCreateAction
{
    use ActionTrait;

    protected TaskTraceCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param TaskTraceCreator $service The service
     */
    public function __construct(Responder $responder, TaskTraceCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
