<?php

namespace App\Providers;

use App\Auth\UserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\SitePurger::class);
    }

    public function boot(): void
    {
        Auth::provider('noor', fn ($app, array $config) => new UserProvider($app['hash'], $config['model']));

        // Platform email settings (Platform settings → Email) override .env when filled in.
        try {
            if ($host = \App\Models\Setting::platform('platform_smtp_host')) {
                config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => $host, 'mail.mailers.smtp.port' => (int) \App\Models\Setting::platform('platform_smtp_port', 587),
                    'mail.mailers.smtp.username' => \App\Models\Setting::platform('platform_smtp_user'), 'mail.mailers.smtp.password' => \App\Models\Setting::platform('platform_smtp_password'),
                    'mail.mailers.smtp.scheme' => \App\Models\Setting::platform('platform_smtp_encryption') === 'ssl' ? 'smtps' : null]);
            }
            if ($from = \App\Models\Setting::platform('platform_mail_from')) {
                config(['mail.from.address' => $from, 'mail.from.name' => \App\Models\Setting::platform('platform_mail_from_name', \App\Models\Setting::platform('platform_name', 'NOOR'))]);
            }
        } catch (\Throwable) {
            // database not ready yet (install)
        }
    }
}
