<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/** First-time setup shared by `php artisan noor:install` and the browser installer (public/install.php). */
class Installer
{
    public const LOCK = 'app/installed.lock';

    public static function installed(): bool
    {
        return is_file(storage_path(self::LOCK));
    }

    /** Writes .env values (creates .env from .env.example if needed). */
    public static function writeEnv(string $base, array $values): void
    {
        $file = $base.'/.env';
        if (! is_file($file)) {
            copy($base.'/.env.example', $file);
        }
        $content = (string) file_get_contents($file);
        foreach ($values as $k => $v) {
            $v = (string) $v;
            $v = $v === '' || preg_match('/[\s#"\'$\\\\=]/', $v) ? '"'.str_replace(['\\', '"'], ['\\\\', '\"'], $v).'"' : $v;
            $line = "{$k}={$v}";
            $content = preg_match("/^{$k}=.*$/m", $content) ? preg_replace_callback("/^{$k}=.*$/m", fn () => $line, $content) : rtrim($content).PHP_EOL.$line.PHP_EOL;
        }
        file_put_contents($file, $content);
    }

    /**
     * Creates tables, platform defaults, the super admin and (optionally) the first broker.
     * @return array{owner_email: ?string, owner_password: ?string, log: string}
     */
    public function run(array $d): array
    {
        $log = '';
        Artisan::call('migrate', ['--force' => true]);
        $log .= Artisan::output();
        try {
            Artisan::call('storage:link', ['--force' => true]);
        } catch (\Throwable $e) {
            $log .= "\nstorage:link skipped: ".$e->getMessage();
        }

        if (! User::withoutGlobalScope('tenant')->where('role', 'super_admin')->exists()) {
            User::create(['name' => $d['admin_name'] ?: 'Er. Ankit Sehgal', 'email' => $d['admin_email'], 'password' => $d['admin_password'], 'role' => 'super_admin']);
        }
        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DefaultsSeeder', '--force' => true]);
        Setting::putPlatform('platform_name', $d['platform_name'] ?: 'NOOR Property CRM');

        $ownerEmail = $ownerPw = null;
        if (! empty($d['business_name']) && ! Tenant::exists()) {
            [$tenant, $owner, $generated] = app(TenantProvisioner::class)->create([
                'business_name' => $d['business_name'], 'owner_name' => $d['owner_name'] ?: $d['business_name'], 'email' => $d['owner_email'],
                'password' => $d['owner_password'] ?: null, 'phone' => $d['owner_phone'] ?? null, 'city' => $d['city'] ?: 'New Chandigarh',
                'plan_id' => Plan::where('slug', 'pro')->value('id'), 'trial_days' => 0, 'subscription_ends_at' => now()->addYear(),
            ]);
            $ownerEmail = $owner->email;
            $ownerPw = $generated;
            if (! empty($d['default_site'])) {
                Setting::putPlatform('platform_default_tenant_id', $tenant->id);
            }
        }
        if (! empty($d['demo'])) {
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoSeeder', '--force' => true]);
        }
        Artisan::call('optimize:clear');
        @mkdir(dirname(storage_path(self::LOCK)), 0775, true);
        file_put_contents(storage_path(self::LOCK), now()->toDateTimeString());
        return ['owner_email' => $ownerEmail, 'owner_password' => $ownerPw, 'log' => $log];
    }
}
