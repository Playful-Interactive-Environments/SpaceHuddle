<?php

namespace App\Action\Participant;

use App\Domain\Participant\Service\ParticipantUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a participant.
 *
 * @OA\Put(
 *   path="/participant/",
 *   summary="Update a participant.",
 *   tags={"Participant"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/ParticipantData")
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/ParticipantData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ParticipantUpdateAction
{
    use ParticipantSelfActionTrait;
    protected ParticipantUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ParticipantUpdater $service The service
     */
    public function __construct(Responder $responder, ParticipantUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_ACCEPTED;
    }
}
