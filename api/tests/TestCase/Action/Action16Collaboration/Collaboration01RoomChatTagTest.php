<?php

namespace App\Test\TestCase\Action\Action16Collaboration;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Rooms, room members, chats, idea tags, folders and the idea view (avatars).
 *
 * @coversDefaultClass \App\Action\Room\RoomCreateAction
 */
class Collaboration01RoomChatTagTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Public rooms, members managed by the moderator, joining and leaving.
     * @return void
     */
    public function testPublicRoom(): void
    {
        $sessionId = $this->getFirstSessionId();
        $taskId = $this->createTask("BRAINSTORMING");
        [$status, $room] = $this->api(
            "POST",
            "/session/$sessionId/room/",
            ["name" => "public room", "isPublic" => true, "tasks" => [$taskId]],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($room));
        $this->assertCount(1, $room->tasks);

        $participant = $this->newParticipant();
        [$status, $json] = $this->api("GET", "/session/$sessionId/rooms/", null, $participant["token"]);
        $this->assertSame(200, $status, json_encode($json));
        $this->assertContains($room->id, array_column($json, "id"));

        // moderator sets the member list
        [$status, $json] = $this->api(
            "PUT",
            "/room/$room->id/members/",
            ["members" => [$participant["id"]]],
            $this->moderatorToken()
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        [$status, $json] = $this->api("GET", "/room/$room->id/members/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertCount(1, $json);

        // leaving a public room keeps the room
        [$status] = $this->api("DELETE", "/room/$room->id/authorized_participant/", null, $participant["token"]);
        $this->assertContains($status, [200, 201, 204]);
        $this->assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM room WHERE id = ?", [$room->id]));
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM room_member WHERE room_id = ?", [$room->id]));
    }

    /**
     * A participant creates a private room; it is deleted when the last member leaves.
     * @return void
     */
    public function testPrivateRoom(): void
    {
        $sessionId = $this->getFirstSessionId();
        $owner = $this->newParticipant();
        $other = $this->newParticipant();

        [$status, $room] = $this->api("POST", "/session/$sessionId/room/", ["name" => "private room"], $owner["token"]);
        $this->assertSame(201, $status, json_encode($room));
        $this->assertSame(1, (int)$this->dbValue(
            "SELECT COUNT(*) FROM room_member WHERE room_id = ? AND participant_id = ?",
            [$room->id, $owner["id"]]
        ));

        [$status, $json] = $this->api("GET", "/session/$sessionId/rooms/", null, $other["token"]);
        $this->assertNotContains($room->id, array_column((array)$json, "id"));

        // room chat is deleted together with the room
        [$status] = $this->api(
            "POST",
            "/session/$sessionId/chat/",
            ["text" => "hello room", "roomId" => $room->id],
            $owner["token"]
        );
        $this->assertSame(201, $status);

        [$status] = $this->api("DELETE", "/room/$room->id/authorized_participant/", null, $owner["token"]);
        $this->assertContains($status, [200, 201, 204]);
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM room WHERE id = ?", [$room->id]));
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM chat WHERE room_id = ?", [$room->id]));
    }

    /**
     * Session chat: public messages and direct messages.
     * @return void
     */
    public function testChat(): void
    {
        $sessionId = $this->getFirstSessionId();
        $sender = $this->newParticipant();
        $target = $this->newParticipant();
        $outsider = $this->newParticipant();

        [$status] = $this->api(
            "POST",
            "/session/$sessionId/chat/",
            ["text" => "hello all", "isPublic" => true],
            $sender["token"]
        );
        $this->assertSame(201, $status);
        [$status] = $this->api(
            "POST",
            "/session/$sessionId/chat/",
            ["text" => "hello you", "targetParticipantId" => $target["id"]],
            $sender["token"]
        );
        $this->assertSame(201, $status);

        [$status, $json] = $this->api("GET", "/session/$sessionId/chats/", null, $target["token"]);
        $this->assertSame(200, $status);
        $this->assertContains("hello you", array_column($json, "text"));
        [$status, $json] = $this->api("GET", "/session/$sessionId/chats/", null, $outsider["token"]);
        $this->assertNotContains("hello you", array_column($json, "text"));
        $this->assertContains("hello all", array_column($json, "text"));
    }

    /**
     * Tags of participants and moderators; the view returns the avatar of the idea author.
     * @return void
     */
    public function testIdeaTagAndView(): void
    {
        $taskId = $this->createTask("BRAINSTORMING");
        $participant = $this->newParticipant();
        [$status, $idea] = $this->api(
            "POST",
            "/task/$taskId/idea/",
            ["keywords" => "tag idea"],
            $participant["token"]
        );
        $this->assertSame(201, $status, json_encode($idea));

        [$status, $json] = $this->api(
            "POST",
            "/idea/$idea->id/tag/",
            ["type" => "hashtag", "name" => "green"],
            $participant["token"]
        );
        $this->assertSame(201, $status, json_encode($json));
        [$status, $json] = $this->api(
            "POST",
            "/idea/$idea->id/tag/",
            ["type" => "emoji", "name" => "heart"],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));
        [$status, $json] = $this->api("GET", "/idea/$idea->id/tags/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertCount(2, $json);

        [$status, $json] = $this->api("GET", "/view/TASK/$taskId/", null, $this->moderatorToken());
        $this->assertSame(200, $status, json_encode($json));
        $this->assertNotNull($json[0]->avatar[0]->color);
    }

    /**
     * Folders of a user; deleting a folder deletes the sub folders.
     * @return void
     */
    public function testFolder(): void
    {
        [$status, $parent] = $this->api("POST", "/folder/", ["name" => "parent"], $this->moderatorToken());
        $this->assertSame(201, $status, json_encode($parent));
        [$status, $child] = $this->api(
            "POST",
            "/folder/",
            ["name" => "child", "parentId" => $parent->id],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status);

        [$status] = $this->api("GET", "/folders/", null, $this->newParticipant()["token"]);
        $this->assertNotSame(200, $status);

        [$status] = $this->api("DELETE", "/folder/$parent->id/", null, $this->moderatorToken());
        $this->assertContains($status, [200, 201]);
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM folder WHERE id = ?", [$child->id]));
    }
}
