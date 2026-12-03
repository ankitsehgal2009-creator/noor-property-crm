<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CapturedListing;
use App\Models\CompetitorListing;
use App\Models\Contact;
use App\Models\ExtToken;
use App\Models\Property;
use App\Models\Setting;
use App\Support\Capture;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** "Captured properties": listings saved by the Chrome extension, the extension download and its keys. */
class CaptureController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'new');
        $q = CapturedListing::query()->with(['capturer', 'property'])
            ->when($status !== 'all', fn ($w) => $w->where('status', $status))
            ->when($request->filled('portal'), fn ($w) => $w->where('portal', $request->input('portal')))
            ->when($request->filled('type'), fn ($w) => $w->where('property_type', $request->input('type')))
            ->when($request->filled('purpose'), fn ($w) => $w->where('purpose', $request->input('purpose')))
            ->when($request->filled('q'), function ($w) use ($request) {
                $s = '%'.$request->input('q').'%';
                $w->where(fn ($x) => $x->where('title', 'like', $s)->orWhere('location', 'like', $s)->orWhere('sector', 'like', $s)->orWhere('contact_name', 'like', $s));
            })
            ->when($request->boolean('dropped'), fn ($w) => $w->whereNotNull('previous_price')->whereColumn('price', '<', 'previous_price'));
        $sort = $request->input('sort', 'recent');
        match ($sort) {
            'price' => $q->orderByRaw('price is null')->orderBy('price'),
            'rate' => $q->orderByRaw('rate is null')->orderBy('rate'),
            default => $q->latest('last_seen_at'),
        };
        return view('capture.index', ['title' => __('Captured properties'), 'subtitle' => __('Listings saved from property portals by the Chrome extension'), 'active' => 'capture',
            'items' => $q->paginate(24)->withQueryString(), 'status' => $status, 'showPhone' => $request->user()->canSeeOwnerContacts(),
            'portals' => CapturedListing::query()->distinct()->orderBy('portal')->pluck('portal')->filter(),
            'counts' => CapturedListing::query()->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'sub' => Capture::subscription()]);
    }

    public function import(Request $request, CapturedListing $listing)
    {
        if ($listing->property_id && $listing->property) {
            return redirect()->route('properties.edit', $listing->property);
        }
        $contact = $this->contactFor($listing);
        $unit = in_array($listing->area_unit, ['sqft', 'sqyd', 'gaj', 'sqm', 'marla', 'kanal', 'bigha', 'acre'], true) ? $listing->area_unit : 'sqyd';
        $note = trim(__('Captured from :portal on :date.', ['portal' => $listing->portal ?: __('a portal'), 'date' => now()->format('d M Y')])."\n".$listing->url);
        $p = Property::create([
            'title' => Str::limit($listing->title ?: __('Captured property'), 180, ''), 'purpose' => $listing->purpose ?: 'sale',
            'type' => $listing->property_type ?: 'plot', 'sector' => $listing->sector, 'address' => $listing->location,
            'area' => $listing->area, 'area_unit' => $unit, 'rate' => $listing->rate,
            'bedrooms' => $listing->bhk !== null && $listing->bhk !== '' ? min(20, (int) $listing->bhk) : null,
            'facing' => $listing->extra['Facing'] ?? null,
            'description' => trim(($listing->description ? $listing->description."\n\n" : '').$note),
            'status' => 'draft', 'is_public' => false, 'own_inventory' => false, 'contact_id' => $contact?->id, 'created_by' => $request->user()->id,
        ]);
        $listing->update(['status' => 'imported', 'property_id' => $p->id, 'contact_id' => $contact?->id]);
        AuditLog::record('capture.import', $p, ['listing' => $listing->id]);
        return redirect()->route('properties.edit', $p)->with('ok', __('Saved as a draft in inventory. Check the details and photos, then make it available.'));
    }

    public function saveContact(CapturedListing $listing)
    {
        $c = $this->contactFor($listing);
        if (! $c) {
            return back()->with('bad', __('This listing shows no name or phone number.'));
        }
        $listing->update(['contact_id' => $c->id]);
        return back()->with('ok', __(':name saved in Owners & brokers.', ['name' => $c->name]));
    }

    public function competitor(CapturedListing $listing)
    {
        CompetitorListing::create([
            'competitor' => Str::limit($listing->contact_name ?: ($listing->posted_by ?: ($listing->portal ?: __('Portal'))), 250, ''),
            'property_type' => $listing->property_type, 'sector' => $listing->sector ?: Str::limit((string) $listing->location, 250, ''),
            'area' => $listing->area, 'area_unit' => $listing->area_unit ?: 'sqyd', 'rate' => $listing->rate,
            'source' => Str::limit($listing->portal.' · '.$listing->url, 250, ''), 'note' => Str::limit((string) $listing->title, 500), 'seen_on' => now()->toDateString(),
        ]);
        return back()->with('ok', __('Added to the competitor tracker.'));
    }

    public function status(Request $request, CapturedListing $listing)
    {
        $listing->update(['status' => $request->input('status') === 'ignored' ? 'ignored' : 'new']);
        return back();
    }

    public function bulk(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|max:100', 'ids.*' => 'integer', 'action' => 'required|in:ignore,restore,delete']);
        $q = CapturedListing::whereIn('id', $data['ids']);
        $n = match ($data['action']) {
            'ignore' => $q->update(['status' => 'ignored']),
            'restore' => $q->where('status', 'ignored')->update(['status' => 'new']),
            'delete' => $request->user()->isOwner() ? $q->delete() : 0,
        };
        return back()->with('ok', __(':n listings updated.', ['n' => $n]));
    }

    private function contactFor(CapturedListing $l): ?Contact
    {
        if ($l->contact_id && ($c = Contact::find($l->contact_id))) {
            return $c;
        }
        $phone = collect($l->phones ?? [])->first();
        $digits = $phone ? substr(preg_replace('/\D/', '', $phone), -10) : null;
        if ($digits && ($c = Contact::where('phone', 'like', '%'.$digits)->first())) {
            return $c;
        }
        if (! $phone && ! $l->contact_name) {
            return null;
        }
        $type = preg_match('/dealer|agent|broker/i', (string) $l->posted_by) ? 'broker' : (preg_match('/builder|developer/i', (string) $l->posted_by) ? 'developer' : 'owner');
        return Contact::create(['type' => $type, 'name' => $l->contact_name ?: __(':portal contact', ['portal' => $l->portal ?: __('Portal')]),
            'phone' => $digits, 'notes' => __('From a listing captured on :portal: :url', ['portal' => $l->portal, 'url' => $l->url])]);
    }

    /* ---------------- extension download, keys and settings ---------------- */

    public function extension(Request $request)
    {
        $u = $request->user();
        $tokens = ExtToken::with('user')->whereNull('revoked_at')->when(! $u->isOwner(), fn ($q) => $q->where('user_id', $u->id))->latest()->get();
        return view('capture.extension', ['title' => __('Chrome extension'), 'subtitle' => __('NOOR Property Capture'), 'active' => 'capture',
            'tokens' => $tokens, 'newKey' => session('new_key'), 'sub' => Capture::subscription(), 'version' => Capture::EXT_VERSION,
            'limit' => Setting::get('capture_monthly_limit'), 'delay' => Setting::get('capture_delay') ?: 6, 'maxPages' => Setting::get('capture_max_pages') ?: 10]);
    }

    public function createKey(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80']);
        [, $plain] = ExtToken::issue($request->user(), 'key', $data['name']);
        AuditLog::record('capture.key_created', null, ['name' => $data['name']]);
        return back()->with('new_key', $plain)->with('ok', __('Key created. Copy it now — it will not be shown again.'));
    }

    public function revokeKey(Request $request, ExtToken $token)
    {
        abort_unless($request->user()->isOwner() || $token->user_id === $request->user()->id, 403);
        $token->update(['revoked_at' => now()]);
        AuditLog::record('capture.key_revoked', null, ['token' => $token->id]);
        return back()->with('ok', __('Signed out. That browser must sign in again.'));
    }

    public function saveSettings(Request $request)
    {
        abort_unless($request->user()->isOwner(), 403);
        $data = $request->validate(['capture_monthly_limit' => 'nullable|integer|min:0|max:1000000', 'capture_delay' => 'required|integer|min:3|max:60',
            'capture_max_pages' => 'required|integer|min:1|max:50']);
        foreach ($data as $k => $v) {
            Setting::put($k, $v);
        }
        AuditLog::record('settings.capture');
        return back()->with('ok', __('Saved.'));
    }

    /** The extension as a zip with this CRM's address written in, so it connects with no setup. */
    public function download()
    {
        $src = resource_path('extension');
        abort_unless(is_dir($src), 404);
        $base = rtrim(url('/'), '/');
        $host = parse_url($base, PHP_URL_SCHEME).'://'.parse_url($base, PHP_URL_HOST).(parse_url($base, PHP_URL_PORT) ? ':'.parse_url($base, PHP_URL_PORT) : '');
        $tmp = tempnam(sys_get_temp_dir(), 'ext');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $f) {
            $rel = 'noor-property-capture/'.str_replace('\\', '/', substr($f->getPathname(), strlen($src) + 1));
            $body = file_get_contents($f->getPathname());
            if (str_ends_with($rel, '/config.js')) {
                $body = preg_replace("/export const DEFAULT_SITE_URL = '[^']*';/", "export const DEFAULT_SITE_URL = '".addslashes($base)."';", $body);
                $body = preg_replace("/export const SITE_NAME = '[^']*';/", "export const SITE_NAME = '".addslashes(Setting::get('business_short') ?: 'NOOR')."';", $body);
            } elseif (str_ends_with($rel, '/manifest.json')) {
                $m = json_decode($body, true);
                array_unshift($m['host_permissions'], $host.'/*');
                $m['host_permissions'] = array_values(array_unique($m['host_permissions']));
                $body = json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
            }
            $zip->addFromString($rel, $body);
        }
        $zip->close();
        return response()->download($tmp, 'noor-property-capture-'.Capture::EXT_VERSION.'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /* ---------------- "Sign in on the website" from the extension ---------------- */

    private function validRedirect(?string $uri): bool
    {
        return (bool) preg_match('#^https://[a-p]{32}\.chromiumapp\.org/[\w\-/]*$#', (string) $uri);
    }

    public function start(Request $request)
    {
        $uri = $request->query('redirect_uri');
        abort_unless($this->validRedirect($uri) && preg_match('/^[\w\-]{8,80}$/', (string) $request->query('state')), 400, 'Bad extension request');
        abort_unless($request->user()->canCapture(), 403, __('Your login cannot use Property Capture. Ask the owner.'));
        return view('capture.connect', ['uri' => $uri, 'state' => $request->query('state'), 'device' => Str::limit((string) $request->query('device', 'Chrome'), 60)]);
    }

    public function approve(Request $request)
    {
        $data = $request->validate(['redirect_uri' => 'required|string', 'state' => 'required|string|max:80', 'device' => 'nullable|string|max:80', 'decision' => 'required|in:allow,deny']);
        abort_unless($this->validRedirect($data['redirect_uri']) && $request->user()->canCapture(), 400);
        if ($data['decision'] === 'deny') {
            return redirect()->away($data['redirect_uri'].'#'.http_build_query(['error' => 'denied', 'state' => $data['state']]));
        }
        [, $plain] = ExtToken::issue($request->user(), 'session', $data['device'] ?: 'Chrome');
        AuditLog::record('capture.extension_login', null, ['via' => 'website']);
        return redirect()->away($data['redirect_uri'].'#'.http_build_query(['token' => $plain, 'state' => $data['state']]));
    }
}
