<?php

namespace App\Test\Traits;

use App\Test\TestState;

/**
 * Participant Test Trait.
 */
trait ParticipantTestTrait
{
    use UserAccessTokenTrait {
        UserAccessTokenTrait::getAccessToken as private getUserAccessToken;
    }
    use UserTestTrait {
        UserTestTrait::getFirstSession as private getFirstUserSession;
    }

    /**
     * Get the first session entry from the database.
     *
     * @return object|null First entry
     */
    private function getFirstSession(): ?object
    {
        return $this->getFirstUserSession($this->getUserAccessToken());
    }

    /**
     * Determine access data.
     *
     * @param string|null $sessionKey Session key of the connecting session
     * @param string $ip IP of the participant device
     * @return object|null json data
     */
    protected function getAccess(
        ?string $sessionKey = null,
        string $ip = "localhost",
    ): ?object {
        if (is_null($sessionKey)) {
            $sessionKey = $this->getFirstSessionKey();
        }
        // The same participant is used for all tests of a session (the backend does not recognise
        // a participant by its IP), unless it was deleted in the meantime.
        $cacheKey = "$sessionKey|$ip";
        $cached = TestState::$participantAccess[$cacheKey] ?? null;
        if (is_object($cached) and isset($cached->participant->id)) {
            $statement = $this->getConnection()->prepare("SELECT COUNT(*) FROM participant WHERE id = ?");
            $statement->execute([$cached->participant->id]);
            if ((int)$statement->fetchColumn() > 0) {
                return $cached;
            }
        }

        $request = $this->createJsonRequest(
            "POST",
            "/participant/connect/",
            [
                "sessionKey" => $sessionKey,
                "ip" => $ip,
            ]
        );
        $response = $this->app->handle($request);
        $json = json_decode($response->getBody());
        if (is_object($json) and isset($json->participant->id)) {
            TestState::$participantAccess[$cacheKey] = $json;
        }

        return $json;
    }

    /**
     * Determine json token.
     *
     * @param string|null $sessionKey Session key of the connecting session
     * @param string $ip IP of the participant device
     * @return string|null json token
     */
    protected function getAccessToken(
        ?string $sessionKey = null,
        string $ip = "localhost",
    ): ?string {
        $json = $this->getAccess($sessionKey, $ip);
        $accessToken = "";
        if (property_exists($json, "token")) {
            $accessToken = $json->token->accessToken;
        }

        return $accessToken;
    }

    /**
     * Determine first task id.
     *
     * @return string|null json token
     */
    protected function getFirstBrowserKey(): ?string
    {
        $json = $this->getAccess();
        if (property_exists($json, "participant")) {
            return $json->participant->browserKey;
        }

        return null;
    }

    /**
     * Determine first topic id.
     *
     * @return string|null json token
     */
    protected function getFirstTopicId(): ?string
    {
        $result = $this->getFirstEntity(
            "participant/topics"
        );
        if (is_object($result) and property_exists($result, "id")) {
            return $result->id;
        }

        return "";
    }

    /**
     * Determine first task id.
     *
     * @return string|null json token
     */
    protected function getFirstBrainstormingTaskId(): ?string
    {
        $result = $this->getFirstEntity(
            "participant/tasks",
            condition: [
                "taskType" => "BRAINSTORMING",
            ]
        );
        if (is_object($result) and property_exists($result, "id")) {
            return $result->id;
        }

        return "";
    }

    /**
     * Determine first idea id.
     *
     * @return string|null json token
     */
    protected function getFirstIdeaId(): ?string
    {
        // v2: ideas are read and created per task (topic level endpoints were removed)
        $taskId = $this->getFirstBrainstormingTaskId();
        $result = $this->getFirstEntity(
            "task/$taskId/ideas",
            [
                "keywords" => "php unit test idea",
            ]
        );
        if (is_object($result) and property_exists($result, "id")) {
            return $result->id;
        }

        return "";
    }

    /**
     * Determine first vote id.
     *
     * @return string|null json token
     */
    protected function getFirstVotingTaskId(): ?string
    {
        // the voting task is created by the moderator (user token), participants can only vote
        $token = $this->getUserAccessToken();
        $session = $this->getFirstUserSession($token);
        $sessionId = is_object($session) ? $session->id : "";
        $topic = $this->getFirstEntity(
            "session/$sessionId/topics",
            ["title" => "php unit test topic", "description" => "create from unit test"],
            $token
        );
        $topicId = is_object($topic) ? $topic->id : "";
        $task = $this->getFirstEntity(
            "topic/$topicId/tasks",
            ["taskType" => "VOTING", "name" => "php unit test task"],
            $token,
            ["taskType" => "VOTING"]
        );

        return is_object($task) ? $task->id : "";
    }

    /**
     * Determine first vote id.
     *
     * @return string|null vote id
     */
    protected function getFirstVoteId(): ?string
    {
        $taskId = $this->getFirstVotingTaskId();
        $ideaId = $this->getFirstIdeaId();
        $result = $this->getFirstEntity(
            "task/$taskId/votes",
            [
                "ideaId" => $ideaId,
                "rating" => "2",
                "detailRating" => "2",
            ]
        );
        if (is_object($result) and property_exists($result, "id")) {
            return $result->id;
        }

        return "";
    }
}
