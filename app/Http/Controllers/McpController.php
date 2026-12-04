<?php

namespace App\Http\Controllers;

use App\Models\McpToken;
use App\Services\McpServer;
use App\Support\Feature;
use Illuminate\Http\Request;

class McpController extends Controller
{
    public function info()
    {
        return response()->json(['name' => 'NOOR Property CRM MCP server', 'transport' => 'HTTP POST JSON-RPC 2.0', 'auth' => 'Bearer token from Admin → MCP']);
    }

    public function handle(Request $request)
    {
        $raw = (string) $request->bearerToken();
        $token = $raw ? McpToken::withoutGlobalScope('tenant')->where('token_hash', hash('sha256', $raw))->first() : null;
        \App\Support\Tenancy::set($token?->tenant_id ? \App\Models\Tenant::find($token->tenant_id) : null);
        if ($token && (! Feature::on('mcp') || ! \App\Support\Tenancy::current()?->canUse())) {
            return response()->json(['error' => 'MCP is switched off for this account'], 403);
        }
        if (! $token || ! $token->isValid() || ! $token->user()->withoutGlobalScope('tenant')->first()?->active) {
            return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32001, 'message' => 'Invalid or expired token']], 401)
                ->header('WWW-Authenticate', 'Bearer');
        }
        $token->update(['last_used_at' => now()]);
        auth()->setUser($token->user()->withoutGlobalScope('tenant')->first());
        $server = new McpServer($token);
        $payload = $request->json()->all();
        if (array_is_list($payload)) {
            $out = array_values(array_filter(array_map(fn ($r) => $server->handle($r), $payload)));
            return $out ? response()->json($out) : response('', 202);
        }
        $res = $server->handle($payload);
        return $res ? response()->json($res) : response('', 202);
    }
}
