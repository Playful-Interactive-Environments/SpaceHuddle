<?php

namespace App\Action\Task;

use App\Action\Base\ActionTrait;
use App\Domain\Task\Service\TaskModeratorDataDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting the test data of moderators of a task.
 *
 * @OA\Delete(
 *   path="/task/{taskId}/moderator_data/",
 *   summary="Delete the test data of all moderators (votes, choices, level traces and results, task states)
 *     of the task. Ideas are not deleted.",
 *   tags={"Task"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(
 *       @OA\Property(property="state", type="string", example="Success"),
 *       @OA\Property(property="message", type="string"),
 *       @OA\Property(property="count", type="integer", example=3)
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class TaskModeratorDataDeleteAction
{
    use ActionTrait;
    protected TaskModeratorDataDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param TaskModeratorDataDeleter $service The service
     */
    public function __construct(Responder $responder, TaskModeratorDataDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
