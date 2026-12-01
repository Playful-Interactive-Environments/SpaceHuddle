<?php


namespace App\Action\User;

use App\Domain\User\Service\UserUpdaterLanguage;
use App\Responder\Responder;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Action to change the language for the currently logged in user.
 *
 * @OA\Put(
 *   path="/user/language/{language}/",
 *   summary="Change the language of the logged-in user.",
 *   tags={"User"},
 *   @OA\Parameter(in="path", name="language", description="preferred language", required=true),
 *   @OA\Response(response="200", description="Success"),
 *   @OA\Response(response="404", description="Not Found"),
 *   security={{"api_key": {}}, {"bearerAuth": {}}}
 * )
 */
class UserChangeLanguageAction
{
    use UserSelfActionTrait;
    protected UserUpdaterLanguage $service;

    /**
     * The constructor.
     *
     * @param Responder $responder The responder
     * @param UserUpdaterLanguage $service The service
     */
    public function __construct(Responder $responder, UserUpdaterLanguage $service)
    {
        $this->setUp($responder);
        $this->service = $service;
        $this->successStatusCode = StatusCodeInterface::STATUS_CREATED;
    }
}
