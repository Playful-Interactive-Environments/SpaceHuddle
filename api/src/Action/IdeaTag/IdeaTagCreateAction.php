<?php


namespace App\Action\IdeaTag;

use App\Action\Base\AuthorisationActionTrait;
use App\Domain\IdeaTag\Service\IdeaTagCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new tag for the specified idea.
 *
 * @OA\Post(
 *   path="/idea/{ideaId}/tag/",
 *   summary="Create a new tag for the idea.",
 *   tags={"IdeaTag"},
 *   @OA\Parameter(in="path", name="ideaId", description="ID of the idea", required=true),
 *    @OA\RequestBody(
 *      required=true,
 *      @OA\MediaType(
 *          mediaType="application/json",
 *          @OA\Schema(ref="#/components/schemas/IdeaTagData"),
 *      )
 *    ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/IdeaTagData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class IdeaTagCreateAction
{
    use AuthorisationActionTrait;
    protected IdeaTagCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param IdeaTagCreator $service The service
     */
    public function __construct(Responder $responder, IdeaTagCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
