<?php

namespace App\Action\User;

use App\Action\Base\ActionTrait;
use App\Domain\User\Service\SessionFilterReader;
use App\Responder\Responder;

/**
 * Action to read the session filter of the currently logged in user.
 *
 * @OA\Get(
 *   path="/user/session_filter/",
 *   summary="Last used filter of the session overview of the logged-in user (default values if none is stored).",
 *   tags={"User"},
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/SessionFilterData"),
 *   ),
 *   @OA\Response(response="401", description="Not logged in"),
 *   @OA\Response(response="403", description="Not logged in as user"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class SessionFilterReadAction
{
    use ActionTrait;
    protected SessionFilterReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param SessionFilterReader $service The service
     */
    public function __construct(Responder $responder, SessionFilterReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
    }
}
