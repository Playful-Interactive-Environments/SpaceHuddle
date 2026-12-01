<?php

namespace App\Action\TaskState;

use App\Action\Base\ActionTrait;
use App\Domain\TaskState\Service\TaskStateWinnerUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for marking a participant as winner of a task (e.g. raffle).
 *
 * @OA\Put(
 *   path="/task/{taskId}/winner/",
 *   summary="Set the win state of a participant for the task (moderators only).",
 *   tags={"Task State"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *     @OA\RequestBody(
 *       required=true,
 *       @OA\MediaType(
 *           mediaType="application/json",
 *           @OA\Schema(
 *             @OA\Property(property="participantId", type="string", example="uuid"),
 *             @OA\Property(property="hasWon", type="boolean", example=true),
 *             @OA\Property(property="parameter", type="object", format="json", example=null)
 *           )
 *       )
 *     ),
 *   @OA\Response(response="201", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/TaskStateData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class TaskStateWinnerUpdateAction
{
    use ActionTrait;
    protected TaskStateWinnerUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param TaskStateWinnerUpdater $service The service
     */
    public function __construct(Responder $responder, TaskStateWinnerUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
