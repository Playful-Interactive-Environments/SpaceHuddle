<?php

namespace App\Action\Idea;

use App\Action\Base\AuthorisationActionTrait;
use App\Domain\Idea\Service\IdeaCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new idea for the specified task.
 *
 * @OA\Post(
 *   path="/task/{taskId}/idea/",
 *   summary="Create a new idea for the task.",
 *   tags={"Idea"},
 *   @OA\Parameter(in="path", name="taskId", description="ID of the task", required=true),
 *     @OA\RequestBody(
 *       required=true,
 *       @OA\MediaType(
 *           mediaType="application/json",
 *           @OA\Schema(ref="#/components/schemas/IdeaData")
 *       )
 *     ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/IdeaData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class IdeaCreateAction
{
    use AuthorisationActionTrait;
    protected IdeaCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param IdeaCreator $service The service
     */
    public function __construct(Responder $responder, IdeaCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }

}
