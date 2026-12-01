<?php

namespace App\Action\Choice;

use App\Action\Base\ActionTrait;
use App\Domain\Choice\Service\ChoiceUpdater;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for updating a choice.
 *
 * @OA\Put(
 *   path="/choice/",
 *   summary="Update a choice.",
 *   tags={"Choice"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(ref="#/components/schemas/ChoiceData"),
 *     )
 *   ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/ChoiceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChoiceUpdateAction
{
    use ActionTrait;
    protected ChoiceUpdater $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChoiceUpdater $service The service
     */
    public function __construct(Responder $responder, ChoiceUpdater $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
