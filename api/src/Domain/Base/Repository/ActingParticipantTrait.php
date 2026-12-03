<?php

namespace App\Domain\Base\Repository;

/**
 * Determines the participant that acts in a session.
 *
 * Participants act as themselves. Users (moderators) act through their moderator participant
 * (session_role.participant_id), which is the author of rows that need a participant
 * (task_state, choice_question, idea_tag, level_trace, ...).
 */
trait ActingParticipantTrait
{
    /**
     * Get the acting participant for a task.
     *
     * @param string $taskId The task ID.
     * @return string|null The participant ID or null if the user has no role in the session.
     */
    protected function getActingParticipantIdForTask(string $taskId): ?string
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant()) {
            return $authorisation->id;
        }
        $participantId = $this->queryFactory->newSelect("task")
            ->select(["session_role.participant_id"])
            ->innerJoin("topic", "topic.id = task.topic_id")
            ->innerJoin("session_role", "session_role.session_id = topic.session_id")
            ->andWhere(["task.id" => $taskId, "session_role.user_id" => $authorisation->id])
            ->execute()
            ->fetchColumn(0);

        return $participantId ?: null;
    }

    /**
     * Get the acting participant for a session.
     *
     * @param string $sessionId The session ID.
     * @return string|null The participant ID or null if the user has no role in the session.
     */
    protected function getActingParticipantIdForSession(string $sessionId): ?string
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant()) {
            return $authorisation->id;
        }
        $participantId = $this->queryFactory->newSelect("session_role")
            ->select(["participant_id"])
            ->andWhere(["session_id" => $sessionId, "user_id" => $authorisation->id])
            ->execute()
            ->fetchColumn(0);

        return $participantId ?: null;
    }
}
