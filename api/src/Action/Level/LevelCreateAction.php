<?php


namespace App\Action\Level;

use App\Action\Base\AuthorisationActionTrait;
use App\Domain\Level\Service\LevelCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new level for the specified task.
 *
 * @OA\Post(
 *   path="/task/{taskId}/level/",
 *   summary="Create a new level for the task.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *    @OA\RequestBody(
 *      required=true,
 *      @OA\MediaType(
 *          mediaType="application/json",
 *          @OA\Schema(ref="#/components/schemas/LevelData"),
 *      )
 *    ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/LevelData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelCreateAction
{
    use AuthorisationActionTrait;
    protected LevelCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelCreator $service The service
     */
    public function __construct(Responder $responder, LevelCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
