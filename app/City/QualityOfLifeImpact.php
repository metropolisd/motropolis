<?php

namespace App\City;

/**
 * How assigning one function to one area affects the city's quality of life.
 */
final class QualityOfLifeImpact
{
    public function __construct(
        public readonly int $value,
        public readonly ImpactCategory $category,
        public readonly string $explanation,
    ) {}

    /**
     * @return array{value: int, category: string, category_label: string, explanation: string}
     */
    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'explanation' => $this->explanation,
        ];
    }
}
