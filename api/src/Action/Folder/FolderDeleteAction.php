<?php

namespace App\Action\Folder;

use App\Action\Base\ActionTrait;
use App\Domain\Folder\Service\FolderDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting a folder.
 *
 * @OA\Delete(
 *   path="/folder/{id}/",
 *   summary="Delete a folder.",
 *   tags={"Folder"},
 *   @OA\Parameter(in="path", name="id", description="ID of folder to delete", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class FolderDeleteAction
{
    use ActionTrait;
    protected FolderDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param FolderDeleter $service The service
     */
    public function __construct(Responder $responder, FolderDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
