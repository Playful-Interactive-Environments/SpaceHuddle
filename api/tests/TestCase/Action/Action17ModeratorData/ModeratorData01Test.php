<?php

namespace App\Test\TestCase\Action\Action17ModeratorData;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Moderator test data (participant.is_moderator, task.include_moderator, DELETE /task/{id}/moderator_data),
 * missionmap points (vote.points), input restriction and cleanup of orphaned media.
 */
class ModeratorData01Test extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Create an idea in a task (as moderator).
     *
     * @param string $taskId Task id
     * @return string Idea id
     */
    private function createIdea(string $taskId): string
    {
        [$status, $json] = $this->api(
            "POST",
            "/task/$taskId/idea/",
            ["keywords" => "php unit test idea", "description" => "moderator data"],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));

        return $json->id;
    }

    /**
     * Vote result of the idea in the task.
     *
     * @param string $taskId Task id
     * @param string $ideaId Idea id
     * @return object|null The result entry of the idea
     */
    private function voteResult(string $taskId, string $ideaId): ?object
    {
        [$status, $json] = $this->api("GET", "/task/$taskId/vote_result/", null, $this->moderatorToken());
        $this->assertSame(200, $status, json_encode($json));
        foreach ($json as $item) {
            if ($item->idea->id === $ideaId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Moderator votes are test data: they do not count until the task includes moderator data
     * and can be deleted.
     *
     * @return void
     */
    public function testModeratorVotes(): void
    {
        $brainstormingId = $this->createTask("BRAINSTORMING");
        $ideaId = $this->createIdea($brainstormingId);
        $votingId = $this->createTask("VOTING", ["input" => [["taskId" => $brainstormingId]]]);

        $participant = $this->newParticipant();
        [$status, $json] = $this->api(
            "POST",
            "/task/$votingId/vote/",
            ["ideaId" => $ideaId, "rating" => 3, "points" => 5, "parameter" => ["explanation" => "ok"]],
            $participant["token"]
        );
        $this->assertSame(201, $status, json_encode($json));
        $this->assertSame(5, $json->points);
        $this->assertFalse($json->avatar->isModerator);

        // moderators vote with their moderator participant
        [$status, $json] = $this->api(
            "POST",
            "/task/$votingId/vote/",
            ["ideaId" => $ideaId, "rating" => 5, "points" => 2],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));
        $this->assertTrue($json->avatar->isModerator);
        $moderatorParticipantId = $this->dbValue("SELECT participant_id FROM vote WHERE id = ?", [$json->id]);
        $this->assertSame(1, (int)$this->dbValue(
            "SELECT is_moderator FROM participant WHERE id = ?",
            [$moderatorParticipantId]
        ));

        // not counted by default
        $result = $this->voteResult($votingId, $ideaId);
        $this->assertNotNull($result);
        $this->assertSame(3, $result->ratingSum);
        $this->assertSame(1, $result->countParticipant);
        $this->assertSame(5, $result->pointsSum);
        [, $json] = $this->api(
            "GET",
            "/task/$votingId/vote_result_parameter/points/",
            null,
            $this->moderatorToken()
        );
        $this->assertSame(5, $json[0]->sum);

        // the list of votes contains all votes, marked by avatar.isModerator
        [$status, $json] = $this->api("GET", "/task/$votingId/votes/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertCount(2, $json);
        $this->assertCount(1, array_filter($json, fn ($vote) => $vote->avatar->isModerator));

        // participant count of the task without moderators
        [, $json] = $this->api("GET", "/topic/{$this->getFirstTopicId()}/tasks/", null, $this->moderatorToken());
        $task = array_values(array_filter($json, fn ($item) => $item->id === $votingId))[0];
        $this->assertSame(1, $task->participantCount);
        $this->assertFalse($task->includeModerator);

        // the moderator decides that moderator votes count
        [$status, $json] = $this->api(
            "PUT",
            "/task/",
            ["id" => $votingId, "includeModerator" => true],
            $this->moderatorToken()
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertTrue($json->includeModerator);
        $result = $this->voteResult($votingId, $ideaId);
        $this->assertSame(8, $result->ratingSum);
        $this->assertSame(2, $result->countParticipant);

        // participants can not delete moderator data
        [$status] = $this->api("DELETE", "/task/$votingId/moderator_data/", null, $participant["token"]);
        $this->assertSame(403, $status);

        [$status, $json] = $this->api("DELETE", "/task/$votingId/moderator_data/", null, $this->moderatorToken());
        $this->assertSame(200, $status, json_encode($json));
        $this->assertSame(1, $json->count);
        $result = $this->voteResult($votingId, $ideaId);
        $this->assertSame(3, $result->ratingSum);
        $this->assertSame(1, $result->countParticipant);
    }

    /**
     * Moderator task states and quiz choices are excluded from the statistics and deleted with the test data.
     *
     * @return void
     */
    public function testModeratorStateAndChoice(): void
    {
        $taskId = $this->createTask("INFORMATION", ["modules" => ["quiz"]]);
        [$status, $question] = $this->api(
            "POST",
            "/task/$taskId/question/",
            [
                "title" => "php unit test question",
                "answerType" => "singlechoice",
                "answers" => [["title" => "a", "isCorrect" => true]],
            ],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($question));

        $participant = $this->newParticipant();
        foreach ([$participant["token"], $this->moderatorToken()] as $token) {
            [$status, $json] = $this->api("PUT", "/task/$taskId/state/", ["points" => 4], $token);
            $this->assertSame(201, $status, json_encode($json));
            [$status, $json] = $this->api(
                "POST",
                "/question/$question->id/choice/",
                ["answers" => [$question->answers[0]->id]],
                $token
            );
            $this->assertSame(201, $status, json_encode($json));
        }

        [, $json] = $this->api("GET", "/topic/{$this->getFirstTopicId()}/state/", null, $this->moderatorToken());
        $stat = array_values(array_filter($json, fn ($item) => $item->taskId === $taskId))[0];
        $this->assertSame(1, $stat->participantCount);
        $this->assertEquals(4, $stat->pointsSum);

        [$status, $json] = $this->api("GET", "/task/$taskId/choices/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertCount(2, $json);

        [$status, $json] = $this->api("DELETE", "/task/$taskId/moderator_data/", null, $this->moderatorToken());
        $this->assertSame(200, $status, json_encode($json));
        $this->assertSame(2, $json->count);
        [, $json] = $this->api("GET", "/task/$taskId/choices/", null, $this->moderatorToken());
        $this->assertCount(1, $json);
        $this->assertFalse($json[0]->avatar->isModerator);
    }

    /**
     * Only tasks containing ideas can be used as input (except raffle, which uses the participants).
     *
     * @return void
     */
    public function testInputRestriction(): void
    {
        $quizId = $this->createTask("INFORMATION", ["modules" => ["quiz"]]);
        $gameId = $this->createTask("PLAYING", ["modules" => ["coolit"]]);
        $missionControlId = $this->createTask("INFORMATION", ["modules" => ["default"]]);
        $brainstormingId = $this->createTask("BRAINSTORMING");
        $topicId = $this->getFirstTopicId();

        foreach ([$quizId, $gameId] as $inputId) {
            [$status, $json] = $this->api(
                "POST",
                "/topic/$topicId/task/",
                ["taskType" => "VOTING", "name" => "invalid input", "input" => [["taskId" => $inputId]]],
                $this->moderatorToken()
            );
            $this->assertSame(422, $status, json_encode($json));
        }

        $votingId = $this->createTask("VOTING", ["input" => [
            ["taskId" => $brainstormingId],
            ["taskId" => $missionControlId],
        ]]);
        [$status, $json] = $this->api(
            "PUT",
            "/task/",
            ["id" => $votingId, "input" => [["taskId" => $quizId]]],
            $this->moderatorToken()
        );
        $this->assertSame(422, $status, json_encode($json));

        // raffle draws among the participants of quiz and game tasks
        $raffleId = $this->createTask("PLAYING", [
            "modules" => ["raffle"],
            "input" => [["taskId" => $quizId]],
        ]);
        [$status, $json] = $this->api(
            "PUT",
            "/task/",
            ["id" => $raffleId, "input" => [["taskId" => $gameId]]],
            $this->moderatorToken()
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertSame($gameId, $json->input[0]->taskId);
    }

    /**
     * Media of rows deleted by foreign key cascades (question of a deleted task) are deleted.
     *
     * @return void
     */
    public function testOrphanedMedia(): void
    {
        $taskId = $this->createTask("INFORMATION", ["modules" => ["quiz"]]);
        [$status, $question] = $this->api(
            "POST",
            "/task/$taskId/question/",
            ["title" => "php unit test question", "answerType" => "text"],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($question));
        [$status, $media] = $this->api(
            "POST",
            "/question/$question->id/media/",
            ["type" => "image", "url" => "https://example.org/orphan.png"],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($media));

        [$status] = $this->api("DELETE", "/task/$taskId/", null, $this->moderatorToken());
        $this->assertContains($status, [200, 201]);
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM media WHERE id = ?", [$media->id]));
    }
}
