<?php

namespace App\Http\Controllers;

use App\City\CityAssignments;
use App\City\CityGrid;
use App\City\GridPosition;
use App\City\QualityOfLifeCalculator;
use App\Http\Requests\CalculateQualityOfLifeAssignmentRequest;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class QualityOfLifeController extends Controller
{
    public function calculateAssignment(CalculateQualityOfLifeAssignmentRequest $request): JsonResponse
    {
        try {
            $grid = CityGrid::fromConfig();
            $calculator = QualityOfLifeCalculator::fromConfigGrid($grid);
            $position = GridPosition::fromKey($request->string('area')->toString());
            $assignments = CityAssignments::fromArray($request->input('assignments', []));
            $functionId = $request->input('function_id');

            $change = $calculator->afterAssignment(
                $assignments,
                $position,
                is_string($functionId) && $functionId !== '' ? $functionId : null,
            );

            return response()->json($change->toArray());
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
