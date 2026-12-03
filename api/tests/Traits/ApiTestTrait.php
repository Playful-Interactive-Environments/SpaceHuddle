<?php

namespace App\Test\Traits;

/**
 * Helpers for API scenario tests (v2 domains): requests with explicit tokens and test data setup.
 * Use together with AppTestTrait and UserTestTrait.
 */
trait ApiTestTrait
{
    /**
     * Execute a JSON request.
     *
     * @param string $method HTTP method
     * @param string $url Url (without base path)
     * @param array<string, mixed>|null $body JSON body
     * @param string|null $token JWT (no Authorization header if null)
     * @return array{0: int, 1: mixed} Status code and decoded JSON body
     */
    protected function api(string $method, string $url, ?array $body = null, ?string $token = null): array
    {
        $request = $this->createJsonRequest($method, $url, $body);
        if ($token) {
            $request = $request->withHeader("Authorization", "Bearer $token");
        }
        $response = $this->app->handle($request);

        return [$response->getStatusCode(), json_decode((string)$response->getBody())];
    }

    /**
     * Token of the moderator (owner of the test session).
     *
     * @return string JWT
     */
    protected function moderatorToken(): string
    {
        return (string)$this->getAccessToken();
    }

    /**
     * Connect a new participant to the test session.
     *
     * @return array{token: string, id: string} JWT and participant id
     */
    protected function newParticipant(): array
    {
        [$status, $json] = $this->api(
            "POST",
            "/participant/connect/",
            ["sessionKey" => $this->getFirstSessionKey(), "ip" => "localhost"]
        );
        $this->assertSame(202, $status, "participant connect failed");

        return ["token" => $json->token->accessToken, "id" => $json->participant->id];
    }

    /**
     * Create a task in the test topic (as moderator).
     *
     * @param string $taskType Task type
     * @param array<string, mixed> $data Additional task data
     * @return string Task id
     */
    protected function createTask(string $taskType, array $data = []): string
    {
        $topicId = $this->getFirstTopicId();
        [$status, $json] = $this->api(
            "POST",
            "/topic/$topicId/task/",
            array_merge(["taskType" => $taskType, "name" => "php unit test $taskType"], $data),
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, "task create failed: " . json_encode($json));

        return $json->id;
    }

    /**
     * Read a single value from the database.
     *
     * @param string $sql SQL with ? placeholders
     * @param array<int, mixed> $parameter Values
     * @return mixed The first column of the first row
     */
    protected function dbValue(string $sql, array $parameter = []): mixed
    {
        $statement = $this->getConnection()->prepare($sql);
        $statement->execute($parameter);

        return $statement->fetchColumn();
    }
}
