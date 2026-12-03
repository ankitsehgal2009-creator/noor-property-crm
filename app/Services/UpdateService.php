<?php

namespace App\Services;

use App\Models\AppUpdate;
use App\Models\Setting;
use App\Support\Version;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use ZipArchive;

/**
 * "Check for updates" in the Admin portal. Reads a manifest from the update server, downloads a
 * signed zip, verifies the SHA-256 hash and the RSA signature, backs up the database and code,
 * applies the files, runs migrations, and restores the backup if anything fails.
 *
 * Manifest JSON: {"version":"1.1.0","url":"https://…/noor-1.1.0.zip","sha256":"…","signature":"base64","changelog":"…"}
 * Releases are built and signed with: php artisan noor:release
 */
class UpdateService
{
    public function manifestUrl(): string
    {
        return (string) Setting::get('update_manifest_url', 'https://admin.akmedtechsolutions.online/updates/noor-property-crm/manifest.json');
    }

    public function check(): array
    {
        try {
            $req = Http::timeout(20);
            if ($t = Setting::get('update_token')) {
                $req = $req->withToken($t);
            }
            $m = $req->get($this->manifestUrl())->throw()->json();
            $available = isset($m['version']) && version_compare($m['version'], Version::current(), '>');
            return ['ok' => true, 'available' => $available, 'manifest' => $m];
        } catch (\Throwable $e) {
            return ['ok' => false, 'available' => false, 'error' => $e->getMessage()];
        }
    }

    public function publicKey(): ?string
    {
        $file = base_path('update-public.pem');
        return is_file($file) ? file_get_contents($file) : Setting::get('update_public_key');
    }

    public function apply(array $manifest, ?int $userId = null): array
    {
        $log = [];
        $from = Version::current();
        $record = AppUpdate::create(['from_version' => $from, 'to_version' => $manifest['version'] ?? '?', 'status' => 'running', 'user_id' => $userId]);
        $work = storage_path('app/updates/'.date('Ymd-His'));
        @mkdir($work, 0755, true);
        $zipPath = $work.'/package.zip';

        try {
            $log[] = 'Downloading '.$manifest['url'];
            $req = Http::timeout(300)->sink($zipPath);
            if ($t = Setting::get('update_token')) {
                $req = $req->withToken($t);
            }
            $req->get($manifest['url'])->throw();

            $hash = hash_file('sha256', $zipPath);
            if (! hash_equals(strtolower($manifest['sha256'] ?? ''), $hash)) {
                throw new \RuntimeException('Checksum does not match. The download may be damaged.');
            }
            $log[] = 'Checksum OK';

            $key = $this->publicKey();
            if (! $key) {
                throw new \RuntimeException('No update public key installed (update-public.pem).');
            }
            $ok = openssl_verify((string) file_get_contents($zipPath), base64_decode($manifest['signature'] ?? ''), $key, OPENSSL_ALGO_SHA256);
            if ($ok !== 1) {
                throw new \RuntimeException('Signature check failed. The package was not signed by the developer.');
            }
            $log[] = 'Signature OK';

            $backup = $this->backup($work);
            $record->update(['backup_path' => $backup]);
            $log[] = 'Backup saved: '.basename($backup);

            Artisan::call('down', ['--retry' => 30]);
            $this->extract($zipPath, base_path());
            $log[] = 'Files updated';

            Artisan::call('migrate', ['--force' => true]);
            $log[] = trim(Artisan::output()) ?: 'Migrations done';
            Artisan::call('optimize:clear');
            Artisan::call('up');

            $record->update(['status' => 'success', 'log' => implode("\n", $log)]);
            return ['ok' => true, 'log' => $log];
        } catch (\Throwable $e) {
            $log[] = 'Failed: '.$e->getMessage();
            if (! empty($backup) && is_file($backup)) {
                try {
                    $this->extract($backup, base_path(), true);
                    $log[] = 'Code restored from backup';
                    $record->update(['status' => 'rolled_back']);
                } catch (\Throwable $e2) {
                    $log[] = 'Restore failed: '.$e2->getMessage();
                }
            }
            try { Artisan::call('up'); } catch (\Throwable) {}
            $record->update(['status' => $record->status === 'rolled_back' ? 'rolled_back' : 'failed', 'log' => implode("\n", $log)]);
            return ['ok' => false, 'log' => $log];
        }
    }

    /** Code (without vendor/storage/.env) and a full SQL dump. */
    public function backup(string $dir): string
    {
        $file = $dir.'/backup-'.Version::current().'.zip';
        $zip = new ZipArchive();
        $zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $base = base_path();
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $rel = ltrim(str_replace($base, '', $f->getPathname()), '/\\');
            if (preg_match('#^(vendor|storage|node_modules|\.git)(/|\\\\)|^\.env#', $rel) || preg_match('#^public/storage#', $rel)) {
                continue;
            }
            $zip->addFile($f->getPathname(), $rel);
        }
        $zip->addFromString('database-backup.sql', $this->dumpDatabase());
        $zip->close();
        return $file;
    }

    public function dumpDatabase(): string
    {
        $out = "-- NOOR Property CRM backup ".now()."\nSET FOREIGN_KEY_CHECKS=0;\n";
        $driver = DB::getDriverName();
        $tables = $driver === 'sqlite'
            ? collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"))->pluck('name')
            : collect(DB::select('SHOW TABLES'))->map(fn ($r) => array_values((array) $r)[0]);
        foreach ($tables as $table) {
            if (in_array($table, ['sessions', 'cache', 'cache_locks', 'jobs'], true)) {
                continue;
            }
            if ($driver === 'mysql') {
                $create = (array) DB::select("SHOW CREATE TABLE `{$table}`")[0];
                $out .= "DROP TABLE IF EXISTS `{$table}`;\n".array_values($create)[1].";\n";
            }
            DB::table($table)->orderBy(DB::raw('1'))->chunk(500, function ($rows) use (&$out, $table) {
                foreach ($rows as $row) {
                    $vals = array_map(fn ($v) => $v === null ? 'NULL' : DB::getPdo()->quote((string) $v), (array) $row);
                    $out .= "INSERT INTO `{$table}` (`".implode('`,`', array_keys((array) $row))."`) VALUES (".implode(',', $vals).");\n";
                }
            });
        }
        return $out."SET FOREIGN_KEY_CHECKS=1;\n";
    }

    private function extract(string $zipPath, string $target, bool $isBackup = false): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Cannot open zip');
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_contains($name, '..') || preg_match('#^(\.env|storage/|database-backup\.sql)#', $name)) {
                continue; // never overwrite settings, uploads or logs
            }
            $dest = $target.'/'.$name;
            if (str_ends_with($name, '/')) {
                @mkdir($dest, 0755, true);
                continue;
            }
            @mkdir(dirname($dest), 0755, true);
            file_put_contents($dest, $zip->getFromIndex($i));
        }
        $zip->close();
    }
}
