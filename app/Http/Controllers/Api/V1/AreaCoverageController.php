<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AreaCoverageController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $period = DB::table('laua_coverages')->max('data_period');

        $areas = DB::table('laua_coverages')
            ->where('data_period', $period)
            ->orderBy('laua_name')
            ->get([
                'laua',
                'laua_name',
                'full_fibre_pct',
                'gigabit_pct',
                'unable_30_pct',
            ])
            ->map(fn ($area) => [
                'laua'           => $area->laua,
                'laua_name'      => $area->laua_name,
                'full_fibre_pct' => (float) $area->full_fibre_pct,
                'gigabit_pct'    => (float) $area->gigabit_pct,
                'unable_30_pct'  => (float) $area->unable_30_pct,
            ]);

        return response()->json([
            'data_period' => $period,
            'areas'       => $areas,
        ]);
    }
}