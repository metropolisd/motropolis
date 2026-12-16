<?php

namespace App\City;

/**
 * Grouping for quality-of-life effects ("leefkwaliteit"), used in breakdowns and feedback.
 */
enum ImpactCategory: string
{
    case Housing = 'housing';
    case Green = 'green';
    case Economy = 'economy';

    public function label(): string
    {
        return match ($this) {
            self::Housing => 'Wonen',
            self::Green => 'Groen',
            self::Economy => 'Economie',
        };
    }
}
