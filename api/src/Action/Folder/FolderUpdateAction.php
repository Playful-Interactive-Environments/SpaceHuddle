<?php

namespace App\Action\Folder;

use App\Action\Base\ActionTrait;
use App\Domain\Folder\Service\FolderUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a folder.
 *
 * @OA\Put(
 *   path="/folder/",
 *   summary="Update a folder.",
 *   tags={"Folder"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/FolderData")
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/FolderData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class FolderUpdateAction
{
    use ActionTrait;
    protected FolderUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param FolderUpdater $service The service
     */
    public function __construct(Responder $responder, FolderUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
