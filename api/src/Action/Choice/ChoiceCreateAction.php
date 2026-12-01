<?php


namespace App\Action\Choice;

use App\Action\Base\AuthorisationActionTrait;
use App\Domain\Choice\Service\ChoiceCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new choice for the specified question.
 *
 * @OA\Post(
 *   path="/question/{questionId}/choice/",
 *   summary="Create a new choice for the question.",
 *   tags={"Choice"},
 *   @OA\Parameter(in="path", name="questionId", description="ID of the question", required=true),
 *    @OA\RequestBody(
 *      required=true,
 *      @OA\MediaType(
 *          mediaType="application/json",
 *          @OA\Schema(ref="#/components/schemas/ChoiceData"),
 *      )
 *    ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/ChoiceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class ChoiceCreateAction
{
    use AuthorisationActionTrait;
    protected ChoiceCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param ChoiceCreator $service The service
     */
    public function __construct(Responder $responder, ChoiceCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
