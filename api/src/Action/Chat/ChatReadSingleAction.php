<?php

namespace App\Action\Chat;

use App\Action\Base\ActionTrait;
use App\Domain\Chat\Service\ChatSingleReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the detail data for the chat with the specified id.
 *
 * @OA\Get(
 *   path="/chat/{id}/",
 *   summary="Detail data for the chat with the specified id.",
 *   tags={"Chat"},
 *   @OA\Parameter(in="path", name="id", description="ID of chat to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/ChatData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChatReadSingleAction
{
    use ActionTrait;
    protected ChatSingleReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChatSingleReader $service The service
     */
    public function __construct(Responder $responder, ChatSingleReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
