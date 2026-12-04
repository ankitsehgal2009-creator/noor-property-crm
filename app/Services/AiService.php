<?php

namespace App\Services;

use App\Models\AiUsageLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * One entry point for Claude, ChatGPT (OpenAI) and Gemini. Every call is logged with tokens and an
 * estimated cost so the Admin can see usage. Monthly limits stop calls at 100%.
 */
class AiService
{
    public const FEATURES = [
        'description' => 'Property descriptions', 'seo' => 'SEO text', 'whatsapp_reply' => 'WhatsApp reply drafts',
        'ad_copy' => 'Ad copy', 'caption' => 'Social captions', 'assistant' => 'AI assistant', 'mcp' => 'MCP requests',
        'lead_parse' => 'Lead from pasted message', 'followup' => 'Follow-up suggestions', 'digest' => 'Daily digest',
    ];

    /** Rough ₹ per 1M tokens (input, output). Editable in Admin → AI. */
    public const DEFAULT_PRICES = [
        'claude' => [250, 1250], 'openai' => [200, 800], 'gemini' => [100, 400],
    ];

    public function enabled(): bool
    {
        return (bool) $this->provider();
    }

    public function provider(?string $feature = null): ?string
    {
        if ($this->forced) {
            return $this->forced;
        }
        $map = (array) Setting::get('ai_feature_providers', []);
        $preferred = $feature && ! empty($map[$feature]) ? $map[$feature] : Setting::get('ai_default_provider', 'claude');
        foreach (array_unique([$preferred, 'claude', 'openai', 'gemini']) as $p) {
            if (Setting::get($p.'_api_key')) {
                return $p;
            }
        }
        return null;
    }

    public function usageThisMonth(): array
    {
        $q = AiUsageLog::where('created_at', '>=', now()->startOfMonth());
        return ['tokens' => (int) $q->clone()->sum(\DB::raw('input_tokens + output_tokens')), 'cost' => (float) $q->clone()->sum('cost_inr')];
    }

    /** Monthly token limit: the owner's setting, capped by the broker's plan. 0 = none. */
    public function limit(): int
    {
        $own = (int) Setting::get('ai_monthly_token_limit', 2000000);
        $plan = \App\Support\Limits::max('ai_tokens_monthly');
        if ($plan === null) {
            return $own;
        }
        return $own > 0 ? min($own, $plan) : $plan;
    }

    public function overLimit(): bool
    {
        $limit = $this->limit();
        return $limit > 0 && $this->usageThisMonth()['tokens'] >= $limit;
    }

    /**
     * @return array{ok:bool,text:string,error:?string}
     */
    public function ask(string $feature, string $prompt, string $system = '', int $maxTokens = 800): array
    {
        $provider = $this->provider($feature);
        if (! $provider) {
            return ['ok' => false, 'text' => '', 'error' => __('No AI provider is set up. Add a key in Admin → Integrations.')];
        }
        if ($this->overLimit()) {
            return ['ok' => false, 'text' => '', 'error' => __('The monthly AI limit has been reached. Ask the admin to raise it.')];
        }
        $system = trim($system."\n".'Business: '.Setting::get('business_name', 'NOOR Property').', a property broker in '.Setting::get('business_city', 'New Chandigarh, Punjab').'. Never invent prices, approvals or legal claims. Avoid phrases like "guaranteed returns".');

        try {
            [$text, $in, $out, $model] = match ($provider) {
                'claude' => $this->claude($system, $prompt, $maxTokens),
                'openai' => $this->openai($system, $prompt, $maxTokens),
                'gemini' => $this->gemini($system, $prompt, $maxTokens),
            };
            $this->log($feature, $provider, $model, $in, $out, true);
            return ['ok' => true, 'text' => trim($text), 'error' => null];
        } catch (\Throwable $e) {
            $this->log($feature, $provider, null, 0, 0, false, mb_substr($e->getMessage(), 0, 250));
            // Try the next configured provider once
            if (! $this->forced && Setting::get('ai_fallback', true)) {
                $next = collect(['claude', 'openai', 'gemini'])->first(fn ($p) => $p !== $provider && Setting::get($p.'_api_key'));
                if ($next) {
                    $this->forced = $next;
                    try { return $this->ask($feature, $prompt, $system, $maxTokens); } finally { $this->forced = null; }
                }
            }
            return ['ok' => false, 'text' => '', 'error' => __('AI request failed: ').$e->getMessage()];
        }
    }

    private ?string $forced = null;

    private function claude(string $system, string $prompt, int $max): array
    {
        $model = Setting::get('claude_model', 'claude-sonnet-4-5');
        $r = Http::timeout(60)->withHeaders([
            'x-api-key' => Setting::get('claude_api_key'),
            'anthropic-version' => '2023-06-01',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model' => $model, 'max_tokens' => $max, 'system' => $system,
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ])->throw()->json();
        $text = collect($r['content'] ?? [])->where('type', 'text')->pluck('text')->implode("\n");
        return [$text, $r['usage']['input_tokens'] ?? 0, $r['usage']['output_tokens'] ?? 0, $model];
    }

    private function openai(string $system, string $prompt, int $max): array
    {
        $model = Setting::get('openai_model', 'gpt-4o-mini');
        $r = Http::timeout(60)->withToken(Setting::get('openai_api_key'))->post('https://api.openai.com/v1/chat/completions', [
            'model' => $model, 'max_tokens' => $max,
            'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]],
        ])->throw()->json();
        return [$r['choices'][0]['message']['content'] ?? '', $r['usage']['prompt_tokens'] ?? 0, $r['usage']['completion_tokens'] ?? 0, $model];
    }

    private function gemini(string $system, string $prompt, int $max): array
    {
        $model = Setting::get('gemini_model', 'gemini-2.0-flash');
        $r = Http::timeout(60)->withHeaders(['x-goog-api-key' => Setting::get('gemini_api_key')])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['maxOutputTokens' => $max],
            ])->throw()->json();
        $text = collect($r['candidates'][0]['content']['parts'] ?? [])->pluck('text')->implode("\n");
        return [$text, $r['usageMetadata']['promptTokenCount'] ?? 0, $r['usageMetadata']['candidatesTokenCount'] ?? 0, $model];
    }

    private function log(string $feature, string $provider, ?string $model, int $in, int $out, bool $ok, ?string $error = null): void
    {
        $prices = (array) Setting::get('ai_prices', []) + static::DEFAULT_PRICES;
        [$pi, $po] = $prices[$provider] ?? [0, 0];
        AiUsageLog::create([
            'user_id' => auth()->id(), 'feature' => $feature, 'provider' => $provider, 'model' => $model,
            'input_tokens' => $in, 'output_tokens' => $out, 'cost_inr' => round(($in * $pi + $out * $po) / 1e6, 4),
            'success' => $ok, 'error' => $error,
        ]);
        $limit = $this->limit();
        if ($ok && $limit > 0) {
            $used = $this->usageThisMonth()['tokens'];
            if ($used >= $limit * 0.8 && $used - $in - $out < $limit * 0.8) {
                \App\Models\InboxNotification::toOwners(__('AI usage reached 80% of the monthly limit'));
            }
        }
    }
}
