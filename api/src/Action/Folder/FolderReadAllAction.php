<?php

namespace App\Action\Folder;

use App\Action\Base\AuthorisationActionTrait;
use App\Domain\Folder\Service\FolderReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the folders for the specified parent folder.
 *
 * @OA\Get(
 *   path="/parent/{parentId}/folders/",
 *   summary="List of all folders for the parent folder.",
 *   tags={"Folder"},
 *   @OA\Parameter(in="path", name="parentId", description="ID of the parent folder", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/FolderData"))
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 *
 * @OA\Get(
 *   path="/folders/",
 *   summary="List of all root folders of the logged-in user.",
 *   tags={"Folder"},
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/FolderData"))
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class FolderReadAllAction
{
    use AuthorisationActionTrait;
    protected FolderReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param FolderReader $service The service
     */
    public function __construct(Responder $responder, FolderReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
