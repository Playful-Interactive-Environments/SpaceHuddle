<?php

namespace App\Domain\Sync\Repository;

use App\Data\AuthorisationData;
use Cake\Database\Connection;

/**
 * Change feed: revisions of the changed scopes (see migration Version20261204000200_SyncState).
 */
class SyncRepository
{
    /**
     * Changes are reported again for this time span (microseconds), so that changes of transactions
     * which committed later than a newer change are not lost. The frontend ignores known revisions.
     */
    private const OVERLAP = 3000000;

    protected Connection $connection;

    /**
     * The constructor.
     *
     * @param Connection $connection The database connection
     */
    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Changed scopes of the sessions of the logged-in user or participant.
     *
     * @param AuthorisationData $authorisation The logged-in user or participant.
     * @param int $since Revision (microseconds) of the last request; 0 = only the current revision.
     * @return array{revision: int, changes: object} Current revision and changed scopes (object, so that JSON has {} if empty)
     */
    public function getChanges(AuthorisationData $authorisation, int $since): array
    {
        $connection = $this->connection;
        $revision = (int)$connection
            ->execute("SELECT CAST(UNIX_TIMESTAMP(NOW(6)) * 1000000 AS UNSIGNED) AS revision")
            ->fetch("assoc")["revision"];
        $changes = [];
        if ($since > 0 && $authorisation->id) {
            $sessions = $authorisation->isParticipant()
                ? "SELECT session_id FROM participant WHERE id = :id"
                : "SELECT session_id FROM session_role WHERE user_id = :id";
            $rows = $connection->execute(
                "SELECT session_id, scope, revision FROM sync_state
                WHERE session_id IN ($sessions) AND revision > :since",
                ["id" => $authorisation->id, "since" => $since - self::OVERLAP]
            )->fetchAll("assoc");
            foreach ($rows as $row) {
                $key = $row["scope"] === "session" ? "session:" . $row["session_id"] : $row["scope"];
                $changes[$key] = (int)$row["revision"];
            }
        }

        return ["revision" => $revision, "changes" => (object)$changes];
    }
}
