<?php

namespace App\Http\Controllers\Informasi;

use App\Domain\Informasi\Services\PopulationStatisticsService;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class StatisticsController extends Controller
{
    public function index(PopulationStatisticsService $service): Response
    {
        return Inertia::render('Statistik/Index', [
            'statistics' => $service->compute(),
        ]);
    }
}
