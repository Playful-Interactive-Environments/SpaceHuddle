<?php

namespace App\Test\TestCase\Action\Action05Participant;

use App\Test\Traits\AppTestTrait;
use App\Test\Traits\ParticipantTestTrait;
use Fig\Http\Message\StatusCodeInterface;
use PHPUnit\Framework\TestCase;

/**
 * Test.
 *
 * @coversDefaultClass \App\Action\Participant\ParticipantUpdateAction
 */
class Participant06UpdateActionTest extends TestCase
{
    use AppTestTrait, ParticipantTestTrait {
        ParticipantTestTrait::getAccessToken insteadof AppTestTrait;
    }

    /**
     * Test: the logged-in participant changes nickname and language (v2: PUT /participant instead of /participant/state).
     *
     * @return void
     */
    public function testUpdateParticipant(): void
    {
        $request = $this->createJsonRequest(
            "PUT",
            "/participant/",
            [
                "nickname" => "php unit test participant",
                "language" => "de"
            ]
        );

        $request = $this->withJwtAuth($request);
        $response = $this->app->handle($request);

        // Check response
        $this->assertSame(StatusCodeInterface::STATUS_ACCEPTED, $response->getStatusCode());
        $this->assertJsonContentType($response);

        // Check database
        $this->assertSame(
            1,
            (int)$this->getConnection()
                ->query("SELECT COUNT(*) FROM participant WHERE nickname = 'php unit test participant'")
                ->fetchColumn()
        );
    }

    /**
     * Test: only the nickname is changed, the language stays (partial update).
     *
     * @return void
     */
    public function testUpdateParticipantPartial(): void
    {
        // same participant for both requests
        $token = $this->getAccessToken();
        $request = $this->createJsonRequest("PUT", "/participant/", ["language" => "de"]);
        $this->app->handle($this->withJwtAuth($request, $token));

        $request = $this->createJsonRequest(
            "PUT",
            "/participant/",
            [
                "nickname" => "php unit test participant 2"
            ]
        );

        $request = $this->withJwtAuth($request, $token);
        $response = $this->app->handle($request);

        $this->assertSame(StatusCodeInterface::STATUS_ACCEPTED, $response->getStatusCode());
        $row = $this->getConnection()
            ->query("SELECT nickname, language FROM participant WHERE nickname = 'php unit test participant 2'")
            ->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame(["nickname" => "php unit test participant 2", "language" => "de"], $row);
    }
}
