<?php

namespace App\City;

use InvalidArgumentException;

/**
 * A 1-based row/column coordinate within the city grid.
 */
final class GridPosition
{
    public function __construct(
        public readonly int $row,
        public readonly int $column,
    ) {
        if ($row < 1 || $column < 1) {
            throw new InvalidArgumentException("Invalid grid position [{$row},{$column}]: rows and columns start at 1.");
        }
    }

    public static function fromKey(string $key): self
    {
        if (! preg_match('/^(\d+),(\d+)$/', $key, $matches)) {
            throw new InvalidArgumentException("Invalid grid position key [{$key}].");
        }

        return new self((int) $matches[1], (int) $matches[2]);
    }

    /**
     * A stable string identifier, e.g. "2,3", used as array key and in the HTML.
     */
    public function key(): string
    {
        return "{$this->row},{$this->column}";
    }

    public function label(): string
    {
        return "Rij {$this->row}, Kolom {$this->column}";
    }

    public function equals(self $other): bool
    {
        return $this->row === $other->row && $this->column === $other->column;
    }
}
