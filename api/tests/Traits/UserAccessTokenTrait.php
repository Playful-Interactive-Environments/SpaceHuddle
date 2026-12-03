<?php

namespace App\Test\Traits;

trait UserAccessTokenTrait
{
    /**
     * Determine json token.
     *
     * @param string $username Username of the authorised user
     * @param string $password Password of the authorised user
     * @param bool $createIfNotExists If true, a user is created with the specified data if this does not exist
     * @return string|null json token
     */
    protected function getAccessToken(
        string $username = "john.doe@fhooe.at",
        string $password = "Secret123!",
        bool $createIfNotExists = true,
    ): ?string {
        return $this->requestUserAccessToken($username, $password, $createIfNotExists);
    }

    /**
     * Determine json token of a user
     * (not overridden by other traits, e.g. ParticipantTestTrait::getAccessToken()).
     *
     * @param string $username Username of the authorised user
     * @param string $password Password of the authorised user
     * @param bool $createIfNotExists If true, a user is created with the specified data if this does not exist
     * @return string|null json token
     */
    protected function requestUserAccessToken(
        string $username = "john.doe@fhooe.at",
        string $password = "Secret123!",
        bool $createIfNotExists = true,
    ): ?string {
        $request = $this->createJsonRequest(
            "POST",
            "/user/login/",
            [
                "username" => $username,
                "password" => $password,
            ]
        );
        $response = $this->app->handle($request);
        $json = json_decode($response->getBody());
        $accessToken = "";
        if (property_exists($json, "accessToken")) {
            $accessToken = $json->accessToken;
        } elseif ($createIfNotExists) {
            $request = $this->createJsonRequest(
                "POST",
                "/user/register/",
                [
                    "username" => $username,
                    "password" => $password,
                    "passwordConfirmation" => $password,
                ]
            );
            $this->app->handle($request);
            // new users have to confirm their email before the first login
            $this->confirmUser($username);
            $accessToken = $this->requestUserAccessToken($username, $password, false);
        }

        return $accessToken;
    }

    /**
     * Mark a user as confirmed (replaces clicking the link in the confirmation mail).
     *
     * @param string $username Username (email)
     * @return void
     */
    protected function confirmUser(string $username): void
    {
        $this->getConnection()
            ->prepare("UPDATE `user` SET confirmed = 1 WHERE username = ?")
            ->execute([$username]);
    }
}
