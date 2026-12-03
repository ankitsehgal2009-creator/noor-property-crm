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
        abort_unless(Feature::on('public_site'), 404);
    }

    public function home()
    {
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
        $data = $request->validate(['name' => 'required|string|max:100', 'phone' => 'required|string|min:10|max:15', 'message' => 'nullable|string|max:1000',
            'property_id' => 'nullable|exists:properties,id', 'consent' => 'nullable|boolean', 'want_visit' => 'nullable|boolean', 'website' => 'max:0']);
        $phone = Lead::normalizePhone($data['phone']);
        $property = ! empty($data['property_id']) ? Property::find($data['property_id']) : null;
        $lead = Lead::where('phone', $phone)->first();
        if (! $lead) {
            $lead = Lead::create(['name' => $data['name'], 'phone' => $phone, 'source' => 'website', 'property_id' => $property?->id, 'property_type' => $property?->type,
                'preferred_sectors' => $property?->sector, 'notes' => $data['message'] ?? null, 'whatsapp_opt_in' => $request->boolean('consent'),
                'opt_in_source' => $request->boolean('consent') ? 'website form consent' : null, 'opt_in_at' => $request->boolean('consent') ? now() : null]);
            app(AutomationEngine::class)->fire('lead_created', $lead);
        } elseif ($request->boolean('consent') && ! $lead->whatsapp_opt_in) {
            $lead->update(['whatsapp_opt_in' => true, 'opt_in_source' => 'website form consent', 'opt_in_at' => now()]);
        }
        LeadActivity::create(['lead_id' => $lead->id, 'type' => 'system', 'body' => __('Website enquiry').($property ? ': '.$property->title : '').($request->boolean('want_visit') ? ' · '.__('wants a site visit') : '').(! empty($data['message']) ? "\n".$data['message'] : '')]);
        InboxNotification::send($lead->assigned_to ?? \App\Models\User::where('role', 'owner')->value('id'), __('Website enquiry from :name', ['name' => $lead->name]), $property?->title, route('leads.show', $lead));
        return back()->with('ok', __('Thank you! We will call you shortly.'));
    }

    public function about()
    {
        $this->guard();
        return view('site.about');
    }

    public function privacy()
    {
        return view('site.privacy');
    }

    public function sitemap()
    {
        $props = Property::public()->get(['slug', 'updated_at']);
        $sectors = Property::public()->whereNotNull('sector')->distinct()->pluck('sector');
        return response()->view('site.sitemap', compact('props', 'sectors'))->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        return response("User-agent: *\nDisallow: /app\nDisallow: /for/\nDisallow: /login\nSitemap: ".route('public.sitemap')."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
