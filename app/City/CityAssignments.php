<?php

namespace App\City;

use InvalidArgumentException;

/**
 * Which function is assigned to each grid area ("gebiedsdeel"), if any.
 *
 * @phpstan-type AssignmentMap array<string, string|null>
 */
final class CityAssignments
{
    /** @param  AssignmentMap  $byPosition  position key => function id or null */
    public function __construct(private array $byPosition = []) {}

    public static function empty(): self
    {
        return new self;
    }

    /**
     * @param  AssignmentMap  $byPosition
     */
    public static function fromArray(array $byPosition): self
    {
        $normalized = [];

        foreach ($byPosition as $areaKey => $functionId) {
            if ($functionId === null || $functionId === '') {
                continue;
            }

            if (! is_string($areaKey) || ! is_string($functionId)) {
                throw new InvalidArgumentException('Assignments must map position keys to function identifiers.');
            }

            $normalized[$areaKey] = $functionId;
        }

        return new self($normalized);
    }

    public function assignedAt(GridPosition $position): ?string
    {
        $functionId = $this->byPosition[$position->key()] ?? null;

        return $functionId === '' ? null : $functionId;
    }

    public function withAssignment(GridPosition $position, ?string $functionId): self
    {
        $copy = $this->byPosition;
        $key = $position->key();

        if ($functionId === null || $functionId === '') {
            unset($copy[$key]);
        } else {
            $copy[$key] = $functionId;
        }

        return new self($copy);
    }

    /**
     * @return AssignmentMap
     */
    public function toArray(): array
    {
        return $this->byPosition;
    }
}
