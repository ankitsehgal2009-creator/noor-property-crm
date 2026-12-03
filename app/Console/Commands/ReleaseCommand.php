<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use ZipArchive;

/**
 * Developer tool: builds a signed update package and manifest.json for the update server.
 * First run creates update-private.pem (keep it secret, never commit it) and update-public.pem (ships with the app).
 */
class ReleaseCommand extends Command
{
    protected $signature = 'noor:release {version} {--changelog=} {--url= : Public folder URL where the zip will be uploaded}';
    protected $description = 'Build and sign an update package';

    public function handle(): int
    {
        $version = $this->argument('version');
        $priv = base_path('update-private.pem');
        if (! is_file($priv)) {
            $key = openssl_pkey_new(['private_key_bits' => 3072, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            openssl_pkey_export($key, $out);
            file_put_contents($priv, $out);
            file_put_contents(base_path('update-public.pem'), openssl_pkey_get_details($key)['key']);
            $this->warn('Created update-private.pem (keep secret) and update-public.pem (commit this one).');
        }
        file_put_contents(base_path('VERSION'), $version.PHP_EOL);
        $dir = storage_path('app/releases');
        @mkdir($dir, 0755, true);
        $zipPath = "{$dir}/noor-{$version}.zip";
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $base = base_path();
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $rel = str_replace('\\', '/', ltrim(substr($f->getPathname(), strlen($base)), '/\\'));
            if (preg_match('#^(storage|vendor|node_modules|\.git|tests)/|^\.env|^update-private\.pem$|^database/database\.sqlite#', $rel) || str_starts_with($rel, 'public/storage')) {
                continue;
            }
            $zip->addFile($f->getPathname(), $rel);
        }
        $zip->close();
        openssl_sign((string) file_get_contents($zipPath), $sig, file_get_contents($priv), OPENSSL_ALGO_SHA256);
        $manifest = ['version' => $version, 'url' => rtrim((string) $this->option('url'), '/')."/noor-{$version}.zip", 'sha256' => hash_file('sha256', $zipPath),
            'signature' => base64_encode($sig), 'changelog' => (string) $this->option('changelog'), 'released_at' => now()->toDateString()];
        file_put_contents("{$dir}/manifest.json", json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->info("Built {$zipPath}");
        $this->info("Upload the zip and {$dir}/manifest.json to your update server.");
        return self::SUCCESS;
    }
}
