<?php

namespace App\Action\Level;

use App\Action\Base\ActionTrait;
use App\Domain\Level\Service\LevelDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting a level.
 *
 * @OA\Delete(
 *   path="/level/{id}/",
 *   summary="Delete a level.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="id", description="ID of level to delete", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelDeleteAction
{
    use ActionTrait;
    protected LevelDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelDeleter $service The service
     */
    public function __construct(Responder $responder, LevelDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
