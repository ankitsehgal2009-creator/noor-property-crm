<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CapturedListing;
use App\Models\ExtToken;
use App\Models\User;
use App\Support\Capture;
use App\Support\CaptureParser;
use App\Support\Feature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** JSON API for the NOOR Property Capture Chrome extension, under /api/v1/ext. */
class ExtensionController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string', 'device' => 'nullable|string|max:120']);
        $user = User::withoutGlobalScope('tenant')->where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['ok' => false, 'error' => 'invalid', 'message' => __('Email or password is wrong.')], 422);
        }
        if (! $user->active) {
            return response()->json(['ok' => false, 'error' => 'inactive', 'message' => __('Your account is switched off. Contact the owner.')], 403);
        }
        if (! $user->canCapture()) {
            return response()->json(['ok' => false, 'error' => 'forbidden', 'message' => __('Your login cannot use Property Capture. Ask the owner.')], 403);
        }
        $tenant = $user->tenant_id ? \App\Models\Tenant::find($user->tenant_id) : null;
        if (! $tenant || ! $tenant->canUse()) {
            return response()->json(['ok' => false, 'error' => 'subscription', 'message' => __('Your NOOR subscription has ended or is paused. Renew it in the CRM under Billing.')], 402);
        }
        \App\Support\Tenancy::set($tenant);
        [, $plain] = ExtToken::issue($user, 'session', $data['device'] ?? 'Chrome');
        AuditLog::record('capture.extension_login', null, ['user' => $user->id]);
        return response()->json(Capture::profile($user) + ['token' => $plain]);
    }

    public function register()
    {
        return response()->json(['ok' => false, 'error' => 'closed', 'message' => __('Logins are created by the owner in Settings → Staff & logins.')], 403);
    }

    public function me(Request $request)
    {
        return response()->json(Capture::profile($request->user()));
    }

    public function workspace(Request $request)
    {
        return response()->json(Capture::profile($request->user()) + ['token' => $request->bearerToken()]);
    }

    public function config()
    {
        return response()->json(['ok' => true, 'config' => Capture::config()]);
    }

    public function logout(Request $request)
    {
        $t = $request->attributes->get('ext_token');
        if ($t && $t->kind === 'session') {
            $t->update(['revoked_at' => now()]);
        }
        return response()->json(['ok' => true]);
    }

    public function captures(Request $request)
    {
        if (! Feature::on('capture')) {
            return response()->json(['ok' => false, 'error' => 'disabled', 'message' => __('Property Capture is switched off. Ask your admin to turn it on.')], 403);
        }
        $data = $request->validate([
            'page_url' => 'nullable|string|max:2000', 'portal' => 'nullable|string|max:120', 'page_title' => 'nullable|string|max:300',
            'items' => 'required|array|min:1|max:100', 'items.*.url' => 'required|string|max:1000',
        ]);
        $data['items'] = array_values(array_filter((array) $request->input('items'), 'is_array')); // validate() keeps only the checked keys
        $portal = preg_replace('/^www\./', '', (string) ($data['portal'] ?? parse_url((string) ($data['page_url'] ?? ''), PHP_URL_HOST)));
        $limit = Capture::monthlyLimit();
        $room = $limit === null ? PHP_INT_MAX : max(0, $limit - Capture::usedThisMonth());
        $created = $updated = $over = 0;
        $uid = $request->user()->id;

        DB::transaction(function () use ($data, $portal, &$created, &$updated, &$over, &$room, $uid) {
            foreach ($data['items'] as $item) {
                $url = (string) $item['url'];
                if (! preg_match('#^https?://#i', $url)) {
                    continue;
                }
                $hash = CapturedListing::hashUrl($url);
                $row = CaptureParser::item($item, $portal);
                $existing = CapturedListing::where('url_hash', $hash)->first();
                if ($existing) {
                    $changes = array_filter($row, fn ($v) => $v !== null && $v !== '');
                    if (isset($changes['price']) && $existing->price && abs($existing->price - $changes['price']) > 1) {
                        $changes['previous_price'] = $existing->price;
                    }
                    $existing->fill($changes + ['last_seen_at' => now(), 'times_seen' => $existing->times_seen + 1])->save();
                    $updated++;
                    continue;
                }
                if ($room <= 0) {
                    $over++;
                    continue;
                }
                CapturedListing::create($row + ['url' => $url, 'url_hash' => $hash, 'captured_by' => $uid, 'last_seen_at' => now()]);
                $created++;
                $room--;
            }
        });
        if ($created || $updated) {
            AuditLog::record('capture.upload', null, ['portal' => $portal, 'created' => $created, 'updated' => $updated]);
        }
        return response()->json(['ok' => true, 'result' => ['created' => $created, 'updated' => $updated, 'over_limit' => $over],
            'subscription' => Capture::subscription(), 'view_url' => route('capture.index', ['portal' => $portal ?: null])]);
    }
}
