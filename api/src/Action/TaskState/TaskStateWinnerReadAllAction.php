<?php

namespace App\Action\TaskState;

use App\Action\Base\ActionTrait;
use App\Domain\TaskState\Service\TaskStateWinnerReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the winners (e.g. raffle) of a task.
 *
 * @OA\Get(
 *   path="/task/{taskId}/winners/",
 *   summary="List of the winners of the task (task states with hasWon), visible to all session members.",
 *   tags={"Task State"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/TaskStateData")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class TaskStateWinnerReadAllAction
{
    use ActionTrait;
    protected TaskStateWinnerReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param TaskStateWinnerReader $service The service
     */
    public function __construct(Responder $responder, TaskStateWinnerReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
