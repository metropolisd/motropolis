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
     * @param  array<string, array{name: string, description?: string}>  $functionCatalog
     */
    public function __construct(
        public readonly int $rows,
        public readonly int $columns,
        array $destinations = [],
        array $functions = [],
        array $functionCatalog = [],
        private readonly ?QualityOfLifeImpactModel $impactModel = null,
    ) {
        if ($rows < 1 || $columns < 1) {
            throw new InvalidArgumentException("Invalid grid size [{$rows}x{$columns}]: the grid needs at least one row and one column.");
        }

        foreach (array_keys($destinations) as $key) {
            if (! $this->validAreaKey((string) $key)) {
                throw new OutOfRangeException("Destination assigned to [{$key}], which is outside the {$rows}x{$columns} grid.");
            }
        }

        foreach (array_keys($functions) as $key) {
            if (! $this->validAreaKey((string) $key)) {
                throw new OutOfRangeException("Functions assigned to [{$key}], which is outside the {$rows}x{$columns} grid.");
            }
        }

        foreach ($functionCatalog as $functionId => $catalogEntry) {
            if (! is_string($functionId) || trim($functionId) === '') {
                throw new InvalidArgumentException('Function catalog entries must use a non-empty string identifier.');
            }

            if (! is_array($catalogEntry)
                || ! isset($catalogEntry['name'])
                || ! is_string($catalogEntry['name'])
                || trim($catalogEntry['name']) === '') {
                throw new InvalidArgumentException("Function [{$functionId}] must define a non-empty name in the function catalog.");
            }

            if (isset($catalogEntry['description']) && ! is_string($catalogEntry['description'])) {
                throw new InvalidArgumentException("Function [{$functionId}] has an invalid description; description must be a string or null.");
            }
        }

        $resolvedFunctions = [];

        foreach ($functions as $key => $functionIds) {
            if (! is_array($functionIds) || ! array_is_list($functionIds)) {
                throw new InvalidArgumentException("Functions assigned to [{$key}] must be a list of function identifiers.");
            }

            $resolvedFunctions[$key] = [];
            $seenFunctionIds = [];

            foreach ($functionIds as $functionId) {
                if (! is_string($functionId) || $functionId === '') {
                    throw new InvalidArgumentException("Functions assigned to [{$key}] contain an invalid function identifier.");
                }

                if (isset($seenFunctionIds[$functionId])) {
                    throw new InvalidArgumentException("Duplicate function identifier [{$functionId}] assigned to [{$key}].");
                }

                $seenFunctionIds[$functionId] = true;

                if (! isset($functionCatalog[$functionId])) {
                    throw new InvalidArgumentException("Unknown function identifier [{$functionId}] assigned to [{$key}].");
                }

                $catalogEntry = $functionCatalog[$functionId];

                if (! is_array($catalogEntry) || ! isset($catalogEntry['name']) || ! is_string($catalogEntry['name']) || trim($catalogEntry['name']) === '') {
                    throw new InvalidArgumentException("Function [{$functionId}] must define a non-empty name in the function catalog.");
                }

                $functionEntry = [
                    'id' => $functionId,
                    'name' => $catalogEntry['name'],
                    'description' => isset($catalogEntry['description']) && is_string($catalogEntry['description'])
                        ? $catalogEntry['description']
                        : null,
                ];

                if ($this->impactModel?->hasImpactFor($functionId)) {
                    $functionEntry['quality_of_life'] = $this->impactModel
                        ->impactAt(GridPosition::fromKey($key), $functionId)
                        ->toArray();
                }

                $resolvedFunctions[$key][] = $functionEntry;
            }
        }

        for ($row = 1; $row <= $rows; $row++) {
            for ($column = 1; $column <= $columns; $column++) {
                $position = new GridPosition($row, $column);
                $key = $position->key();

                $this->areas[$key] = new Area(
                    $position,
                    $destinations[$key] ?? null,
                    $resolvedFunctions[$key] ?? [],
                );
            }
        }
    }

    private function validAreaKey(string $key): bool
    {
        try {
            $position = GridPosition::fromKey($key);
        } catch (InvalidArgumentException) {
            return false;
        }

        return $position->row >= 1
            && $position->row <= $this->rows
            && $position->column >= 1
            && $position->column <= $this->columns;
    }

    public static function fromConfig(): self
    {
        $impactModel = QualityOfLifeImpactModel::fromConfig();

        return new self(
            (int) config('metropolis.grid.rows'),
            (int) config('metropolis.grid.columns'),
            config('metropolis.grid.destinations', []),
            config('metropolis.grid.functions', []),
            config('metropolis.grid.function_catalog', []),
            $impactModel,
        );
    }

    public function qualityOfLifeImpactModel(): ?QualityOfLifeImpactModel
    {
        return $this->impactModel;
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
        return $position->row >= 1
            && $position->row <= $this->rows
            && $position->column >= 1
            && $position->column <= $this->columns;
    }

    public function areaAt(GridPosition $position): Area
    {
        return $this->areas[$position->key()]
            ?? throw new OutOfRangeException("Position [{$position->key()}] is outside the {$this->rows}x{$this->columns} grid.");
    }

    /**
     * @return list<array{id: string, name: string, description: string|null}>
     */
    public function functionsAt(GridPosition $position): array
    {
        return $this->areaAt($position)->functions();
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
