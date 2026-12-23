<?php

namespace App\Domain\User\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Filter and sort order of the session overview.
 *
 * @OA\Schema(description="Filter and sort order of the session overview")
 */
final class SessionFilterData
{
    /**
     * Sort criterion (key of the frontend).
     *
     * @var string
     * @OA\Property(example="chronological")
     */
    public string $orderType;

    /**
     * Sort ascending?
     *
     * @var bool
     * @OA\Property()
     */
    public bool $orderAsc;

    /**
     * Text to be contained in title or description.
     *
     * @var string
     * @OA\Property()
     */
    public string $textFilter;

    /**
     * Only sessions with at least one of these tags (empty: all sessions).
     *
     * @var array<string>
     * @OA\Property(type="array", @OA\Items(type="string"))
     */
    public array $tags;

    /**
     * Only sessions with at least one of these modules (empty: all sessions), see SessionData.modules.
     *
     * @var array<string>
     * @OA\Property(type="array", @OA\Items(type="string", example="playing.coolit"))
     */
    public array $modules;

    /**
     * Only sessions in which the user has this role (empty: all sessions).
     *
     * @var string
     * @OA\Property(example="OWNER")
     */
    public string $role;

    /**
     * Only sessions with one of these states (keys of the frontend, empty: all sessions).
     *
     * @var array<string>
     * @OA\Property(type="array", @OA\Items(type="string", example="running"))
     */
    public array $states;

    /**
     * Criterion by which the sessions are grouped (key of the frontend).
     *
     * @var string
     * @OA\Property(example="state")
     */
    public string $groupBy;

    /**
     * Display of the sessions as cards or list (key of the frontend).
     *
     * @var string
     * @OA\Property(example="cards")
     */
    public string $view;

    /**
     * Creates a new session filter.
     *
     * @param array<string, mixed> $data Filter data, missing values get their default.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->orderType = $reader->findString("orderType") ?: "chronological";
        $this->orderAsc = $reader->findBool("orderAsc") ?? false;
        $this->textFilter = $reader->findString("textFilter") ?? "";
        $this->tags = array_values($reader->findArray("tags") ?? []);
        $this->modules = array_values($reader->findArray("modules") ?? []);
        $this->role = $reader->findString("role") ?? "";
        $this->states = array_values($reader->findArray("states") ?? []);
        $this->groupBy = $reader->findString("groupBy") ?: "state";
        $this->view = $reader->findString("view") ?: "cards";
    }
}
