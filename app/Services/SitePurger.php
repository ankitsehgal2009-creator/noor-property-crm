<?php

namespace App\Services;

use App\Models\SiteKey;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Http;

/** Tells the broker's WordPress site(s) to refresh cached listings after a property changes. Runs after the response is sent. */
class SitePurger
{
    private array $pending = [];
    private bool $hooked = false;

    public function queue(?string $slug = null): void
    {
        $tid = Tenancy::id();
        if ($tid === null) {
            return;
        }
        $this->pending[$tid][] = $slug ?? '*';
        if (! $this->hooked) {
            $this->hooked = true;
            app()->terminating(fn () => $this->flush());
        }
    }

    public function flush(): void
    {
        foreach ($this->pending as $tid => $slugs) {
            $keys = SiteKey::withoutGlobalScope('tenant')->where('tenant_id', $tid)->whereNull('revoked_at')->whereNotNull('site_url')->get();
            foreach ($keys as $key) {
                $body = json_encode(['slugs' => array_values(array_unique($slugs)), 'ts' => time()]);
                try {
                    Http::timeout(4)->withHeaders(['X-Noor-Signature' => hash_hmac('sha256', $body, (string) $key->purge_secret), 'Content-Type' => 'application/json'])
                        ->withBody($body, 'application/json')->post($key->site_url.'/wp-json/noor/v1/purge');
                } catch (\Throwable) {
                    // the site refreshes on its own after the cache time anyway
                }
            }
        }
        $this->pending = [];
    }
}
