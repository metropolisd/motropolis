<?php

namespace App\City;

use InvalidArgumentException;
use OutOfRangeException;

/**
 * The city area ("stadsgebied"): a rows x columns grid with exactly one
 * area per position, ordered row by row (left to right, top to bottom).
 */
final class CityGrid
{
    /** @var array<string, Area> */
    private array $areas = [];

    /**
     * @param  array<string, array{name: string, color: string}>  $destinations  keyed by position key, e.g. "2,3"
     * @param  array<string, list<string>>  $functions  keyed by position key, e.g. "2,3"
     */
    public function __construct(
        public readonly int $rows,
        public readonly int $columns,
        array $destinations = [],
        array $functions = [],
    ) {
        if ($rows < 1 || $columns < 1) {
            throw new InvalidArgumentException("Invalid grid size [{$rows}x{$columns}]: the grid needs at least one row and one column.");
        }

        for ($row = 1; $row <= $rows; $row++) {
            for ($column = 1; $column <= $columns; $column++) {
                $position = new GridPosition($row, $column);
                $key = $position->key();

                $this->areas[$key] = new Area(
                    $position,
                    $destinations[$key] ?? null,
                    $functions[$key] ?? [],
                );
            }
        }

        foreach (array_keys($destinations) as $key) {
            if (! isset($this->areas[$key])) {
                throw new OutOfRangeException("Destination assigned to [{$key}], which is outside the {$rows}x{$columns} grid.");
            }
        }

        foreach (array_keys($functions) as $key) {
            if (! isset($this->areas[$key])) {
                throw new OutOfRangeException("Functions assigned to [{$key}], which is outside the {$rows}x{$columns} grid.");
            }
        }
    }

    public static function fromConfig(): self
    {
        return new self(
            (int) config('metropolis.grid.rows'),
            (int) config('metropolis.grid.columns'),
            config('metropolis.grid.destinations', []),
            config('metropolis.grid.functions', []),
        );
    }

    /**
     * @return list<Area>
     */
    public function areas(): array
    {
        return array_values($this->areas);
    }

    public function count(): int
    {
        return $this->rows * $this->columns;
    }

    public function contains(GridPosition $position): bool
    {
        return $position->row <= $this->rows && $position->column <= $this->columns;
    }

    public function areaAt(GridPosition $position): Area
    {
        return $this->areas[$position->key()]
            ?? throw new OutOfRangeException("Position [{$position->key()}] is outside the {$this->rows}x{$this->columns} grid.");
    }

    /**
     * The 0-based display index of a position (row-major order).
     */
    public function indexOf(GridPosition $position): int
    {
        $this->areaAt($position);

        return ($position->row - 1) * $this->columns + ($position->column - 1);
    }

    public function positionAt(int $index): GridPosition
    {
        if ($index < 0 || $index >= $this->count()) {
            throw new OutOfRangeException("Index [{$index}] is outside the grid of {$this->count()} areas.");
        }

        return new GridPosition(intdiv($index, $this->columns) + 1, $index % $this->columns + 1);
    }

    /**
     * The adjacent position in the given direction, or null at the edge of the grid.
     */
    public function neighbour(GridPosition $position, Direction $direction): ?GridPosition
    {
        $this->areaAt($position);

        [$rowDelta, $columnDelta] = $direction->delta();
        $row = $position->row + $rowDelta;
        $column = $position->column + $columnDelta;

        if ($row < 1 || $column < 1 || $row > $this->rows || $column > $this->columns) {
            return null;
        }

        return new GridPosition($row, $column);
    }
}
