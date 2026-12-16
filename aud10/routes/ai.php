<?php

use App\Mcp\Servers\DocsServer;
use Laravel\Mcp\Facades\Mcp;

// For AI apps on this computer (Claude Code, Claude Desktop, Cursor): php artisan mcp:start docs
Mcp::local('docs', DocsServer::class);

// Over HTTP, for remote clients (add ->middleware('auth:sanctum') before going public)
Mcp::web('/mcp/docs', DocsServer::class);
