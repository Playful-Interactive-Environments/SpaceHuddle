<?php

namespace App\Action\TaskState;

use App\Action\Base\ActionTrait;
use App\Domain\TaskState\Service\TaskStateReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the participant states for the specified task.
 *
 * @OA\Get(
 *   path="/task/{id}/state/",
 *   summary="List of all participant states for the task.",
 *   tags={"Task State"},
 *   @OA\Parameter(in="path", name="id", description="ID of the task", required=true),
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
class TaskStateReadAllAction
{
    use ActionTrait;
    protected TaskStateReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param TaskStateReader $service The service
     */
    public function __construct(Responder $responder, TaskStateReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
