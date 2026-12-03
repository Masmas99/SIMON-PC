<?php

use App\Http\Controllers\Api\AgentController;
use Illuminate\Support\Facades\Route;

Route::prefix('agent')
    ->middleware(['agent.key', 'throttle:agent-api'])
    ->group(function () {
        Route::post('/register', [AgentController::class, 'register'])->middleware('throttle:agent-register');
        Route::post('/heartbeat', [AgentController::class, 'heartbeat']);
        Route::post('/status', [AgentController::class, 'status']);
        Route::post('/hardware', [AgentController::class, 'hardware']);
        Route::post('/software', [AgentController::class, 'software']);
        Route::post('/processes', [AgentController::class, 'processes']);
        Route::post('/screenshot', [AgentController::class, 'screenshot']);
        Route::post('/commands/pending', [AgentController::class, 'pendingCommand']);
        Route::post('/commands/result', [AgentController::class, 'commandResult']);
    });
