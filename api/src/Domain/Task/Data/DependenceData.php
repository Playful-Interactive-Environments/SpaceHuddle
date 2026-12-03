<?php

namespace App\Domain\Task\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Tasks enable themselves depending on their dependence parameters.
 *
 * @OA\Schema(description="Tasks enable themselves depending on their dependence parameters.",)
 */
class DependenceData
{
    /**
     * Dependency start timestamp.
     *
     * @var int
     * @OA\Property()
     */
    public int $start;

    /**
     * Dependency duration timestamp.
     *
     * @var int
     * @OA\Property()
     */
    public int $duration;

    /**
     * The constructor.
     *
     * @param array $data The data
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->start = $reader->findInt("dependence_start") ?? 0;
        $this->duration = $reader->findInt("dependence_duration") ?? 1;
    }
}
