<?php

namespace App\City;

use InvalidArgumentException;

/**
 * Calculates quality-of-life ("leefkwaliteit") when functions are assigned to areas.
 */
final class QualityOfLifeCalculator
{
    public function __construct(
        private readonly CityGrid $grid,
        private readonly QualityOfLifeImpactModel $impactModel,
    ) {}

    public static function fromConfigGrid(CityGrid $grid): self
    {
        $impactModel = $grid->qualityOfLifeImpactModel()
            ?? throw new InvalidArgumentException('The city grid has no quality-of-life impact model.');

        return new self($grid, $impactModel);
    }

    public function score(CityAssignments $assignments): QualityOfLifeScore
    {
        $this->validateAssignments($assignments);

        return $this->impactModel->score($assignments->toArray());
    }

    public function afterAssignment(
        CityAssignments $current,
        GridPosition $position,
        ?string $newFunctionId,
    ): QualityOfLifeChange {
        if (! $this->grid->contains($position)) {
            throw new InvalidArgumentException("Position [{$position->key()}] is outside the city grid.");
        }

        $previousFunctionId = $current->assignedAt($position);

        if ($newFunctionId !== null && $newFunctionId !== '') {
            $this->assertFunctionAllowedAt($position, $newFunctionId);
            $this->impactModel->impactAt($position, $newFunctionId);
        } else {
            $newFunctionId = null;
        }

        if ($previousFunctionId !== null) {
            $this->impactModel->impactAt($position, $previousFunctionId);
        }

        $before = $this->score($current);
        $after = $this->score($current->withAssignment($position, $newFunctionId));
        $delta = $after->total - $before->total;

        return new QualityOfLifeChange(
            $position,
            $previousFunctionId,
            $newFunctionId,
            $before,
            $after,
            $delta,
            $this->categoryDeltas($before, $after),
            $this->tradeOffs($position, $previousFunctionId, $newFunctionId),
        );
    }

    /**
     * @return array<string, int>
     */
    private function categoryDeltas(QualityOfLifeScore $before, QualityOfLifeScore $after): array
    {
        $keys = array_unique(array_merge(array_keys($before->byCategory), array_keys($after->byCategory)));
        $deltas = [];

        foreach ($keys as $category) {
            $change = ($after->byCategory[$category] ?? 0) - ($before->byCategory[$category] ?? 0);

            if ($change !== 0) {
                $deltas[$category] = $change;
            }
        }

        return $deltas;
    }

    /**
     * @return list<QualityOfLifeTradeOff>
     */
    private function tradeOffs(GridPosition $position, ?string $previousFunctionId, ?string $newFunctionId): array
    {
        $tradeOffs = [];
        $names = array_column($this->grid->functionsAt($position), 'name', 'id');

        if ($previousFunctionId !== null && $previousFunctionId !== $newFunctionId) {
            $removed = $this->impactModel->impactAt($position, $previousFunctionId);

            $tradeOffs[] = new QualityOfLifeTradeOff(
                'removed',
                $previousFunctionId,
                $names[$previousFunctionId],
                -$removed->value,
                $removed->category,
                $removed->explainRemoval(),
            );
        }

        if ($newFunctionId !== null && $newFunctionId !== $previousFunctionId) {
            $assigned = $this->impactModel->impactAt($position, $newFunctionId);

            $tradeOffs[] = new QualityOfLifeTradeOff(
                'assigned',
                $newFunctionId,
                $names[$newFunctionId],
                $assigned->value,
                $assigned->category,
                $assigned->explanation,
            );
        }

        return $tradeOffs;
    }

    private function assertFunctionAllowedAt(GridPosition $position, string $functionId): void
    {
        $allowed = array_column($this->grid->functionsAt($position), 'id');

        if (! in_array($functionId, $allowed, true)) {
            throw new InvalidArgumentException("Function [{$functionId}] is not available at [{$position->key()}].");
        }
    }

    private function validateAssignments(CityAssignments $assignments): void
    {
        foreach ($assignments->toArray() as $areaKey => $functionId) {
            if (! $this->grid->contains(GridPosition::fromKey($areaKey))) {
                throw new InvalidArgumentException("Assignment at [{$areaKey}] is outside the city grid.");
            }

            $this->assertFunctionAllowedAt(GridPosition::fromKey($areaKey), $functionId);
        }
    }
}
