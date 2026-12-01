<?php


namespace App\Action\Folder;

use App\Action\Base\AuthorisationActionTrait;
use App\Domain\Folder\Service\FolderCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new folder.
 *
 * @OA\Post(
 *   path="/folder/",
 *   summary="Create a new folder.",
 *   tags={"Folder"},
 *     @OA\RequestBody(
 *       required=true,
 *       @OA\MediaType(
 *           mediaType="application/json",
 *           @OA\Schema(ref="#/components/schemas/FolderData")
 *       )
 *     ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/FolderData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class FolderCreateAction
{
    use AuthorisationActionTrait;
    protected FolderCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param FolderCreator $service The service
     */
    public function __construct(Responder $responder, FolderCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
