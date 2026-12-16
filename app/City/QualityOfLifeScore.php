<?php

namespace App\City;

/**
 * The city's quality-of-life score ("leefkwaliteit") for a set of function assignments.
 */
final class QualityOfLifeScore
{
    /**
     * @param  array<string, int>  $byCategory  impact category id => summed points from assignments
     */
    public function __construct(
        public readonly int $total,
        public readonly int $baseline,
        public readonly array $byCategory,
    ) {}

    /**
     * Points contributed by assignments only (total minus baseline).
     */
    public function assignmentTotal(): int
    {
        return $this->total - $this->baseline;
    }
}
