<?php

namespace App\City;

/**
 * A single area ("gebiedsdeel") of the city, located at one grid position.
 */
final class Area
{
    /**
     * @param  array{name: string, color: string}|null  $destination
     * @param  list<array{id: string, name: string, description: string|null}>  $functions
     */
    public function __construct(
        public readonly GridPosition $position,
        public readonly ?array $destination = null,
        public readonly array $functions = [],
    ) {}

    /**
     * @return list<array{id: string, name: string, description: string|null}>
     */
    public function functions(): array
    {
        return $this->functions;
    }

    public function isEmpty(): bool
    {
        return $this->destination === null;
    }

    public function name(): string
    {
        return $this->destination['name'] ?? 'Leeg';
    }

    public function hasFunctions(): bool
    {
        return $this->functions !== [];
    }
}
