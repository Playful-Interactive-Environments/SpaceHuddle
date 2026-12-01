<?php

namespace App\Action\IdeaTag;

use App\Action\Base\ActionTrait;
use App\Domain\IdeaTag\Service\IdeaTagDeleter;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for deleting a idea tag.
 *
 * @OA\Delete(
 *   path="/idea_tag/{id}/",
 *   summary="Delete a idea tag.",
 *   tags={"IdeaTag"},
 *   @OA\Parameter(in="path", name="id", description="ID of idea tag to delete", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class IdeaTagDeleteAction
{
    use ActionTrait;
    protected IdeaTagDeleter $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param IdeaTagDeleter $service The service
     */
    public function __construct(Responder $responder, IdeaTagDeleter $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
