<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class CityController extends Controller
{
    public function index(): View
    {
        $rows = config('metropolis.grid.rows');
        $columns = config('metropolis.grid.columns');

        $cells = [];

        for ($row = 1; $row <= $rows; $row++) {
            for ($column = 1; $column <= $columns; $column++) {
                $cells[] = [
                    'row' => $row,
                    'column' => $column,
                    'destination' => null,
                ];
            }
        }

        return view('city.index', [
            'columns' => $columns,
            'cells' => $cells,
        ]);
    }
}
