<?php

use App\Models\Campaign;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Services\AutomationEngine;
use App\Services\DigestService;
use App\Services\MetaAdsService;
use App\Services\UpdateService;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Schedule;

// One cron line runs everything:  * * * * * cd /path/to/noor && php artisan schedule:run >> /dev/null 2>&1

Schedule::call(fn () => Setting::putPlatform('last_cron_at', now()->toDateTimeString()))->everyFiveMinutes()->name('heartbeat');

Schedule::call(fn () => Tenancy::each(fn () => app(AutomationEngine::class)->runScheduled()))->everyFiveMinutes()->name('automations')->withoutOverlapping();

Schedule::call(fn () => Tenancy::each(function () {
    foreach (SocialPost::where('status', 'scheduled')->where('scheduled_at', '<=', now())->limit(10)->get() as $post) {
        $r = app(MetaAdsService::class)->publishPost(asset('storage/'.$post->image_path), (string) $post->caption, (array) $post->channels);
        $post->update(['status' => isset($r['error']) || isset($r['facebook_error']) || isset($r['instagram_error']) ? 'failed' : 'posted', 'result' => $r]);
    }
}))->everyFiveMinutes()->name('social-posts');

Schedule::call(fn () => Tenancy::each(function () {
    foreach (Campaign::where('channel', 'meta_ads')->where('status', 'running')->get() as $c) {
        app(MetaAdsService::class)->syncInsights($c);
        if ($c->ends_at && $c->ends_at->isPast()) {
            $c->update(['status' => 'completed']);
        }
    }
}))->hourly()->name('ads-insights');

// Each broker's owner digest at their own time.
Schedule::call(fn () => Tenancy::each(function () {
    $at = (string) (Setting::get('digest_time') ?: '08:00');
    if (now()->format('H:i') >= $at && Setting::get('digest_sent_on') !== now()->toDateString()) {
        Setting::put('digest_sent_on', now()->toDateString());
        app(DigestService::class)->send();
    }
}))->everyFifteenMinutes()->name('daily-digest');

// Trial and subscription reminders (7, 3, 1 days before and on the day it ends).
Schedule::call(fn () => app(\App\Services\BillingService::class)->sendReminders())->dailyAt('09:10')->name('subscription-reminders');

Schedule::call(function () {
    $dir = storage_path('app/backups');
    @mkdir($dir, 0755, true);
    $file = app(UpdateService::class)->backup($dir);
    rename($file, $dir.'/backup-'.now()->format('Y-m-d').'.zip');
    foreach (glob($dir.'/backup-*.zip') ?: [] as $old) {
        if (filemtime($old) < now()->subDays(14)->timestamp) {
            @unlink($old);
        }
    }
})->dailyAt('02:30')->name('nightly-backup');
