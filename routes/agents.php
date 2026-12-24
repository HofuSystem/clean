<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\CatalogMcpController;
use Illuminate\Support\Facades\Route;

Route::get('/.well-known/search', [AgentController::class, 'search']);
Route::get('/.well-known/api-catalog', [AgentController::class, 'apiCatalog']);
Route::get('/.well-known/ai-catalog.json', [AgentController::class, 'aiCatalog']);
Route::get('/.well-known/agent-skills/index.json', [AgentController::class, 'skills']);
Route::get('/.well-known/agent-skills/clean-station/SKILL.md', [AgentController::class, 'skill']);
Route::get('/catalog.openapi.json', [AgentController::class, 'openApi']);
Route::get('/mcp/server-card', [AgentController::class, 'card']);
Route::post('/mcp', CatalogMcpController::class);
