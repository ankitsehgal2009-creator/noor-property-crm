<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Services\AiService;
use App\Services\CreativeService;
use App\Services\MetaAdsService;
use Illuminate\Http\Request;

class MarketingController extends Controller
{
    public function index(Request $request)
    {
        return view('marketing.index', ['title' => __('Marketing studio'), 'active' => 'marketing',
            'properties' => Property::where('status', '!=', 'draft')->orderByDesc('id')->get(),
            'posts' => SocialPost::with('property')->latest()->limit(30)->get(),
            'preview' => session('preview') ? SocialPost::find(session('preview')) : null,
            'tokens' => app(AiService::class)->usageThisMonth()['tokens']]);
    }

    public function creative(Request $request)
    {
        $data = $request->validate(['property_id' => 'required|exists:properties,id', 'template' => 'required|in:'.implode(',', array_keys(CreativeService::TEMPLATES)),
            'language' => 'required|in:en,hi', 'channels' => 'nullable|array', 'channels.*' => 'in:instagram,facebook,gbp', 'scheduled_at' => 'nullable|date', 'ai_caption' => 'nullable|boolean']);
        $p = Property::with('images')->find($data['property_id']);
        $files = app(CreativeService::class)->make($p, $data['template'], $data['language']);
        $caption = $this->defaultCaption($p, $data['template'], $data['language']);
        if ($request->boolean('ai_caption')) {
            $r = app(AiService::class)->ask('caption', 'Write an Instagram caption ('.($data['language'] === 'hi' ? 'Hindi' : 'English').', max 60 words, 5 local hashtags) for: '.$caption, '', 250);
            $caption = $r['ok'] ? $r['text'] : $caption;
        }
        $needsApproval = Setting::get('posts_need_approval', true) && ! $this->user()->isOwner();
        $post = SocialPost::create(['property_id' => $p->id, 'template' => $data['template'], 'language' => $data['language'], 'caption' => $caption,
            'image_path' => $files['image'], 'story_path' => $files['story'], 'channels' => $data['channels'] ?? ['instagram', 'facebook'],
            'scheduled_at' => $data['scheduled_at'] ?? null, 'status' => $needsApproval || Setting::get('posts_need_approval', true) ? 'needs_approval' : 'scheduled', 'created_by' => auth()->id()]);
        return redirect()->route('marketing.index')->with('preview', $post->id)->with('ok', __('Poster created. Review it below.'));
    }

    private function defaultCaption(Property $p, string $tpl, string $lang): string
    {
        $phone = Setting::get('business_phone', '');
        if ($lang === 'hi') {
            return trim(($tpl === 'price_drop' ? 'कीमत कम! ' : 'नई लिस्टिंग: ').($p->title_hi ?: $p->title).', '.$p->sector.' '.$p->city.'. साइट विज़िट के लिए WhatsApp करें: '.$phone);
        }
        return trim(match ($tpl) { 'price_drop' => 'Price reduced: ', 'sold' => 'Sold: ', 'visit_day' => 'Site visit day: ', default => 'Just listed: ' }
            .$p->title.' in '.trim($p->sector.' '.$p->city).'. '.$p->areaLabel().'. WhatsApp '.$phone.' to book a visit. #NewChandigarh #Mohali #PropertyForSale');
    }

    public function action(Request $request, SocialPost $post)
    {
        $data = $request->validate(['action' => 'required|in:approve,publish,delete,caption', 'caption' => 'nullable|string|max:2200']);
        if (in_array($data['action'], ['approve', 'publish'], true)) {
            abort_unless($this->user()->isOwner(), 403);
        }
        switch ($data['action']) {
            case 'caption':
                $post->update(['caption' => $data['caption']]);
                return back()->with('preview', $post->id)->with('ok', __('Saved.'));
            case 'approve':
                $post->update(['status' => 'scheduled', 'approved_by' => auth()->id()]);
                if (! $post->scheduled_at || $post->scheduled_at->isPast()) {
                    return $this->publish($post);
                }
                return back()->with('ok', __('Approved. It will be posted at :t.', ['t' => $post->scheduled_at->format('d M h:i A')]));
            case 'publish':
                return $this->publish($post);
            case 'delete':
                $post->delete();
                return back()->with('ok', __('Deleted.'));
        }
        return back();
    }

    private function publish(SocialPost $post)
    {
        $result = app(MetaAdsService::class)->publishPost(asset('storage/'.$post->image_path), (string) $post->caption, (array) $post->channels);
        $ok = ! isset($result['error']) && ! isset($result['facebook_error']) && ! isset($result['instagram_error']);
        $post->update(['status' => $ok ? 'posted' : 'failed', 'result' => $result]);
        return back()->with($ok ? 'ok' : 'bad', $ok ? __('Posted.') : __('Could not post: :e', ['e' => $result['error'] ?? ($result['facebook_error'] ?? $result['instagram_error'] ?? '')]));
    }
}
