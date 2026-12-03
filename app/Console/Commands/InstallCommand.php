<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/** First-time setup on shared hosting: writes .env, creates tables, the super admin and the broker owner. */
class InstallCommand extends Command
{
    protected $signature = 'noor:install {--demo : Add sample leads and properties}';
    protected $description = 'Set up NOOR Property CRM on a new server';

    public function handle(): int
    {
        $this->info('NOOR Property CRM – setup');
        $env = base_path('.env');
        if (! is_file($env)) {
            copy(base_path('.env.example'), $env);
        }
        $url = $this->ask('Website address (e.g. https://crm.noorproperty.in)', config('app.url'));
        $host = $this->ask('Database host', 'localhost');
        $db = $this->ask('Database name');
        $user = $this->ask('Database user');
        $pass = $this->secret('Database password');
        $this->setEnv(['APP_URL' => $url, 'DB_CONNECTION' => 'mysql', 'DB_HOST' => $host, 'DB_DATABASE' => $db, 'DB_USERNAME' => $user, 'DB_PASSWORD' => $pass, 'APP_ENV' => 'production', 'APP_DEBUG' => 'false']);
        if (! config('app.key') || str_contains((string) file_get_contents($env), 'APP_KEY=' . PHP_EOL)) {
            Artisan::call('key:generate', ['--force' => true]);
        }
        Artisan::call('config:clear');
        $this->call('migrate', ['--force' => true]);
        Artisan::call('storage:link');

        if (! User::where('role', 'super_admin')->exists()) {
            $email = $this->ask('Developer (super admin) email', 'ankitsehgal2009@gmail.com');
            $pw = $this->secret('Developer password (min 8)') ?: Str::password(12, symbols: false);
            User::create(['name' => 'Er. Ankit Sehgal', 'email' => $email, 'password' => $pw, 'role' => 'super_admin']);
        }
        if (! User::where('role', 'owner')->exists()) {
            $name = $this->ask('Broker owner name');
            $email = $this->ask('Broker owner login email');
            $pw = Str::password(10, symbols: false);
            User::create(['name' => $name, 'email' => $email, 'password' => $pw, 'role' => 'owner']);
            $this->warn("Owner login: {$email} / {$pw}  (ask them to change it in My profile)");
            Setting::put('business_name', $this->ask('Business name', 'NOOR Property'));
            Setting::put('business_city', $this->ask('City', 'New Chandigarh'));
        }
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\DefaultsSeeder', '--force' => true]);
        if ($this->option('demo')) {
            $this->call('db:seed', ['--class' => 'Database\\Seeders\\DemoSeeder', '--force' => true]);
        }
        Artisan::call('optimize:clear');
        $this->info('Done. Add this cron job in the hosting panel (every minute):');
        $this->line('cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1');
        return self::SUCCESS;
    }

    private function setEnv(array $values): void
    {
        $file = base_path('.env');
        $content = (string) file_get_contents($file);
        foreach ($values as $k => $v) {
            $v = preg_match('/[\s#"\'$]/', (string) $v) ? '"'.str_replace('"', '\"', (string) $v).'"' : (string) $v;
            $content = preg_match("/^{$k}=.*$/m", $content) ? preg_replace("/^{$k}=.*$/m", "{$k}={$v}", $content) : $content.PHP_EOL."{$k}={$v}";
        }
        file_put_contents($file, $content);
    }
}
