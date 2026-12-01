<?php

namespace App\Action\Session;

use App\Action\Base\ActionTrait;
use App\Domain\Session\Service\SessionTagReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action to read a list of all used tags.
 *
 * @OA\Get(
 *   path="/sessions/tags",
 *   summary="List of all used session tags.",
 *   tags={"Session"},
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="array", @OA\Items(type="string")),
 *     )
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class SessionTagReadAction
{
    use ActionTrait;
    protected SessionTagReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param SessionTagReader $service The service
     */
    public function __construct(Responder $responder, SessionTagReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
