<?php

namespace Tests\Unit;

use App\City\CityAssignments;
use App\City\CityGrid;
use App\City\GridPosition;
use App\City\QualityOfLifeCalculator;
use App\City\QualityOfLifeImpactModel;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QualityOfLifeCalculatorTest extends TestCase
{
    private function calculator(): QualityOfLifeCalculator
    {
        $catalog = [
            'housing' => [
                'name' => 'Wonen',
                'impact' => [
                    'value' => 3,
                    'category' => 'housing',
                    'explanation' => 'Wonen verbetert de leefbaarheid.',
                ],
            ],
            'parks' => [
                'name' => 'Parken',
                'impact' => [
                    'value' => 5,
                    'category' => 'green',
                    'explanation' => 'Groen verbetert de lucht.',
                ],
            ],
            'commercial' => [
                'name' => 'Commercieel',
                'impact' => [
                    'value' => -1,
                    'category' => 'economy',
                    'explanation' => 'Verkeersdruk verlaagt de leefkwaliteit.',
                ],
            ],
        ];

        $grid = new CityGrid(3, 4, [], [
            '1,1' => ['housing', 'parks'],
            '1,3' => ['commercial'],
            '2,3' => ['parks', 'housing'],
        ], $catalog, new QualityOfLifeImpactModel(50, [], [], 3, 4, $catalog));

        return QualityOfLifeCalculator::fromConfigGrid($grid);
    }

    public function test_assigning_a_function_increases_the_total_score(): void
    {
        $change = $this->calculator()->afterAssignment(
            CityAssignments::empty(),
            new GridPosition(2, 3),
            'parks',
        );

        $this->assertSame(50, $change->before->total);
        $this->assertSame(55, $change->after->total);
        $this->assertSame(5, $change->delta);
        $this->assertSame(['green' => 5], $change->categoryDeltas);
    }

    public function test_negative_impact_is_reported_as_a_trade_off(): void
    {
        $change = $this->calculator()->afterAssignment(
            CityAssignments::empty(),
            new GridPosition(1, 3),
            'commercial',
        );

        $this->assertSame(-1, $change->delta);
        $this->assertCount(1, $change->tradeOffs);
        $this->assertSame('assigned', $change->tradeOffs[0]->kind);
        $this->assertTrue($change->tradeOffs[0]->isNegative());
    }

    public function test_swapping_functions_reports_both_trade_offs(): void
    {
        $change = $this->calculator()->afterAssignment(
            CityAssignments::fromArray(['2,3' => 'parks']),
            new GridPosition(2, 3),
            'housing',
        );

        $this->assertSame(-2, $change->delta);
        $this->assertCount(2, $change->tradeOffs);
        $this->assertSame('removed', $change->tradeOffs[0]->kind);
        $this->assertSame(-5, $change->tradeOffs[0]->value);
        $this->assertSame('Dit voordeel valt weg: Groen verbetert de lucht.', $change->tradeOffs[0]->explanation);
        $this->assertSame('assigned', $change->tradeOffs[1]->kind);
        $this->assertSame(3, $change->tradeOffs[1]->value);
    }

    public function test_removing_a_function_restores_the_previous_score(): void
    {
        $calculator = $this->calculator();
        $position = new GridPosition(2, 3);
        $withParks = CityAssignments::fromArray(['2,3' => 'parks']);

        $change = $calculator->afterAssignment($withParks, $position, null);

        $this->assertSame(55, $change->before->total);
        $this->assertSame(50, $change->after->total);
        $this->assertSame(-5, $change->delta);
        $this->assertSame('parks', $change->previousFunctionId);
        $this->assertNull($change->newFunctionId);
    }

    public function test_function_must_be_allowed_for_the_area(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('not available');

        $this->calculator()->afterAssignment(
            CityAssignments::empty(),
            new GridPosition(1, 4),
            'parks',
        );
    }

    public function test_score_sums_multiple_assignments(): void
    {
        $score = $this->calculator()->score(CityAssignments::fromArray([
            '1,1' => 'housing',
            '2,3' => 'parks',
        ]));

        $this->assertSame(58, $score->total);
        $this->assertSame([
            'housing' => 3,
            'green' => 5,
        ], $score->byCategory);
    }
}
