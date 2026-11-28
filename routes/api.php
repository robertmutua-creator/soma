<?php

use App\Controllers\School\StrandsController;
use App\Controllers\School\SubstrandsController;

$router->get('/api/strands', [StrandsController::class, 'apiStrands']);
$router->get('/api/substrands', [SubstrandsController::class, 'apiSubstrands']);
