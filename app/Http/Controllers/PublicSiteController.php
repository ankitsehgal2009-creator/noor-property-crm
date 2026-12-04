<?php

namespace App\Http\Controllers;

use App\Models\InboxNotification;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Property;
use App\Models\Setting;
use App\Models\ShareLink;
use App\Services\AutomationEngine;
use App\Services\SeoService;
use App\Support\Feature;
use Illuminate\Http\Request;

class PublicSiteController extends Controller
{
    private function guard(): void
    {
        abort_unless(\App\Support\Tenancy::current() && Feature::on('public_site'), 404);
    }

    public function home()
    {
        if (! \App\Support\Tenancy::current()) {
            // Main platform domain with no broker chosen: the platform page with pricing and sign-up.
            return view('platform-site.home', ['plans' => \App\Models\Plan::where('active', true)->where('is_public', true)->orderBy('sort')->get()]);
        }
        $this->guard();
        return view('site.home', [
            'featured' => Property::public()->with('images')->where('status', 'available')->orderByDesc('featured')->latest()->limit(6)->get(),
            'sectors' => Property::public()->whereNotNull('sector')->selectRaw('sector, count(*) n')->groupBy('sector')->orderByDesc('n')->limit(8)->get(),
            'types' => Property::public()->selectRaw('type, count(*) n')->groupBy('type')->pluck('n', 'type'),
        ]);
    }

    public function listings(Request $request)
    {
        $this->guard();
        $props = Property::public()->with('images')
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->purpose, fn ($q, $v) => $q->where('purpose', $v))
            ->when($request->sector, fn ($q, $v) => $q->where('sector', $v))
            ->when($request->max, fn ($q, $v) => $q->where('total_price', '<=', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('sector', 'like', "%$s%")))
            ->orderByRaw("case when status = 'available' then 0 else 1 end")->latest()->paginate(18)->withQueryString();
        return view('site.listings', ['props' => $props, 'sectors' => Property::public()->whereNotNull('sector')->distinct()->orderBy('sector')->pluck('sector')]);
    }

    public function area(string $sector)
    {
        $this->guard();
        $props = Property::public()->with('images')->where('sector', $sector)->latest()->paginate(18);
        abort_if($props->isEmpty(), 404);
        return view('site.listings', ['props' => $props, 'sectors' => collect([$sector]), 'areaPage' => $sector]);
    }

    public function property(string $slug)
    {
        $this->guard();
        $p = Property::public()->with('images')->where('slug', $slug)->firstOrFail();
        $p->increment('views');
        $similar = Property::public()->with('images')->where('id', '!=', $p->id)->where('type', $p->type)->where('status', 'available')->limit(3)->get();
        return view('site.property', ['p' => $p, 'similar' => $similar, 'schema' => app(SeoService::class)->schema($p), 'share' => null]);
    }

    public function share(string $token)
    {
        $link = ShareLink::where('token', $token)->firstOrFail();
        abort_if($link->expires_at && $link->expires_at->isPast(), 410, __('This link has expired. Ask your advisor for a new one.'));
        $link->increment('views');
        $link->update(['last_viewed_at' => now()]);
        if ($link->lead_id && $link->views === 1) {
            LeadActivity::create(['lead_id' => $link->lead_id, 'type' => 'system', 'body' => __('Client opened the shared property link')]);
            InboxNotification::send($link->lead?->assigned_to ?? $link->created_by, __(':name opened your property link', ['name' => $link->client_name]), __('Good time to follow up.'), route('leads.show', $link->lead_id));
        }
        return view('site.share', ['link' => $link, 'props' => $link->properties()->get()]);
    }

    public function enquiry(Request $request)
    {
        abort_unless(\App\Support\Tenancy::current(), 404);
        $data = $request->validate(['name' => 'required|string|max:100', 'phone' => 'required|string|min:10|max:15', 'message' => 'nullable|string|max:1000',
            'property_id' => 'nullable|exists:properties,id', 'consent' => 'nullable|boolean', 'want_visit' => 'nullable|boolean', 'website' => 'max:0']);
        $property = ! empty($data['property_id']) ? Property::find($data['property_id']) : null;
        app(\App\Services\LeadIntake::class)->website($data + ['consent' => $request->boolean('consent'), 'want_visit' => $request->boolean('want_visit')], $property);
        return back()->with('ok', __('Thank you! We will call you shortly.'));
    }

    public function about()
    {
        $this->guard();
        return view('site.about');
    }

    public function privacy()
    {
        abort_unless(\App\Support\Tenancy::current(), 404);
        return view('site.privacy');
    }

    public function sitemap()
    {
        $this->guard();
        $props = Property::public()->get(['slug', 'updated_at']);
        $sectors = Property::public()->whereNotNull('sector')->distinct()->pluck('sector');
        return response()->view('site.sitemap', compact('props', 'sectors'))->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        return response("User-agent: *\nDisallow: /app\nDisallow: /for/\nDisallow: /login\nSitemap: ".route('public.sitemap')."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
