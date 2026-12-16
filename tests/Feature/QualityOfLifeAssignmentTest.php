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
            ->assertJsonPath('trade_offs.0.polarity', 'negative')
            ->assertJsonPath('trade_offs.0.function_name', 'Commercieel')
            ->assertJsonPath('trade_offs.0.explanation', fn (string $text) => str_contains($text, 'extra verkeer'));
    }

    public function test_replacing_housing_explains_the_local_loss_and_the_benefit_of_parks(): void
    {
        $this->postJson(route('quality-of-life.assignment'), [
            'area' => '1,1',
            'function_id' => 'parks',
            'assignments' => ['1,1' => 'housing'],
        ])->assertOk()
            ->assertJsonPath('delta', 3)
            ->assertJsonPath('trade_offs.0.function_name', 'Wonen')
            ->assertJsonPath('trade_offs.0.value', -2)
            ->assertJsonPath('trade_offs.0.explanation', fn (string $text) => str_contains($text, 'verliest woonruimte'))
            ->assertJsonPath('trade_offs.1.function_name', 'Parken')
            ->assertJsonPath('trade_offs.1.value', 5)
            ->assertJsonPath('trade_offs.1.explanation', fn (string $text) => str_contains($text, 'luchtkwaliteit'));
    }

    public function test_removing_commercial_use_explains_why_the_local_score_recovers(): void
    {
        $this->postJson(route('quality-of-life.assignment'), [
            'area' => '1,3',
            'function_id' => null,
            'assignments' => ['1,3' => 'commercial'],
        ])->assertOk()
            ->assertJsonPath('delta', 1)
            ->assertJsonPath('trade_offs.0.polarity', 'positive')
            ->assertJsonPath('trade_offs.0.explanation', fn (string $text) => str_contains($text, 'neemt de verkeersdruk af'));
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
            ->assertJsonPath('trade_offs.0.kind', 'removed')
            ->assertJsonPath('trade_offs.0.explanation', fn (string $text) => str_contains($text, 'Zonder park'));
    }
}
