<?php

namespace App\Action\Choice;

use App\Action\Base\ActionTrait;
use App\Domain\Choice\Service\ChoiceSingleReader;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for reading the detail data for the choice with the specified id.
 *
 * @OA\Get(
 *   path="/choice/{id}/",
 *   summary="Detail data for the choice with the specified id.",
 *   tags={"Choice"},
 *   @OA\Parameter(in="path", name="id", description="ID of choice to return", required=true),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/ChoiceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChoiceReadSingleAction
{
    use ActionTrait;
    protected ChoiceSingleReader $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChoiceSingleReader $service The service
     */
    public function __construct(Responder $responder, ChoiceSingleReader $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_OK;
    }
}
