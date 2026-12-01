<?php

namespace App\Action\Media;

use App\Action\Base\ActionTrait;
use App\Domain\Media\Service\MediaReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the media data for the specified answer.
 *
 * @OA\Get(
 *   path="/answer/{answerId}/media/",
 *   summary="List of all media data for the answer.",
 *   tags={"Media"},
 *   @OA\Parameter(in="path", name="answerId", description="ID of the answer", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/MediaData"))
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class MediaAnswerReadAction
{
    use ActionTrait;
    protected MediaReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param MediaReader $service The service
     */
    public function __construct(Responder $responder, MediaReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
