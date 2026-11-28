<?php

namespace Tests\Feature;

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
        config(['metropolis.grid.rows' => 2, 'metropolis.grid.columns' => 5]);

        $response = $this->get('/');

        $this->assertCount(10, $this->cells($response->getContent()));
        $response->assertSee('repeat(5, minmax(0, 1fr))', false);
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
