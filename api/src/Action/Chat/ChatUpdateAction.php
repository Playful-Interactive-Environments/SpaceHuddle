<?php

namespace App\Action\Chat;

use App\Action\Base\ActionTrait;
use App\Domain\Chat\Service\ChatUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a chat.
 *
 * @OA\Put(
 *   path="/chat/",
 *   summary="Update a chat.",
 *   tags={"Chat"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/ChatData")
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/ChatData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChatUpdateAction
{
    use ActionTrait;
    protected ChatUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChatUpdater $service The service
     */
    public function __construct(Responder $responder, ChatUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
