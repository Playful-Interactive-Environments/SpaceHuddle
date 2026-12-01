<?php


namespace App\Action\Media;

use App\Action\Base\ActionTrait;
use App\Domain\Media\Service\MediaCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new media for the specified question.
 *
 * @OA\Post(
 *   path="/question/{questionId}/media/",
 *   summary="Create a new media for the question.",
 *   tags={"Media"},
 *   @OA\Parameter(in="path", name="questionId", description="ID of the question", required=true),
 *    @OA\RequestBody(
 *      required=true,
 *      @OA\MediaType(
 *          mediaType="application/json",
 *          @OA\Schema(ref="#/components/schemas/MediaData")
 *      )
 *    ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/MediaData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class MediaQuestionCreateAction
{
    use ActionTrait;
    protected MediaCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param MediaCreator $service The service
     */
    public function __construct(Responder $responder, MediaCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
