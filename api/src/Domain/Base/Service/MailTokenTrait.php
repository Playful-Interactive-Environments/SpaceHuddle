<?php

namespace App\Domain\Base\Service;

/**
 * Trait for sending e-mails which contain a link with a JWT (e.g. confirmation or invitation links).
 * The using class must provide the JwtAuth instance in the property $jwtAuth.
 */
trait MailTokenTrait
{
    use MailTrait;

    /**
     * Send a mail containing a link with a JWT.
     *
     * @param string $email The recipient
     * @param string $mailHeader The mail subject / header
     * @param string $mailBody The message
     * @param string $linkDisplayName The link text
     * @param string $linkTargetName The name of the link target in the application settings
     * @param string $action The token action
     * @return void
     */
    protected function sendMailWithTokenUrl(
        string $email,
        string $mailHeader,
        string $mailBody,
        string $linkDisplayName,
        string $linkTargetName,
        string $action,
    ): void {
        $jwt = $this->jwtAuth->createJwt(["action" => $action, "username" => $email]);
        $applicationSettings = (object)$this->settings()["application"];
        $url = $applicationSettings->baseUrl . $applicationSettings->$linkTargetName . $jwt;
        $this->smtpMail($email, $mailHeader, $mailBody, $mailBody, $url, $linkDisplayName);
    }
}
