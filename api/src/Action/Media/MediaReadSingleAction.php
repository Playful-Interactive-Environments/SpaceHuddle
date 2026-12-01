<?php

namespace App\Action\Media;

use App\Action\Base\ActionTrait;
use App\Domain\Media\Service\MediaSingleReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the detail data for the media with the specified id.
 *
 * @OA\Get(
 *   path="/media/{id}/",
 *   summary="Detail data for the media with the specified id.",
 *   tags={"Media"},
 *   @OA\Parameter(in="path", name="id", description="ID of media to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/MediaData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class MediaReadSingleAction
{
    use ActionTrait;
    protected MediaSingleReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param MediaSingleReader $service The service
     */
    public function __construct(Responder $responder, MediaSingleReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
