<?php

namespace Tests\Unit;

use App\City\CityGrid;
use App\City\Direction;
use App\City\GridPosition;
use App\City\QualityOfLifeImpactModel;
use InvalidArgumentException;
use OutOfRangeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CityGridTest extends TestCase
{
    public function test_grid_has_one_area_per_position_in_row_major_order(): void
    {
        $grid = new CityGrid(2, 3);

        $keys = array_map(fn ($area) => $area->position->key(), $grid->areas());

        $this->assertSame(6, $grid->count());
        $this->assertSame(['1,1', '1,2', '1,3', '2,1', '2,2', '2,3'], $keys);
    }

    public function test_areas_are_empty_by_default(): void
    {
        foreach ((new CityGrid(3, 4))->areas() as $area) {
            $this->assertTrue($area->isEmpty());
            $this->assertSame('Leeg', $area->name());
        }
    }

    public function test_destinations_are_mapped_to_their_position(): void
    {
        $park = ['name' => 'Park', 'color' => '#bbf7d0'];
        $grid = new CityGrid(3, 4, ['2,3' => $park]);

        $area = $grid->areaAt(new GridPosition(2, 3));

        $this->assertFalse($area->isEmpty());
        $this->assertSame('Park', $area->name());
        $this->assertSame($park, $area->destination);
        $this->assertTrue($grid->areaAt(new GridPosition(1, 1))->isEmpty());
    }

    public function test_destination_outside_the_grid_is_rejected(): void
    {
        $this->expectException(OutOfRangeException::class);

        new CityGrid(3, 4, ['4,1' => ['name' => 'Park', 'color' => '#bbf7d0']]);
    }

    #[DataProvider('invalidSizes')]
    public function test_grid_needs_at_least_one_row_and_column(int $rows, int $columns): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CityGrid($rows, $columns);
    }

    public static function invalidSizes(): array
    {
        return [
            'no rows' => [0, 4],
            'no columns' => [3, 0],
            'negative' => [-1, 4],
        ];
    }

    public function test_contains_only_positions_inside_the_grid(): void
    {
        $grid = new CityGrid(3, 4);

        $this->assertTrue($grid->contains(new GridPosition(1, 1)));
        $this->assertTrue($grid->contains(new GridPosition(3, 4)));
        $this->assertFalse($grid->contains(new GridPosition(4, 1)));
        $this->assertFalse($grid->contains(new GridPosition(1, 5)));
    }

    public function test_area_lookup_outside_the_grid_throws(): void
    {
        $this->expectException(OutOfRangeException::class);

        (new CityGrid(3, 4))->areaAt(new GridPosition(4, 1));
    }

    public function test_index_and_position_map_to_each_other(): void
    {
        $grid = new CityGrid(3, 4);

        $this->assertSame(0, $grid->indexOf(new GridPosition(1, 1)));
        $this->assertSame(6, $grid->indexOf(new GridPosition(2, 3)));
        $this->assertSame(11, $grid->indexOf(new GridPosition(3, 4)));

        foreach ($grid->areas() as $index => $area) {
            $this->assertSame($index, $grid->indexOf($area->position));
            $this->assertTrue($grid->positionAt($index)->equals($area->position));
        }
    }

    public function test_position_at_rejects_indexes_outside_the_grid(): void
    {
        $this->expectException(OutOfRangeException::class);

        (new CityGrid(3, 4))->positionAt(12);
    }

    public function test_neighbours_follow_the_grid_directions(): void
    {
        $grid = new CityGrid(3, 4);
        $centre = new GridPosition(2, 2);

        $this->assertSame('1,2', $grid->neighbour($centre, Direction::Up)->key());
        $this->assertSame('3,2', $grid->neighbour($centre, Direction::Down)->key());
        $this->assertSame('2,1', $grid->neighbour($centre, Direction::Left)->key());
        $this->assertSame('2,3', $grid->neighbour($centre, Direction::Right)->key());
    }

    public function test_there_is_no_neighbour_beyond_the_edge(): void
    {
        $grid = new CityGrid(3, 4);

        $this->assertNull($grid->neighbour(new GridPosition(1, 1), Direction::Up));
        $this->assertNull($grid->neighbour(new GridPosition(1, 1), Direction::Left));
        $this->assertNull($grid->neighbour(new GridPosition(3, 4), Direction::Down));
        $this->assertNull($grid->neighbour(new GridPosition(3, 4), Direction::Right));
    }

    public function test_position_key_and_label(): void
    {
        $position = new GridPosition(2, 3);

        $this->assertSame('2,3', $position->key());
        $this->assertSame('Rij 2, Kolom 3', $position->label());
        $this->assertTrue(GridPosition::fromKey('2,3')->equals($position));
    }

    #[DataProvider('invalidKeys')]
    public function test_invalid_position_keys_are_rejected(string $key): void
    {
        $this->expectException(InvalidArgumentException::class);

        GridPosition::fromKey($key);
    }

    public static function invalidKeys(): array
    {
        return [
            'empty' => [''],
            'single number' => ['3'],
            'zero row' => ['0,1'],
            'text' => ['a,b'],
        ];
    }

    public function test_functions_are_mapped_and_resolved_from_the_catalog(): void
    {
        $catalog = [
            'housing' => ['name' => 'Wonen', 'description' => 'Ruimte voor woningen.'],
            'parks' => ['name' => 'Parken'],
        ];

        $grid = new CityGrid(3, 4, [], ['2,3' => ['housing', 'parks']], $catalog);
        $area = $grid->areaAt(new GridPosition(2, 3));

        $this->assertTrue($area->hasFunctions());
        $this->assertSame([
            ['id' => 'housing', 'name' => 'Wonen', 'description' => 'Ruimte voor woningen.'],
            ['id' => 'parks', 'name' => 'Parken', 'description' => null],
        ], $area->functions());
    }

    public function test_unmapped_area_has_no_functions(): void
    {
        $grid = new CityGrid(2, 2, [], ['1,2' => ['parks']], [
            'parks' => ['name' => 'Parken'],
        ]);

        $area = $grid->areaAt(new GridPosition(1, 1));

        $this->assertFalse($area->hasFunctions());
        $this->assertSame([], $area->functions());
    }

    public function test_function_mapping_outside_the_grid_is_rejected(): void
    {
        $this->expectException(OutOfRangeException::class);

        new CityGrid(3, 4, [], ['4,1' => ['parks']], [
            'parks' => ['name' => 'Parken'],
        ]);
    }

    public function test_unknown_function_identifier_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown function identifier [unknown]');

        new CityGrid(3, 4, [], ['2,3' => ['unknown']], [
            'parks' => ['name' => 'Parken'],
        ]);
    }

    public function test_malformed_function_list_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CityGrid(3, 4, [], ['2,3' => 'parks'], [
            'parks' => ['name' => 'Parken'],
        ]);
    }

    public function test_duplicate_function_identifier_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate function identifier [parks]');

        new CityGrid(3, 4, [], ['2,3' => ['parks', 'parks']], [
            'parks' => ['name' => 'Parken'],
        ]);
    }

    public function test_functions_can_be_retrieved_directly_by_position(): void
    {
        $grid = new CityGrid(2, 2, [], ['2,1' => ['parks']], [
            'parks' => ['name' => 'Parken', 'description' => 'Groene ruimte.'],
        ]);

        $this->assertSame([
            ['id' => 'parks', 'name' => 'Parken', 'description' => 'Groene ruimte.'],
        ], $grid->functionsAt(new GridPosition(2, 1)));

        $this->assertSame([], $grid->functionsAt(new GridPosition(1, 1)));
    }

    public function test_catalog_entry_requires_a_name(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must define a non-empty name');

        new CityGrid(2, 2, [], [], [
            'parks' => ['description' => 'Groene ruimte.'],
        ]);
    }

    public function test_catalog_description_must_be_a_string(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('has an invalid description');

        new CityGrid(2, 2, [], [], [
            'parks' => ['name' => 'Parken', 'description' => ['invalid']],
        ]);
    }

    public function test_functions_include_quality_of_life_when_an_impact_model_is_provided(): void
    {
        $catalog = [
            'parks' => [
                'name' => 'Parken',
                'impact' => [
                    'value' => 5,
                    'category' => 'green',
                    'explanation' => 'Groen in dit gebied.',
                ],
            ],
        ];

        $impactModel = new QualityOfLifeImpactModel(50, [], [
            '2,3' => [
                'parks' => [
                    'value' => 7,
                    'explanation' => 'Extra groen op deze plek.',
                ],
            ],
        ], 3, 4, $catalog);

        $functions = (new CityGrid(3, 4, [], ['2,3' => ['parks']], $catalog, $impactModel))
            ->areaAt(new GridPosition(2, 3))
            ->functions();

        $this->assertSame(7, $functions[0]['quality_of_life']['value']);
        $this->assertSame('green', $functions[0]['quality_of_life']['category']);
        $this->assertSame('Extra groen op deze plek.', $functions[0]['quality_of_life']['explanation']);
    }
}
