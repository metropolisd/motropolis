<?php

namespace App\Http\Controllers;

use App\City\CityGrid;
use Illuminate\View\View;

class CityController extends Controller
{
    public function index(): View
    {
        $grid = CityGrid::fromConfig();

        return view('city.index', [
            'grid' => $grid,
            'qualityOfLifeBaseline' => $grid->qualityOfLifeImpactModel()?->baseline ?? 50,
        ]);
    }
}
