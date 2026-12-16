<?php

namespace App\City;

use InvalidArgumentException;
use OutOfRangeException;

/**
 * Maps each function–area combination to a quality-of-life impact and calculates scores.
 */
final class QualityOfLifeImpactModel
{
    /** @var array<string, array{value: int, category: string, explanation: string, removal_explanation: ?string}> */
    private array $defaultImpacts = [];

    /**
     * @param  array<string, array{value?: int, category?: string, explanation?: string, removal_explanation?: string}>  $configuredDefaults  keyed by function id
     * @param  array<string, array<string, array{value?: int, category?: string, explanation?: string, removal_explanation?: string}>>  $areaOverrides  keyed by position key, then function id
     * @param  array<string, array{name: string, description?: string, impact?: array}>  $functionCatalog
     */
    public function __construct(
        public readonly int $baseline,
        array $configuredDefaults,
        private array $areaOverrides,
        public readonly int $rows,
        public readonly int $columns,
        array $functionCatalog = [],
    ) {
        if ($baseline < 0) {
            throw new InvalidArgumentException('Quality-of-life baseline must be zero or higher.');
        }

        foreach ($configuredDefaults as $functionId => $definition) {
            if (! is_string($functionId) || $functionId === '') {
                throw new InvalidArgumentException('Configured function impacts must use a non-empty function identifier.');
            }

            if (! is_array($definition)) {
                throw new InvalidArgumentException("Configured impact for [{$functionId}] must be an object.");
            }

            $this->defaultImpacts[$functionId] = $this->parseImpactDefinition(
                $definition,
                "configured default for function [{$functionId}]",
            );
        }

        foreach ($functionCatalog as $functionId => $entry) {
            if (isset($entry['impact'])) {
                if (! is_array($entry['impact'])) {
                    throw new InvalidArgumentException("Function [{$functionId}] has an invalid impact definition.");
                }

                $this->defaultImpacts[$functionId] = $this->parseImpactDefinition(
                    $entry['impact'],
                    "function catalog entry [{$functionId}]",
                );
            }
        }

        foreach (array_keys($this->defaultImpacts) as $functionId) {
            if (! isset($functionCatalog[$functionId])) {
                throw new InvalidArgumentException("Impact defined for unknown function [{$functionId}].");
            }
        }

        foreach ($this->areaOverrides as $areaKey => $overrides) {
            if (! $this->validAreaKey($areaKey)) {
                throw new OutOfRangeException("Impact override for [{$areaKey}], which is outside the {$rows}x{$columns} grid.");
            }

            if (! is_array($overrides)) {
                throw new InvalidArgumentException("Impact overrides for [{$areaKey}] must be a map of function identifiers.");
            }

            foreach ($overrides as $functionId => $override) {
                if (! is_string($functionId) || $functionId === '') {
                    throw new InvalidArgumentException("Impact overrides for [{$areaKey}] contain an invalid function identifier.");
                }

                if (! isset($functionCatalog[$functionId])) {
                    throw new InvalidArgumentException("Impact override for unknown function [{$functionId}] at [{$areaKey}].");
                }

                if (! isset($this->defaultImpacts[$functionId])) {
                    throw new InvalidArgumentException("Impact override for [{$functionId}] at [{$areaKey}] requires a default impact for that function.");
                }

                if (! is_array($override)) {
                    throw new InvalidArgumentException("Impact override for [{$functionId}] at [{$areaKey}] must be an object.");
                }

                $this->areaOverrides[$areaKey][$functionId] = $override;
            }
        }
    }

    public static function fromConfig(): self
    {
        return new self(
            (int) config('metropolis.quality_of_life.baseline', 50),
            config('metropolis.quality_of_life.function_impacts', []),
            config('metropolis.quality_of_life.area_function_impacts', []),
            (int) config('metropolis.grid.rows'),
            (int) config('metropolis.grid.columns'),
            config('metropolis.grid.function_catalog', []),
        );
    }

    public function hasImpactFor(string $functionId): bool
    {
        return isset($this->defaultImpacts[$functionId]);
    }

    public function impactAt(GridPosition $position, string $functionId): QualityOfLifeImpact
    {
        if (! $this->hasImpactFor($functionId)) {
            throw new InvalidArgumentException("No quality-of-life impact defined for function [{$functionId}].");
        }

        $default = $this->defaultImpacts[$functionId];
        $override = $this->areaOverrides[$position->key()][$functionId] ?? [];

        $merged = [
            'value' => $override['value'] ?? $default['value'],
            'category' => $override['category'] ?? $default['category'],
            'explanation' => $override['explanation'] ?? $default['explanation'],
            // A local override can reverse the effect, so never reuse an unrelated removal reason.
            'removal_explanation' => $override === [] ? $default['removal_explanation'] : ($override['removal_explanation'] ?? null),
        ];

        return $this->toImpact($merged, "function [{$functionId}] at [{$position->key()}]");
    }

    /**
     * @param  array<string, string|null>  $assignments  position key => assigned function id, or null when empty
     */
    public function score(array $assignments = []): QualityOfLifeScore
    {
        $total = $this->baseline;
        /** @var array<string, int> $byCategory */
        $byCategory = [];

        foreach ($assignments as $areaKey => $functionId) {
            if ($functionId === null || $functionId === '') {
                continue;
            }

            if (! is_string($areaKey) || ! $this->validAreaKey($areaKey)) {
                throw new OutOfRangeException("Assignment at [{$areaKey}] is outside the {$this->rows}x{$this->columns} grid.");
            }

            if (! is_string($functionId)) {
                throw new InvalidArgumentException("Assignment at [{$areaKey}] must use a function identifier or null.");
            }

            $impact = $this->impactAt(GridPosition::fromKey($areaKey), $functionId);
            $total += $impact->value;
            $categoryKey = $impact->category->value;
            $byCategory[$categoryKey] = ($byCategory[$categoryKey] ?? 0) + $impact->value;
        }

        return new QualityOfLifeScore($total, $this->baseline, $byCategory);
    }

    /**
     * Net change in the total score when a function is assigned to or removed from an area.
     */
    public function deltaForAssignment(
        GridPosition $position,
        ?string $newFunctionId,
        ?string $previousFunctionId = null,
    ): int {
        $before = $previousFunctionId !== null && $previousFunctionId !== ''
            ? $this->impactAt($position, $previousFunctionId)->value
            : 0;

        $after = $newFunctionId !== null && $newFunctionId !== ''
            ? $this->impactAt($position, $newFunctionId)->value
            : 0;

        return $after - $before;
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

    /**
     * @param  array{value?: mixed, category?: mixed, explanation?: mixed, removal_explanation?: mixed}  $definition
     * @return array{value: int, category: string, explanation: string, removal_explanation: ?string}
     */
    private function parseImpactDefinition(array $definition, string $context): array
    {
        if (! isset($definition['value']) || ! is_int($definition['value'])) {
            throw new InvalidArgumentException("Impact for {$context} must define an integer value.");
        }

        if (! isset($definition['category']) || ! is_string($definition['category'])) {
            throw new InvalidArgumentException("Impact for {$context} must define a category.");
        }

        if (! isset($definition['explanation']) || ! is_string($definition['explanation']) || trim($definition['explanation']) === '') {
            throw new InvalidArgumentException("Impact for {$context} must define a non-empty explanation.");
        }

        $this->resolveCategory($definition['category'], $context);

        return [
            'value' => $definition['value'],
            'category' => $definition['category'],
            'explanation' => $definition['explanation'],
            'removal_explanation' => $definition['removal_explanation'] ?? null,
        ];
    }

    /**
     * @param  array{value: int, category: string, explanation: string, removal_explanation: ?string}  $definition
     */
    private function toImpact(array $definition, string $context): QualityOfLifeImpact
    {
        $removal = $definition['removal_explanation'];
        if ($removal !== null && (! is_string($removal) || trim($removal) === '')) {
            throw new InvalidArgumentException("Removal explanation for {$context} must be a non-empty string.");
        }

        return new QualityOfLifeImpact(
            $definition['value'],
            $this->resolveCategory($definition['category'], $context),
            $definition['explanation'],
            $removal,
        );
    }

    private function resolveCategory(string $category, string $context): ImpactCategory
    {
        return ImpactCategory::tryFrom($category)
            ?? throw new InvalidArgumentException("Impact for {$context} uses unknown category [{$category}].");
    }
}
