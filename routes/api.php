<?php

use App\Controllers\School\ReportsController;
use App\Controllers\School\ScoresController;
use App\Controllers\School\StrandsController;
use App\Controllers\School\SubstrandsController;

$router->get('/api/strands', [StrandsController::class, 'apiStrands']);
$router->get('/api/substrands', [SubstrandsController::class, 'apiSubstrands']);
$router->get('/api/scores', [ScoresController::class, 'apiScores']);
$router->post('/api/scores/save', [ScoresController::class, 'saveScores']);


$router->get('/api/school/reports/summative', [ReportsController::class, 'summativeMatrix']);
