<?php

use App\Mcp\ShopServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

// For AI assistants. No session and no sign-in, so nothing here may show or change anything private.

Mcp::web('/mcp', ShopServer::class)->middleware('throttle:agents')->name('mcp');
Route::get('/.well-known/mcp/server-card.json', fn () => response()->json(ShopServer::card(), options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    ->header('Access-Control-Allow-Origin', '*'))->middleware('throttle:agents')->name('mcp.card');
