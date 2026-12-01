<?php

namespace App\Action\Folder;

use App\Action\Base\ActionTrait;
use App\Domain\Folder\Service\FolderSingleReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the detail data for the folder with the specified id.
 *
 * @OA\Get(
 *   path="/folder/{id}/",
 *   summary="Detail data for the folder with the specified id.",
 *   tags={"Folder"},
 *   @OA\Parameter(in="path", name="id", description="ID of folder to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/FolderData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class FolderReadSingleAction
{
    use ActionTrait;
    protected FolderSingleReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param FolderSingleReader $service The service
     */
    public function __construct(Responder $responder, FolderSingleReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
