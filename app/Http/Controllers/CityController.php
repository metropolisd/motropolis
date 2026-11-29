<?php

namespace App\Http\Controllers;

use App\City\CityGrid;
use Illuminate\View\View;

class CityController extends Controller
{
    public function index(): View
    {
        return view('city.index', [
            'grid' => CityGrid::fromConfig(),
        ]);
    }
}
