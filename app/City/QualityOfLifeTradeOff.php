<?php

namespace App\City;

/**
 * One positive or negative effect when a function is assigned to or removed from an area.
 */
final class QualityOfLifeTradeOff
{
    public function __construct(
        public readonly string $kind,
        public readonly string $functionId,
        public readonly string $functionName,
        public readonly int $value,
        public readonly ImpactCategory $category,
        public readonly string $explanation,
    ) {}

    public function isPositive(): bool
    {
        return $this->value > 0;
    }

    public function isNegative(): bool
    {
        return $this->value < 0;
    }

    /**
     * @return array{kind: string, function_id: string, function_name: string, value: int, polarity: string, category: string, category_label: string, explanation: string}
     */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind,
            'function_id' => $this->functionId,
            'function_name' => $this->functionName,
            'value' => $this->value,
            'polarity' => $this->value > 0 ? 'positive' : ($this->value < 0 ? 'negative' : 'neutral'),
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'explanation' => $this->explanation,
        ];
    }
}
