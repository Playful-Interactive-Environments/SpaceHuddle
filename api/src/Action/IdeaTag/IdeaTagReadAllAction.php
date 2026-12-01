<?php

namespace App\Action\IdeaTag;

use App\Action\Base\ActionTrait;
use App\Domain\IdeaTag\Service\IdeaTagReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading a list of all the tags for the specified idea.
 *
 * @OA\Get(
 *   path="/idea/{ideaId}/tags/",
 *   summary="List of all tags for the idea.",
 *   tags={"IdeaTag"},
 *   @OA\Parameter(in="path", name="ideaId", description="ID of the idea", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/IdeaTagData")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class IdeaTagReadAllAction
{
    use ActionTrait;
    protected IdeaTagReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param IdeaTagReader $service The service
     */
    public function __construct(Responder $responder, IdeaTagReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
