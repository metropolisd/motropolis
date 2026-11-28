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
            $this->assertSame('Leeg', trim($cell->textContent));
        }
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
