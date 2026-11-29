<?php

namespace App\City;

/**
 * A single area ("gebiedsdeel") of the city, located at one grid position.
 */
final class Area
{
    /**
     * @param  array{name: string, color: string}|null  $destination
     */
    public function __construct(
        public readonly GridPosition $position,
        public readonly ?array $destination = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->destination === null;
    }

    public function name(): string
    {
        return $this->destination['name'] ?? 'Leeg';
    }
}
