<?php

namespace Tests\Feature;

use Tests\TestCase;

class QualityOfLifeAssignmentTest extends TestCase
{
    public function test_it_calculates_quality_of_life_change_for_a_new_assignment(): void
    {
        $response = $this->postJson(route('quality-of-life.assignment'), [
            'area' => '2,3',
            'function_id' => 'parks',
            'assignments' => [],
        ]);

        $response->assertOk()
            ->assertJsonPath('delta', 5)
            ->assertJsonPath('after.total', 55)
            ->assertJsonPath('trade_offs.0.polarity', 'positive')
            ->assertJsonPath('trade_offs.0.category', 'green');
    }

    public function test_it_calculates_negative_trade_offs_for_commercial_assignment(): void
    {
        $response = $this->postJson(route('quality-of-life.assignment'), [
            'area' => '1,3',
            'function_id' => 'commercial',
            'assignments' => [],
        ]);

        $response->assertOk()
            ->assertJsonPath('delta', -1)
            ->assertJsonPath('trade_offs.0.polarity', 'negative');
    }

    public function test_it_rejects_functions_that_are_not_available_in_the_area(): void
    {
        $response = $this->postJson(route('quality-of-life.assignment'), [
            'area' => '1,4',
            'function_id' => 'parks',
            'assignments' => [],
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Function [parks] is not available at [1,4].');
    }

    public function test_it_validates_the_request_payload(): void
    {
        $response = $this->postJson(route('quality-of-life.assignment'), [
            'function_id' => 'parks',
            'assignments' => [],
        ]);

        $response->assertUnprocessable();
    }

    public function test_removing_an_assignment_returns_both_scores(): void
    {
        $response = $this->postJson(route('quality-of-life.assignment'), [
            'area' => '1,2',
            'function_id' => null,
            'assignments' => [
                '1,2' => 'parks',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('previous_function_id', 'parks')
            ->assertJsonPath('new_function_id', null)
            ->assertJsonPath('delta', -5)
            ->assertJsonPath('trade_offs.0.kind', 'removed');
    }
}
