<?php

namespace App\Action\IdeaTag;

use App\Action\Base\ActionTrait;
use App\Domain\IdeaTag\Service\IdeaTagUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a idea tag.
 *
 * @OA\Put(
 *   path="/idea_tag/",
 *   summary="Update a idea tag.",
 *   tags={"IdeaTag"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/IdeaTagData"),
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/IdeaTagData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class IdeaTagUpdateAction
{
    use ActionTrait;
    protected IdeaTagUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param IdeaTagUpdater $service The service
     */
    public function __construct(Responder $responder, IdeaTagUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
