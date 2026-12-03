<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Property;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * Meta Marketing API: creates Lead Ads / Click-to-WhatsApp / Traffic campaigns for a property,
 * pauses them, and pulls insights. Needs a Meta app with ads_management approval; until then
 * campaigns are saved as drafts and nothing is sent to Meta.
 * Real estate ads must be declared as the HOUSING special ad category.
 */
class MetaAdsService
{
    public function ready(): bool
    {
        return (bool) (Setting::get('meta_access_token') && Setting::get('meta_ad_account_id') && Setting::get('meta_page_id'));
    }

    private function graph(string $path): string
    {
        return 'https://graph.facebook.com/'.Setting::get('meta_graph_version', 'v21.0').'/'.ltrim($path, '/');
    }

    private function http()
    {
        return Http::timeout(60)->withToken(Setting::get('meta_access_token'));
    }

    public function launch(Campaign $c): Campaign
    {
        if (! $this->ready()) {
            $c->update(['status' => 'draft', 'error' => 'Meta is not connected yet. The campaign is saved as a draft.']);
            return $c;
        }
        $cap = (float) Setting::get('ads_daily_cap', 2000);
        if ($cap > 0 && (float) $c->daily_budget > $cap) {
            $c->update(['error' => 'Daily budget is above the limit set in Admin (₹'.$cap.').']);
            return $c;
        }
        $act = 'act_'.ltrim((string) Setting::get('meta_ad_account_id'), 'act_');
        $objective = match ($c->objective) {
            'lead_ads' => 'OUTCOME_LEADS', 'click_to_whatsapp' => 'OUTCOME_ENGAGEMENT', default => 'OUTCOME_TRAFFIC',
        };
        try {
            $campaign = $this->http()->post($this->graph($act.'/campaigns'), [
                'name' => $c->name, 'objective' => $objective, 'status' => 'PAUSED',
                'special_ad_categories' => json_encode(['HOUSING']),
            ])->throw()->json();

            $aud = $c->audience ?? [];
            $targeting = [
                'geo_locations' => ['custom_locations' => [[
                    'latitude' => (float) ($aud['lat'] ?? Setting::get('business_lat', 30.7954)),
                    'longitude' => (float) ($aud['lng'] ?? Setting::get('business_lng', 76.7337)),
                    'radius' => max(17, (int) ($aud['radius_km'] ?? 25)), 'distance_unit' => 'kilometer',
                ]]],
                'publisher_platforms' => ['facebook', 'instagram'],
            ];
            $adset = $this->http()->post($this->graph($act.'/adsets'), array_filter([
                'name' => $c->name.' – audience', 'campaign_id' => $campaign['id'], 'status' => 'PAUSED',
                'daily_budget' => (int) round((float) $c->daily_budget * 100),
                'billing_event' => 'IMPRESSIONS',
                'optimization_goal' => match ($c->objective) { 'lead_ads' => 'LEAD_GENERATION', 'click_to_whatsapp' => 'CONVERSATIONS', default => 'LINK_CLICKS' },
                'destination_type' => $c->objective === 'click_to_whatsapp' ? 'WHATSAPP' : null,
                'promoted_object' => json_encode(['page_id' => Setting::get('meta_page_id')]),
                'targeting' => json_encode($targeting),
                'start_time' => optional($c->starts_at)->toIso8601String(),
                'end_time' => optional($c->ends_at)->toIso8601String(),
            ]))->throw()->json();

            $creative = $this->createCreative($c, $act);
            $ad = $this->http()->post($this->graph($act.'/ads'), [
                'name' => $c->name.' – ad', 'adset_id' => $adset['id'], 'status' => 'ACTIVE',
                'creative' => json_encode(['creative_id' => $creative]),
            ])->throw()->json();

            $this->http()->post($this->graph($campaign['id']), ['status' => 'ACTIVE'])->throw();
            $this->http()->post($this->graph($adset['id']), ['status' => 'ACTIVE'])->throw();

            $c->update(['status' => 'running', 'meta_campaign_id' => $campaign['id'], 'meta_adset_id' => $adset['id'], 'meta_ad_id' => $ad['id'], 'error' => null]);
        } catch (\Throwable $e) {
            $c->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 250)]);
        }
        return $c;
    }

    private function createCreative(Campaign $c, string $act): string
    {
        $cr = $c->creative ?? [];
        $property = $c->property;
        $link = $property ? route('public.property', $property->slug) : url('/');
        $imageHash = null;
        if (! empty($cr['image_url'])) {
            $img = $this->http()->post($this->graph($act.'/adimages'), ['url' => $cr['image_url']])->json();
            $imageHash = collect($img['images'] ?? [])->first()['hash'] ?? null;
        }
        $linkData = array_filter([
            'message' => $cr['text'] ?? '', 'name' => $cr['headline'] ?? $c->name, 'link' => $link, 'image_hash' => $imageHash,
            'call_to_action' => match ($c->objective) {
                'lead_ads' => ['type' => 'SIGN_UP', 'value' => ['lead_gen_form_id' => $c->meta_form_id ?: $this->leadForm($c)]],
                'click_to_whatsapp' => ['type' => 'WHATSAPP_MESSAGE', 'value' => ['app_destination' => 'WHATSAPP']],
                default => ['type' => 'LEARN_MORE', 'value' => ['link' => $link]],
            },
        ]);
        $story = ['page_id' => Setting::get('meta_page_id'), 'link_data' => $linkData];
        if (Setting::get('meta_instagram_id')) {
            $story['instagram_user_id'] = Setting::get('meta_instagram_id');
        }
        $r = $this->http()->post($this->graph($act.'/adcreatives'), ['name' => $c->name.' – creative', 'object_story_spec' => json_encode($story)])->throw()->json();
        return $r['id'];
    }

    private function leadForm(Campaign $c): string
    {
        $r = $this->http()->post($this->graph(Setting::get('meta_page_id').'/leadgen_forms'), [
            'name' => $c->name.' form '.now()->format('dmY Hi'),
            'questions' => json_encode([['type' => 'FULL_NAME'], ['type' => 'PHONE']]),
            'privacy_policy' => json_encode(['url' => route('public.privacy'), 'link_text' => 'Privacy policy']),
            'follow_up_action_url' => url('/'),
        ])->throw()->json();
        $c->update(['meta_form_id' => $r['id']]);
        return $r['id'];
    }

    public function setStatus(Campaign $c, string $status): void
    {
        if ($this->ready() && $c->meta_campaign_id) {
            try {
                $this->http()->post($this->graph($c->meta_campaign_id), ['status' => $status === 'running' ? 'ACTIVE' : 'PAUSED'])->throw();
            } catch (\Throwable $e) {
                $c->update(['error' => mb_substr($e->getMessage(), 0, 250)]);
                return;
            }
        }
        $c->update(['status' => $status]);
    }

    public function pauseForProperty(Property $p): int
    {
        $n = 0;
        foreach (Campaign::where('property_id', $p->id)->where('status', 'running')->get() as $c) {
            $this->setStatus($c, 'paused');
            $n++;
        }
        return $n;
    }

    public function syncInsights(Campaign $c): void
    {
        if (! $this->ready() || ! $c->meta_campaign_id) {
            return;
        }
        try {
            $r = $this->http()->get($this->graph($c->meta_campaign_id.'/insights'), ['fields' => 'spend,reach,clicks,actions', 'date_preset' => 'maximum'])->throw()->json();
            $d = $r['data'][0] ?? [];
            $leads = collect($d['actions'] ?? [])->whereIn('action_type', ['lead', 'onsite_conversion.lead_grouped', 'onsite_conversion.messaging_conversation_started_7d'])->sum('value');
            $c->update(['spend' => $d['spend'] ?? $c->spend, 'reach' => $d['reach'] ?? $c->reach, 'clicks' => $d['clicks'] ?? $c->clicks, 'leads_count' => max($c->leads_count, (int) $leads)]);
        } catch (\Throwable) {
        }
    }

    /** Fetch a lead from a Lead Ads webhook leadgen_id. */
    public function fetchLead(string $leadgenId): ?array
    {
        if (! Setting::get('meta_access_token')) {
            return null;
        }
        try {
            return $this->http()->get($this->graph($leadgenId), ['fields' => 'field_data,ad_id,form_id,created_time'])->throw()->json();
        } catch (\Throwable) {
            return null;
        }
    }

    /** Publish a post to the Facebook Page and Instagram account. */
    public function publishPost(string $imageUrl, string $caption, array $channels): array
    {
        $result = [];
        if (! Setting::get('meta_access_token') || ! Setting::get('meta_page_id')) {
            return ['error' => 'Meta is not connected'];
        }
        $pageToken = Setting::get('meta_page_token') ?: Setting::get('meta_access_token');
        if (in_array('facebook', $channels, true)) {
            try {
                $result['facebook'] = Http::withToken($pageToken)->post($this->graph(Setting::get('meta_page_id').'/photos'), ['url' => $imageUrl, 'caption' => $caption])->throw()->json('id');
            } catch (\Throwable $e) {
                $result['facebook_error'] = mb_substr($e->getMessage(), 0, 200);
            }
        }
        if (in_array('instagram', $channels, true) && ($ig = Setting::get('meta_instagram_id'))) {
            try {
                $container = Http::withToken($pageToken)->post($this->graph($ig.'/media'), ['image_url' => $imageUrl, 'caption' => $caption])->throw()->json('id');
                $result['instagram'] = Http::withToken($pageToken)->post($this->graph($ig.'/media_publish'), ['creation_id' => $container])->throw()->json('id');
            } catch (\Throwable $e) {
                $result['instagram_error'] = mb_substr($e->getMessage(), 0, 200);
            }
        }
        return $result;
    }
}
