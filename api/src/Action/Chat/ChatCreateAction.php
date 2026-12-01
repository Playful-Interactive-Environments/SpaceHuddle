<?php


namespace App\Action\Chat;

use App\Action\Base\ActionTrait;
use App\Action\Base\AuthorisationActionTrait;
use App\Domain\Chat\Service\ChatCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new chat for the specified session.
 *
 * @OA\Post(
 *   path="/session/{sessionId}/chat/",
 *   summary="Create a new chat for the session.",
 *   tags={"Chat"},
 *   @OA\Parameter(in="path", name="sessionId", description="ID of the session", required=true),
 *     @OA\RequestBody(
 *       required=true,
 *       @OA\MediaType(
 *           mediaType="application/json",
 *           @OA\Schema(ref="#/components/schemas/ChatData")
 *       )
 *     ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/ChatData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChatCreateAction
{
    use AuthorisationActionTrait;
    protected ChatCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChatCreator $service The service
     */
    public function __construct(Responder $responder, ChatCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
