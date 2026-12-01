<?php


namespace App\Action\LevelTrace;

use App\Action\Base\AuthorisationActionTrait;
use App\Domain\LevelTrace\Service\LevelTraceCreator;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action for creating a new trace for the specified level.
 *
 * @OA\Post(
 *   path="/level/{levelId}/trace/",
 *   summary="Create a new trace for the level.",
 *   tags={"Level"},
 *   @OA\Parameter(in="path", name="levelId", description="ID of the level", required=true),
 *     @OA\RequestBody(
 *       required=true,
 *       @OA\MediaType(
 *           mediaType="application/json",
 *           @OA\Schema(ref="#/components/schemas/LevelTraceData")
 *       )
 *     ),
 *   @OA\Response(response="200", description="Success",
 *     @OA\JsonContent(ref="#/components/schemas/LevelTraceData"),
 *   ),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class LevelTraceCreateAction
{
    use AuthorisationActionTrait;
    protected LevelTraceCreator $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param LevelTraceCreator $service The service
     */
    public function __construct(Responder $responder, LevelTraceCreator $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
