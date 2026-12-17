<?php

namespace Tests\Feature;

use App\City\CityGrid;
use App\City\GridPosition;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class CityGridTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_home_page_shows_the_city_area_section(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $title = $this->xpath($response->getContent())->query('//section/h2[@id="city-grid-title"]');

        $this->assertCount(1, $title);
        $this->assertSame('Stadsgebied', trim($title->item(0)->textContent));
    }

    public function test_grid_contains_one_cell_for_every_row_and_column(): void
    {
        $cells = $this->cells($this->get('/')->getContent());

        $positions = [];

        foreach ($cells as $cell) {
            $positions[] = $cell->getAttribute('data-row').','.$cell->getAttribute('data-col');
        }

        $expected = [];

        for ($row = 1; $row <= 3; $row++) {
            for ($column = 1; $column <= 4; $column++) {
                $expected[] = "{$row},{$column}";
            }
        }

        $this->assertCount(12, $cells);
        $this->assertSame($expected, $positions);
    }

    public function test_all_cells_are_empty_when_no_destinations_are_assigned(): void
    {
        $cells = $this->cells($this->get('/')->getContent());

        $this->assertCount(12, $cells);

        foreach ($cells as $cell) {
            $label = $cell->getElementsByTagName('span')->item(0);

            $this->assertTrue($label->hasAttribute('data-city-cell-label'));
            $this->assertSame('Leeg', trim($label->textContent));
        }
    }

    public function test_cells_are_unselected_buttons(): void
    {
        $cells = $this->cells($this->get('/')->getContent());

        foreach ($cells as $cell) {
            $this->assertSame('button', $cell->nodeName);
            $this->assertSame('button', $cell->getAttribute('type'));
            $this->assertSame('false', $cell->getAttribute('aria-pressed'));
        }
    }

    public function test_each_cell_has_a_tooltip_with_its_position(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());

        foreach ($xpath->query('//*[@data-city-cell]') as $cell) {
            $tooltip = $xpath->query('.//*[@data-city-cell-tooltip]', $cell);
            $position = "Rij {$cell->getAttribute('data-row')}, Kolom {$cell->getAttribute('data-col')}";

            $this->assertCount(1, $tooltip);
            $this->assertSame($position, trim($tooltip->item(0)->textContent));
            $this->assertSame("{$position}: Leeg", $cell->getAttribute('aria-label'));
        }
    }

    public function test_no_area_is_selected_initially(): void
    {
        $status = $this->xpath($this->get('/')->getContent())->query('//*[@data-city-grid-selection]');

        $this->assertCount(1, $status);
        $this->assertSame('Geen gebied geselecteerd', trim($status->item(0)->textContent));
    }

    public function test_grid_size_follows_the_configuration(): void
    {
        config([
            'metropolis.grid.rows' => 2,
            'metropolis.grid.columns' => 5,
            'metropolis.grid.destinations' => [],
            'metropolis.grid.functions' => [],
        ]);

        $response = $this->get('/');

        $this->assertCount(10, $this->cells($response->getContent()));
        $response->assertSee('repeat(5, minmax(5rem, 1fr))', false);
        $response->assertSee('2 rijen en 5 kolommen.');
    }

    public function test_grid_scrolls_horizontally_instead_of_shrinking_on_small_screens(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());

        $grid = $xpath->query('//*[@data-city-grid-scroll]/*[@data-city-grid]');

        $this->assertCount(1, $grid);
        $this->assertStringContainsString('overflow-x-auto', $grid->item(0)->parentNode->getAttribute('class'));
        $this->assertStringContainsString('minmax(5rem, 1fr)', $grid->item(0)->getAttribute('style'));
    }

    public function test_grid_is_a_labelled_group_with_keyboard_instructions(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());

        $grid = $xpath->query('//*[@data-city-grid]')->item(0);
        $instructions = $xpath->query('//*[@id="'.$grid->getAttribute('aria-describedby').'"]');

        $this->assertSame('grid', $grid->getAttribute('role'));
        $this->assertSame('3', $grid->getAttribute('aria-rowcount'));
        $this->assertSame('4', $grid->getAttribute('aria-colcount'));
        $this->assertCount(1, $instructions);
        $this->assertStringContainsString('3 rijen en 4 kolommen.', $instructions->item(0)->textContent);
        $this->assertStringContainsString('pijltjestoetsen', $instructions->item(0)->textContent);
    }

    public function test_tooltips_are_hidden_from_screen_readers(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());

        foreach ($xpath->query('//*[@data-city-cell-tooltip]') as $tooltip) {
            $this->assertSame('true', $tooltip->getAttribute('aria-hidden'));
        }
    }

    public function test_cells_have_a_visible_focus_style(): void
    {
        foreach ($this->cells($this->get('/')->getContent()) as $cell) {
            $this->assertStringContainsString('focus-visible:outline-3', $cell->getAttribute('class'));
        }
    }

    public function test_page_language_matches_the_dutch_content(): void
    {
        $html = $this->xpath($this->get('/')->getContent())->query('//html')->item(0);

        $this->assertSame('nl', $html->getAttribute('lang'));
    }

    public function test_grid_exposes_its_dimensions(): void
    {
        $grid = $this->xpath($this->get('/')->getContent())->query('//*[@data-city-grid]')->item(0);

        $this->assertSame('3', $grid->getAttribute('data-rows'));
        $this->assertSame('4', $grid->getAttribute('data-columns'));
    }

    public function test_each_cell_is_identified_by_its_area_key(): void
    {
        foreach ($this->cells($this->get('/')->getContent()) as $cell) {
            $this->assertSame(
                $cell->getAttribute('data-row').','.$cell->getAttribute('data-col'),
                $cell->getAttribute('data-area'),
            );
        }
    }

    public function test_configured_functions_are_exposed_on_the_matching_area(): void
    {
        config([
            'metropolis.grid.function_catalog' => [
                'housing' => ['name' => 'Wonen', 'description' => 'Ruimte voor woningen.'],
                'parks' => ['name' => 'Parken'],
            ],
            'metropolis.grid.functions' => [
                '2,3' => ['housing', 'parks'],
            ],
            'metropolis.quality_of_life.area_function_impacts' => [],
        ]);

        $xpath = $this->xpath($this->get('/')->getContent());
        $cell = $xpath->query('//*[@data-city-cell][@data-area="2,3"]')->item(0);

        $functions = json_decode(html_entity_decode($cell->getAttribute('data-functions')), true);

        $this->assertSame([
            ['id' => 'housing', 'name' => 'Wonen', 'description' => 'Ruimte voor woningen.'],
            ['id' => 'parks', 'name' => 'Parken', 'description' => null],
        ], $functions);
    }

    public function test_unmapped_area_exposes_an_empty_function_list(): void
    {
        config([
            'metropolis.grid.function_catalog' => [
                'parks' => ['name' => 'Parken'],
            ],
            'metropolis.grid.functions' => [],
            'metropolis.quality_of_life.area_function_impacts' => [],
        ]);

        $xpath = $this->xpath($this->get('/')->getContent());

        foreach ($xpath->query('//*[@data-city-cell]') as $cell) {
            $this->assertTrue($cell->hasAttribute('data-functions'));
            $this->assertSame([], json_decode(html_entity_decode($cell->getAttribute('data-functions')), true));
        }
    }

    public function test_functions_panel_is_rendered_with_initial_and_live_region_states(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());

        $panel = $xpath->query('//*[@data-city-area-functions]');
        $this->assertCount(1, $panel);

        $subtitle = $xpath->query('.//*[@data-city-area-functions-subtitle]', $panel->item(0));
        $empty = $xpath->query('.//*[@data-city-area-functions-empty]', $panel->item(0));
        $list = $xpath->query('.//*[@data-city-area-functions-list]', $panel->item(0));
        $announcement = $xpath->query('.//*[@data-city-area-functions-announcement]', $panel->item(0));
        $title = $xpath->query('.//h2[@id="city-area-functions-title"]', $panel->item(0));

        $this->assertSame('Geen gebied geselecteerd', trim($subtitle->item(0)->textContent));
        $this->assertStringContainsString('Selecteer een gebied', trim($empty->item(0)->textContent));
        $this->assertTrue($list->item(0)->hasAttribute('hidden'));
        $this->assertSame('0', $list->item(0)->getAttribute('tabindex'));
        $this->assertStringContainsString('focus-visible:outline-3', $list->item(0)->getAttribute('class'));
        $this->assertSame('status', $announcement->item(0)->getAttribute('role'));
        $this->assertSame('polite', $announcement->item(0)->getAttribute('aria-live'));
        $this->assertCount(1, $title);
        $this->assertSame('Mogelijke functies in gebied', trim($title->item(0)->textContent));
    }

    public function test_function_list_is_described_by_keyboard_instructions(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());

        $list = $xpath->query('//*[@data-city-area-functions-list]')->item(0);
        $instructions = $xpath->query('//*[@id="city-area-functions-instructions"]');

        $this->assertContains('city-area-functions-instructions', explode(' ', $list->getAttribute('aria-describedby')));
        $this->assertCount(1, $instructions);
        $this->assertStringContainsString('pijl omhoog en omlaag', $instructions->item(0)->textContent);
        $this->assertStringContainsString('Escape', $instructions->item(0)->textContent);
    }

    public function test_only_one_functions_panel_is_rendered(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());

        $this->assertCount(1, $xpath->query('//*[@data-city-area-functions]'));
    }

    public function test_quality_of_life_impact_panel_is_rendered_with_calculation_endpoint(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());
        $panel = $xpath->query('//*[@data-city-quality-of-life]')->item(0);

        $this->assertNotNull($panel);
        $this->assertSame('50', $panel->getAttribute('data-baseline'));
        $this->assertStringContainsString('/quality-of-life/assignment', $panel->getAttribute('data-calculate-url'));
        $this->assertCount(1, $xpath->query('//*[@data-city-qol-benefits-list]'));
        $this->assertCount(1, $xpath->query('//*[@data-city-qol-drawbacks-list]'));
        $this->assertCount(1, $xpath->query('//meta[@name="csrf-token"]'));
    }

    public function test_impact_panel_is_keyboard_reachable_and_labels_its_score_and_trade_offs(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());
        $panel = $xpath->query('//*[@data-city-quality-of-life]')->item(0);

        $this->assertSame('region', $panel->getAttribute('role'));
        $this->assertSame('0', $panel->getAttribute('tabindex'));
        $this->assertStringContainsString('focus-visible:outline-3', $panel->getAttribute('class'));
        $this->assertCount(1, $xpath->query('.//h2[@id="'.$panel->getAttribute('aria-labelledby').'"]', $panel));
        $this->assertSame('city-qol-score city-qol-subtitle', $panel->getAttribute('aria-describedby'));
        $this->assertCount(1, $xpath->query('.//*[@id="city-qol-score"]//*[@data-city-qol-city-total]', $panel));
        $this->assertCount(1, $xpath->query('.//*[@id="city-qol-subtitle"]', $panel));
        $this->assertCount(1, $xpath->query('.//*[@data-city-qol-score-range][@aria-hidden="true"]', $panel));
        $this->assertCount(1, $xpath->query('.//*[@data-city-qol-score-description]', $panel));

        foreach (['benefits', 'drawbacks'] as $group) {
            $list = $xpath->query(".//ul[@data-city-qol-{$group}-list]", $panel)->item(0);
            $this->assertCount(1, $xpath->query('.//h3[@id="'.$list->getAttribute('aria-labelledby').'"]', $panel));
        }
    }

    public function test_impact_panel_announces_results_loading_and_errors(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());
        $panel = $xpath->query('//*[@data-city-quality-of-life]')->item(0);

        $this->assertCount(1, $xpath->query('.//*[@data-city-qol-announcement][@role="status"][@aria-live="polite"][@aria-atomic="true"]', $panel));
        $this->assertCount(1, $xpath->query('.//*[@data-city-qol-loading][@role="status"]', $panel));
        $this->assertCount(1, $xpath->query('.//*[@data-city-qol-error][@role="alert"]', $panel));
        $this->assertCount(1, $xpath->query('.//*[@data-city-qol-details][@aria-busy="false"]', $panel));
    }

    public function test_configured_catalog_contains_the_acceptance_example_functions(): void
    {
        $grid = CityGrid::fromConfig();

        $this->assertSame([], $grid->areaAt(new GridPosition(1, 4))->functions());
        $this->assertContains('housing', array_column($grid->areaAt(new GridPosition(1, 1))->functions(), 'id'));
        $this->assertContains('parks', array_column($grid->areaAt(new GridPosition(1, 1))->functions(), 'id'));
        $this->assertContains('commercial', array_column($grid->areaAt(new GridPosition(1, 3))->functions(), 'id'));
    }

    public function test_functions_expose_quality_of_life_impacts_for_the_grid_position(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());
        $cell = $xpath->query('//*[@data-city-cell][@data-area="1,1"]')->item(0);

        $functions = json_decode(html_entity_decode($cell->getAttribute('data-functions')), true);
        $housing = collect($functions)->firstWhere('id', 'housing');

        $this->assertSame(2, $housing['quality_of_life']['value']);
        $this->assertSame('housing', $housing['quality_of_life']['category']);
        $this->assertStringContainsString('drukte', $housing['quality_of_life']['explanation']);
    }

    public function test_explicit_aria_gridcell_semantics_and_coordinate_metadata(): void
    {
        $xpath = $this->xpath($this->get('/')->getContent());

        $grid = $xpath->query('//*[@data-city-grid]')->item(0);

        $this->assertCount(3, $xpath->query('.//*[@role="row"]', $grid));

        foreach ($xpath->query('.//*[@role="row"]', $grid) as $rowIndex => $row) {
            $this->assertSame((string) ($rowIndex + 1), $row->getAttribute('aria-rowindex'));
            $this->assertCount(4, $xpath->query('.//*[@role="gridcell"]', $row));
        }

        foreach ($this->cells($this->get('/')->getContent()) as $cell) {
            $gridCell = $cell->parentNode;
            $this->assertSame('gridcell', $gridCell->getAttribute('role'));
            $this->assertSame('false', $gridCell->getAttribute('aria-selected'));
            $this->assertSame($cell->getAttribute('data-row'), $gridCell->getAttribute('aria-rowindex'));
            $this->assertSame($cell->getAttribute('data-col'), $gridCell->getAttribute('aria-colindex'));
        }
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR);

        return new DOMXPath($document);
    }

    private function cells(string $html): array
    {
        return iterator_to_array($this->xpath($html)->query('//*[@data-city-cell]'));
    }
}
