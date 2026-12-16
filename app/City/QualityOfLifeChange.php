<?php

namespace App\City;

/**
 * Result of assigning or changing a function on one area.
 */
final class QualityOfLifeChange
{
    /**
     * @param  list<QualityOfLifeTradeOff>  $tradeOffs
     * @param  array<string, int>  $categoryDeltas
     */
    public function __construct(
        public readonly GridPosition $position,
        public readonly ?string $previousFunctionId,
        public readonly ?string $newFunctionId,
        public readonly QualityOfLifeScore $before,
        public readonly QualityOfLifeScore $after,
        public readonly int $delta,
        public readonly array $categoryDeltas,
        public readonly array $tradeOffs,
    ) {}

    /**
     * @return array{
     *     area: string,
     *     previous_function_id: string|null,
     *     new_function_id: string|null,
     *     delta: int,
     *     before: array{total: int, baseline: int, by_category: array<string, int>},
     *     after: array{total: int, baseline: int, by_category: array<string, int>},
     *     category_deltas: array<string, int>,
     *     trade_offs: list<array>
     * }
     */
    public function toArray(): array
    {
        return [
            'area' => $this->position->key(),
            'previous_function_id' => $this->previousFunctionId,
            'new_function_id' => $this->newFunctionId,
            'delta' => $this->delta,
            'before' => $this->scoreToArray($this->before),
            'after' => $this->scoreToArray($this->after),
            'category_deltas' => $this->categoryDeltas,
            'trade_offs' => array_map(fn (QualityOfLifeTradeOff $tradeOff) => $tradeOff->toArray(), $this->tradeOffs),
        ];
    }

    /**
     * @return array{total: int, baseline: int, by_category: array<string, int>}
     */
    private function scoreToArray(QualityOfLifeScore $score): array
    {
        return [
            'total' => $score->total,
            'baseline' => $score->baseline,
            'by_category' => $score->byCategory,
        ];
    }
}
