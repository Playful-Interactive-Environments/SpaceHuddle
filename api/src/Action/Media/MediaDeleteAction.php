<?php

namespace App\Action\Media;

use App\Action\Base\ActionTrait;
use App\Domain\Media\Service\MediaDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting a media.
 *
 * @OA\Delete(
 *   path="/media/{id}/",
 *   summary="Delete a media.",
 *   tags={"Media"},
 *   @OA\Parameter(in="path", name="id", description="ID of media to delete", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class MediaDeleteAction
{
    use ActionTrait;
    protected MediaDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param MediaDeleter $service The service
     */
    public function __construct(Responder $responder, MediaDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
