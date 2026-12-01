<?php

namespace App\Action\IdeaTag;

use App\Action\Base\ActionTrait;
use App\Domain\IdeaTag\Service\IdeaTagSingleReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the detail data for the idea tag with the specified id.
 *
 * @OA\Get(
 *   path="/idea_tag/{id}/",
 *   summary="Detail data for the idea tag with the specified id.",
 *   tags={"IdeaTag"},
 *   @OA\Parameter(in="path", name="id", description="ID of tag to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/IdeaTagData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class IdeaTagReadSingleAction
{
    use ActionTrait;
    protected IdeaTagSingleReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param IdeaTagSingleReader $service The service
     */
    public function __construct(Responder $responder, IdeaTagSingleReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
