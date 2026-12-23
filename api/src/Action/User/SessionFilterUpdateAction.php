<?php

namespace App\Action\User;

use App\Action\Base\ActionTrait;
use App\Domain\User\Service\SessionFilterUpdater;
use App\Responder\Responder;

/**
 * Action to store the session filter of the currently logged in user.
 *
 * @OA\Put(
 *   path="/user/session_filter/",
 *   summary="Store the filter of the session overview. Replaces the whole filter, missing values get their default.",
 *   tags={"User"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/SessionFilterData")
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/SessionFilterData"),
 *   ),
 *   @OA\Response(response="401", description="Not logged in"),
 *   @OA\Response(response="403", description="Not logged in as user"),
 *   @OA\Response(response="422", description="NotValid (field: name of the invalid value)"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class SessionFilterUpdateAction
{
    use ActionTrait;
    protected SessionFilterUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param SessionFilterUpdater $service The service
     */
    public function __construct(Responder $responder, SessionFilterUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
    }
}
