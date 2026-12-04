<?php

namespace App\Action\Sync;

use App\Domain\Sync\Repository\SyncRepository;
use App\Responder\Responder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Change feed for the synchronisation of the frontends.
 *
 * @OA\Get(
 *   path="/sync/",
 *   summary="Scopes (session:{id}, topic:{id}, task:{id}) changed since the given revision.",
 *   tags={"Sync"},
 *   @OA\Parameter(in="query", name="since", description="revision of the last request", required=false,
 *     @OA\Schema(type="integer")),
 *   @OA\Response(response="200", description="Success",
 *     @OA\MediaType(
 *         mediaType="application/json",
 *         @OA\Schema(type="object",
 *           @OA\Property(property="revision", type="integer"),
 *           @OA\Property(property="changes", type="object", description="revision per changed scope"))
 *     )
 *   ),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class SyncReadAction
{
    protected Responder $responder;
    protected SyncRepository $repository;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param SyncRepository $repository The repository
     */
    public function __construct(Responder $responder, SyncRepository $repository)
    {
        $this->responder = $responder;
        $this->repository = $repository;
    }

    /**
     * Action.
     *
     * @param ServerRequestInterface $request The request
     * @param ResponseInterface $response The response
     * @return ResponseInterface The response
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $since = (int)($request->getQueryParams()["since"] ?? 0);
        $result = $this->repository->getChanges($request->getAttribute("authorisation"), $since);

        return $this->responder->withJson($response, $result);
    }
}
