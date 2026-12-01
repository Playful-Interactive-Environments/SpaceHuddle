<?php

namespace App\Test\TestCase\Action\Action14Quiz;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Questions, answers, choices (quiz family) and media of questions.
 *
 * @coversDefaultClass \App\Action\Question\QuestionCreateAction
 */
class Quiz01QuestionChoiceTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Create a question with answers as moderator.
     * @param string $taskId Task id
     * @return object The question
     */
    private function createQuestion(string $taskId): object
    {
        [$status, $json] = $this->api(
            "POST",
            "/task/$taskId/question/",
            [
                "title" => "php unit test question",
                "answerType" => "singlechoice",
                "hasCorrectAnswer" => true,
                "parameter" => ["defaultQuestionTime" => 30],
                "answers" => [
                    ["title" => "right", "isCorrect" => true],
                    ["title" => "wrong", "isCorrect" => false],
                ]
            ],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));
        return $json;
    }

    /**
     * Question with answers, partial update and dependence answer.
     * @return void
     */
    public function testQuestion(): void
    {
        $taskId = $this->createTask("INFORMATION");
        $question = $this->createQuestion($taskId);
        $this->assertCount(2, $question->answers);
        $this->assertTrue($question->answers[0]->isCorrect);
        $this->assertSame($question->id, $question->answers[0]->questionId);
        $this->assertSame(30, $question->parameter->defaultQuestionTime);

        [$status, $json] = $this->api(
            "PUT",
            "/question/",
            ["id" => $question->id, "dependenceAnswer" => "yes"],
            $this->moderatorToken()
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertSame("yes", $json->dependenceAnswer);
        $this->assertSame("php unit test question", $json->title);
        $this->assertTrue($json->hasCorrectAnswer);

        // the active question of the task (moderated quiz flow)
        [$status, $json] = $this->api(
            "PUT",
            "/task/",
            ["id" => $taskId, "activeQuestionId" => $question->id],
            $this->moderatorToken()
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertSame($question->id, $json->activeQuestionId);
    }

    /**
     * Choices of participants and moderators; chosen answers with rating; deletion cascades.
     * @return void
     */
    public function testChoice(): void
    {
        $taskId = $this->createTask("INFORMATION");
        $question = $this->createQuestion($taskId);
        $right = $question->answers[0]->id;
        $wrong = $question->answers[1]->id;
        $participant = $this->newParticipant();

        // chosen answer
        [$status, $choice] = $this->api(
            "POST",
            "/question/$question->id/choice/",
            ["answers" => [["id" => $right, "rating" => 1]], "isCorrect" => true, "points" => 10],
            $participant["token"]
        );
        $this->assertSame(201, $status, json_encode($choice));
        $this->assertSame($participant["id"], $choice->participantId);
        $this->assertCount(1, $choice->answers);
        $this->assertSame(1, $choice->answers[0]->rating);
        $this->assertTrue($choice->isCorrect);

        // change the chosen answer, points stay
        [$status, $json] = $this->api(
            "PUT",
            "/choice/",
            ["id" => $choice->id, "answers" => [$wrong], "isCorrect" => false],
            $participant["token"]
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertSame($wrong, $json->answers[0]->id);
        $this->assertFalse($json->isCorrect);
        $this->assertSame(10, $json->points);

        // free answer with the v1 compatible field "answer"
        [$status, $json] = $this->api(
            "POST",
            "/question/$question->id/choice/",
            ["answer" => "42"],
            $this->newParticipant()["token"]
        );
        $this->assertSame(201, $status, json_encode($json));
        $this->assertSame("42", $json->value);

        // moderators answer with their moderator participant
        [$status, $json] = $this->api(
            "POST",
            "/question/$question->id/choice/",
            ["value" => "moderator"],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));

        // participants only see their own choices, the moderator sees all
        [$status, $json] = $this->api("GET", "/question/$question->id/choices/", null, $participant["token"]);
        $this->assertSame(200, $status);
        $this->assertCount(1, $json);
        [$status, $json] = $this->api("GET", "/question/$question->id/choices/", null, $this->moderatorToken());
        $this->assertCount(3, $json);

        // deleting the question removes answers and choices
        [$status] = $this->api("DELETE", "/question/$question->id/", null, $this->moderatorToken());
        $this->assertContains($status, [200, 201]);
        $this->assertSame(0, (int)$this->dbValue(
            "SELECT COUNT(*) FROM choice_question WHERE question_id = ?",
            [$question->id]
        ));
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM answer WHERE question_id = ?", [$question->id]));
    }

    /**
     * Media of a question and of an idea; participants may only change their own avatar.
     * @return void
     */
    public function testMedia(): void
    {
        $taskId = $this->createTask("INFORMATION");
        $question = $this->createQuestion($taskId);

        [$status, $media] = $this->api(
            "POST",
            "/question/$question->id/media/",
            ["type" => "image", "url" => "https://example.org/image.png"],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($media));
        [$status, $json] = $this->api("GET", "/question/$question->id/", null, $this->moderatorToken());
        $this->assertSame($media->id, $json->mediaId);

        $participant = $this->newParticipant();
        $other = $this->newParticipant();
        [$status] = $this->api(
            "POST",
            "/participant/{$participant["id"]}/media/",
            ["type" => "image", "url" => "https://example.org/avatar.png"],
            $participant["token"]
        );
        $this->assertSame(201, $status);
        [$status] = $this->api(
            "POST",
            "/participant/{$participant["id"]}/media/",
            ["type" => "image", "url" => "https://example.org/other.png"],
            $other["token"]
        );
        $this->assertNotSame(201, $status);
    }
}
