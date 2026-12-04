<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Services\AutomationEngine;
use App\Services\ImageService;
use App\Services\SeoService;
use App\Support\Area;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        $u = $this->user();
        $props = Property::with('images')
            ->when($u->isPartner(), fn ($q) => $q->where('status', 'available'))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('code', 'like', "%$s%")->orWhere('sector', 'like', "%$s%")))
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->purpose, fn ($q, $v) => $q->where('purpose', $v))
            ->when($request->sector, fn ($q, $v) => $q->where('sector', $v))
            ->when($request->max, fn ($q, $v) => $q->where('total_price', '<=', $v))
            ->latest()->paginate(24)->withQueryString();
        return view('properties.index', ['props' => $props, 'title' => __('Inventory'), 'active' => 'inventory',
            'sectors' => Property::whereNotNull('sector')->distinct()->orderBy('sector')->pluck('sector'),
            'counts' => Property::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')]);
    }

    public function create()
    {
        abort_if($this->user()->isPartner(), 403);
        return view('properties.form', ['p' => new Property(['purpose' => 'sale', 'type' => 'plot', 'area_unit' => 'sqyd', 'status' => 'available', 'is_public' => true, 'hide_address' => true, 'own_inventory' => true, 'city' => \App\Models\Setting::get('business_city', 'New Chandigarh')]),
            'title' => __('Add property'), 'active' => 'inventory', 'contacts' => Contact::orderBy('name')->get()]);
    }

    private function rules(): array
    {
        return [
            'title' => 'required|string|max:200', 'title_hi' => 'nullable|string|max:200', 'purpose' => 'required|in:sale,rent', 'type' => ['required', Rule::in(Property::TYPES)],
            'city' => 'required|string|max:80', 'sector' => 'nullable|string|max:80', 'address' => 'nullable|string|max:255', 'lat' => 'nullable|numeric', 'lng' => 'nullable|numeric',
            'area' => 'nullable|numeric|min:0', 'area_unit' => ['required', Rule::in(array_keys(Area::units()))], 'rate' => 'nullable|numeric|min:0',
            'plc_pct' => 'nullable|numeric|min:0|max:100', 'extra_charges' => 'nullable|numeric|min:0', 'bedrooms' => 'nullable|integer|min:0|max:20', 'bathrooms' => 'nullable|integer|min:0|max:20',
            'facing' => 'nullable|string|max:30', 'road_width' => 'nullable|string|max:30', 'ownership' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:5000', 'description_hi' => 'nullable|string|max:5000', 'amenities' => 'nullable|string|max:500', 'video_url' => 'nullable|url|max:255',
            'status' => ['required', Rule::in(Property::STATUSES)], 'contact_id' => 'nullable|exists:contacts,id',
            'seo_title' => 'nullable|string|max:70', 'seo_description' => 'nullable|string|max:320',
            'images' => 'nullable|array|max:20', 'images.*' => 'image|max:12288',
        ];
    }

    private function prepare(Request $request, array $data): array
    {
        foreach (['corner', 'park_facing', 'is_public', 'featured', 'hide_address', 'own_inventory', 'seo_approved'] as $b) {
            $data[$b] = $request->boolean($b);
        }
        $data['amenities'] = array_values(array_filter(array_map('trim', explode(',', (string) ($data['amenities'] ?? '')))));
        $data['plc_pct'] = $data['plc_pct'] ?? 0;
        $data['extra_charges'] = $data['extra_charges'] ?? 0;
        unset($data['images']);
        return $data;
    }

    public function store(Request $request)
    {
        abort_if($this->user()->isPartner(), 403);
        \App\Support\Limits::guard('max_properties');
        $data = $this->prepare($request, $request->validate($this->rules()));
        $data['created_by'] = $this->user()->id;
        $p = Property::create($data);
        $this->saveImages($request, $p);
        app(SeoService::class)->autoFill($p->load('images'));
        return redirect()->route('properties.show', $p)->with('ok', __('Property added. :n buyers match it.', ['n' => $p->matchingLeads()->count()]));
    }

    public function show(Property $property)
    {
        $u = $this->user();
        abort_if($u->isPartner() && $property->status !== 'available', 403);
        $property->load(['images', 'contact', 'priceHistory']);
        return view('properties.show', ['p' => $property, 'title' => $property->title, 'subtitle' => $property->code.' · '.trim($property->sector.' '.$property->city), 'active' => 'inventory',
            'matches' => $u->isPartner() ? collect() : $property->matchingLeads()->visibleTo($u)->limit(20)->get(),
            'showContact' => $u->canSeeOwnerContacts(), 'seo' => app(SeoService::class)]);
    }

    public function edit(Property $property)
    {
        abort_if($this->user()->isPartner(), 403);
        return view('properties.form', ['p' => $property->load('images'), 'title' => __('Edit property'), 'active' => 'inventory', 'contacts' => Contact::orderBy('name')->get()]);
    }

    public function update(Request $request, Property $property)
    {
        abort_if($this->user()->isPartner(), 403);
        $oldTotal = $property->total_price;
        $oldStatus = $property->status;
        $property->update($this->prepare($request, $request->validate($this->rules())));
        $this->saveImages($request, $property);
        $this->afterChange($property, $oldTotal, $oldStatus);
        return redirect()->route('properties.show', $property)->with('ok', __('Saved.'));
    }

    public function status(Request $request, Property $property)
    {
        abort_if($this->user()->isPartner(), 403);
        $data = $request->validate(['status' => ['required', Rule::in(Property::STATUSES)]]);
        $old = $property->status;
        $property->update($data);
        $this->afterChange($property, $property->total_price, $old);
        return back()->with('ok', __('Status updated.'));
    }

    private function afterChange(Property $p, $oldTotal, $oldStatus): void
    {
        if ($oldTotal && $p->total_price && $p->total_price < $oldTotal) {
            app(AutomationEngine::class)->fire('price_dropped', $p, ['old' => $oldTotal]);
        }
        if ($oldStatus !== 'sold' && $p->status === 'sold') {
            app(AutomationEngine::class)->fire('property_sold', $p);
        }
    }

    public function destroy(Property $property)
    {
        abort_unless($this->user()->isOwner(), 403);
        foreach ($property->images as $img) {
            $this->removeImageFiles($img);
        }
        $property->images()->delete();
        AuditLog::record('property.deleted', $property, ['title' => $property->title]);
        $property->delete();
        return redirect()->route('properties.index')->with('ok', __('Deleted.'));
    }

    public function upload(Request $request, Property $property)
    {
        abort_if($this->user()->isPartner(), 403);
        $request->validate(['images' => 'required|array|max:20', 'images.*' => 'image|max:12288']);
        $n = $this->saveImages($request, $property);
        return back()->with('ok', __(':n photos added with watermark.', ['n' => $n]));
    }

    public function deleteImage(Property $property, PropertyImage $image)
    {
        abort_if($this->user()->isPartner() || $image->property_id !== $property->id, 403);
        $this->removeImageFiles($image);
        $image->delete();
        return back()->with('ok', __('Photo removed.'));
    }

    public function ai(Request $request, Property $property)
    {
        abort_if($this->user()->isPartner(), 403);
        $seo = app(SeoService::class);
        $en = $seo->aiDescription($property, 'en');
        if (! $en) {
            return back()->with('bad', __('AI is not set up or the request failed. Check Admin → Integrations.'));
        }
        $hi = $seo->aiDescription($property, 'hi');
        $property->update(['description' => $en, 'description_hi' => $hi ?: $property->description_hi, 'seo_approved' => ! \App\Models\Setting::get('seo_require_approval', true)]);
        return back()->with('ok', __('AI description written in English and Hindi. Please read it and tick "Approved" before it shows on the website.'));
    }

    private function saveImages(Request $request, Property $p): int
    {
        if (! $request->hasFile('images')) {
            return 0;
        }
        $svc = app(ImageService::class);
        $sort = (int) $p->images()->max('sort');
        $n = 0;
        foreach ($request->file('images') as $file) {
            $stored = $svc->storePropertyImage($file);
            $p->images()->create($stored + ['sort' => ++$sort, 'alt' => $p->title.' – photo '.$sort]);
            $n++;
        }
        return $n;
    }

    private function removeImageFiles(PropertyImage $img): void
    {
        Storage::disk('local')->delete($img->original_path);
        Storage::disk('public')->delete(array_filter([$img->path, $img->thumb_path]));
    }
}
