<?php

namespace Tests\Unit;

use App\City\GridPosition;
use App\City\ImpactCategory;
use App\City\QualityOfLifeImpactModel;
use InvalidArgumentException;
use OutOfRangeException;
use PHPUnit\Framework\TestCase;

class QualityOfLifeImpactModelTest extends TestCase
{
    private function catalog(): array
    {
        return [
            'housing' => [
                'name' => 'Wonen',
                'impact' => [
                    'value' => 3,
                    'category' => 'housing',
                    'explanation' => 'Default wonen.',
                ],
            ],
            'parks' => [
                'name' => 'Parken',
                'impact' => [
                    'value' => 5,
                    'category' => 'green',
                    'explanation' => 'Default parken.',
                ],
            ],
            'commercial' => [
                'name' => 'Commercieel',
                'impact' => [
                    'value' => -2,
                    'category' => 'economy',
                    'explanation' => 'Default commercieel.',
                ],
            ],
        ];
    }

    private function model(array $areaOverrides = []): QualityOfLifeImpactModel
    {
        return new QualityOfLifeImpactModel(
            baseline: 50,
            configuredDefaults: [],
            areaOverrides: $areaOverrides,
            rows: 3,
            columns: 4,
            functionCatalog: $this->catalog(),
        );
    }

    public function test_default_impact_comes_from_the_function_catalog(): void
    {
        $impact = $this->model()->impactAt(new GridPosition(2, 3), 'parks');

        $this->assertSame(5, $impact->value);
        $this->assertSame(ImpactCategory::Green, $impact->category);
        $this->assertSame('Default parken.', $impact->explanation);
    }

    public function test_area_override_can_change_value_and_explanation(): void
    {
        $impact = $this->model([
            '1,1' => [
                'housing' => [
                    'value' => 1,
                    'explanation' => 'Aangepast voor deze hoek.',
                ],
            ],
        ])->impactAt(new GridPosition(1, 1), 'housing');

        $this->assertSame(1, $impact->value);
        $this->assertSame(ImpactCategory::Housing, $impact->category);
        $this->assertSame('Aangepast voor deze hoek.', $impact->explanation);
    }

    public function test_other_areas_keep_the_default_impact(): void
    {
        $model = $this->model([
            '1,1' => ['housing' => ['value' => 1, 'explanation' => 'Aangepast.']],
        ]);

        $this->assertSame(3, $model->impactAt(new GridPosition(2, 2), 'housing')->value);
    }

    public function test_score_starts_at_baseline_and_sums_assignment_impacts(): void
    {
        $score = $this->model()->score([
            '1,2' => 'parks',
            '2,2' => 'housing',
        ]);

        $this->assertSame(58, $score->total);
        $this->assertSame(50, $score->baseline);
        $this->assertSame(8, $score->assignmentTotal());
        $this->assertSame([
            'green' => 5,
            'housing' => 3,
        ], $score->byCategory);
    }

    public function test_delta_for_assignment_reflects_assign_change_and_remove(): void
    {
        $model = $this->model();
        $position = new GridPosition(1, 3);

        $this->assertSame(5, $model->deltaForAssignment($position, 'parks', null));
        $this->assertSame(-2, $model->deltaForAssignment($position, 'housing', 'parks'));
        $this->assertSame(-3, $model->deltaForAssignment($position, null, 'housing'));
    }

    public function test_override_outside_the_grid_is_rejected(): void
    {
        $this->expectException(OutOfRangeException::class);

        new QualityOfLifeImpactModel(50, [], ['5,1' => ['parks' => ['value' => 1]]], 3, 4, $this->catalog());
    }

    public function test_override_for_unknown_function_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('unknown function');

        new QualityOfLifeImpactModel(50, [], ['1,1' => ['unknown' => ['value' => 1]]], 3, 4, $this->catalog());
    }

    public function test_impact_requires_integer_value_and_known_category(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new QualityOfLifeImpactModel(50, [], [], 3, 4, [
            'housing' => [
                'name' => 'Wonen',
                'impact' => [
                    'value' => 2.5,
                    'category' => 'housing',
                    'explanation' => 'Ongeldig.',
                ],
            ],
        ]);
    }

    public function test_configured_default_can_supplement_the_catalog(): void
    {
        $model = new QualityOfLifeImpactModel(
            baseline: 40,
            configuredDefaults: [
                'extra' => [
                    'value' => 4,
                    'category' => 'economy',
                    'explanation' => 'Extra functie.',
                ],
            ],
            areaOverrides: [],
            rows: 2,
            columns: 2,
            functionCatalog: [
                'extra' => ['name' => 'Extra'],
            ],
        );

        $this->assertSame(44, $model->score(['1,1' => 'extra'])->total);
    }
}
