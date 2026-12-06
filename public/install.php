<?php
/**
 * NOOR Property CRM — browser installer (for hosting without SSH).
 * Open https://your-domain/install.php once. It switches itself off after a successful install.
 * Designed & Developed By Er. Ankit Sehgal
 */
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '0');
set_time_limit(300);

$base = dirname(__DIR__);
$lock = $base.'/storage/app/installed.lock';
$h = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

session_name('noor_install');
session_start();
if (empty($_SESSION['t'])) {
    $_SESSION['t'] = bin2hex(random_bytes(16));
}

function page(string $title, string $body): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>'
        .htmlspecialchars($title).' · NOOR Property CRM</title><style>
        body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:linear-gradient(160deg,#DAD1C6,#BBAE9E 40%,#E4DDD3);margin:0;padding:24px;color:#1E1B18}
        .box{max-width:720px;margin:0 auto;background:#fffdfa;border-radius:18px;padding:28px;box-shadow:0 10px 40px rgba(60,40,20,.15)}
        h1{margin:0 0 4px;font-size:24px}h2{font-size:16px;margin:24px 0 10px;color:#8A3805}p{line-height:1.55}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}@media(max-width:600px){.grid{grid-template-columns:1fr}}
        label{display:flex;flex-direction:column;gap:5px;font-size:13px;font-weight:600;color:#5E5852}
        input{padding:11px 12px;border:1px solid #e0d6ca;border-radius:10px;font-size:15px;background:#fff}
        .chk{flex-direction:row;align-items:center;gap:8px;font-weight:500}.chk input{width:18px;height:18px}
        button,.btn{background:#C2560E;color:#fff;border:0;border-radius:12px;padding:13px 22px;font-size:16px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block}
        .ok{color:#15803d}.bad{color:#b91c1c}.note{background:#fff4e8;border:1px solid #f3d4b5;border-radius:12px;padding:12px 14px;font-size:14px}
        code{background:#f3eee7;padding:2px 6px;border-radius:6px;word-break:break-all}table{width:100%;border-collapse:collapse;font-size:14px}td{padding:6px 0;border-bottom:1px solid #eee}
        .credit{text-align:center;font-size:12px;color:#5E5852;margin-top:18px}</style></head><body><div class="box">'.$body
        .'</div><div class="credit">Designed &amp; Developed By Er. Ankit Sehgal</div></body></html>';
    exit;
}

if (is_file($lock)) {
    http_response_code(403);
    page('Already installed', '<h1>Already installed</h1><p>NOOR Property CRM is set up. For safety this installer is switched off.</p><p><a class="btn" href="/login">Go to login</a></p><p class="note">You can delete <code>public/install.php</code> from the File Manager.</p>');
}

// ---------- requirements ----------
$checks = [
    'PHP 8.2 or newer (now '.PHP_VERSION.')' => version_compare(PHP_VERSION, '8.2.0', '>='),
    'PDO MySQL' => extension_loaded('pdo_mysql'), 'GD (images & watermark)' => extension_loaded('gd'), 'mbstring' => extension_loaded('mbstring'),
    'OpenSSL' => extension_loaded('openssl'), 'Zip' => class_exists('ZipArchive'), 'Fileinfo' => extension_loaded('fileinfo'), 'cURL' => extension_loaded('curl'),
    'vendor folder uploaded' => is_file($base.'/vendor/autoload.php'),
    'storage folder writable' => is_writable($base.'/storage'), 'bootstrap/cache writable' => is_writable($base.'/bootstrap/cache'),
    'can write .env' => is_writable($base) || (is_file($base.'/.env') && is_writable($base.'/.env')),
];
$allOk = ! in_array(false, $checks, true);

$https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$guessUrl = ($https ? 'https' : 'http').'://'.($_SERVER['HTTP_HOST'] ?? 'localhost');
$v = fn ($k, $d = '') => $_POST[$k] ?? $d;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $allOk) {
    if (! hash_equals($_SESSION['t'], (string) ($_POST['t'] ?? ''))) {
        $error = 'The form expired. Please try again.';
    } else {
        $need = ['app_url' => 'Website address', 'db_host' => 'Database server', 'db_name' => 'Database name', 'db_user' => 'Database user', 'admin_email' => 'Admin email', 'admin_password' => 'Admin password'];
        foreach ($need as $k => $label) {
            if (trim((string) $v($k)) === '') {
                $error = $label.' is required.';
                break;
            }
        }
        if (! $error && strlen((string) $v('admin_password')) < 8) {
            $error = 'Admin password must be at least 8 characters.';
        }
        if (! $error && $v('business_name') !== '' && ! filter_var($v('owner_email'), FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter the broker owner’s login email.';
        }
        if (! $error) {
            try {
                $pdo = new PDO('mysql:host='.trim($v('db_host')).';port='.((int) $v('db_port', '3306') ?: 3306).';dbname='.trim($v('db_name')).';charset=utf8mb4', trim($v('db_user')), (string) $v('db_pass'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]);
                $pdo = null;
            } catch (Throwable $e) {
                $error = 'Could not connect to the database: '.$e->getMessage();
            }
        }
        if (! $error) {
            try {
                require $base.'/vendor/autoload.php';
                \App\Services\Installer::writeEnv($base, [
                    'APP_NAME' => trim($v('platform_name', 'NOOR Property CRM')) ?: 'NOOR Property CRM', 'APP_ENV' => 'production', 'APP_DEBUG' => 'false',
                    'APP_URL' => rtrim(trim($v('app_url')), '/'), 'DB_CONNECTION' => 'mysql', 'DB_HOST' => trim($v('db_host')), 'DB_PORT' => (string) ((int) $v('db_port', '3306') ?: 3306),
                    'DB_DATABASE' => trim($v('db_name')), 'DB_USERNAME' => trim($v('db_user')), 'DB_PASSWORD' => (string) $v('db_pass'),
                ]);
                $env = (string) file_get_contents($base.'/.env');
                if (! preg_match('/^APP_KEY=base64:.+$/m', $env)) {
                    \App\Services\Installer::writeEnv($base, ['APP_KEY' => 'base64:'.base64_encode(random_bytes(32))]);
                }
                foreach (glob($base.'/bootstrap/cache/*.php') ?: [] as $f) {
                    if (basename($f) !== '.gitignore') {
                        @unlink($f);
                    }
                }
                $app = require $base.'/bootstrap/app.php';
                $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                $result = $app->make(\App\Services\Installer::class)->run([
                    'admin_name' => trim($v('admin_name')), 'admin_email' => trim($v('admin_email')), 'admin_password' => (string) $v('admin_password'),
                    'platform_name' => trim($v('platform_name')), 'business_name' => trim($v('business_name')), 'owner_name' => trim($v('owner_name')),
                    'owner_email' => trim($v('owner_email')), 'owner_password' => (string) $v('owner_password'), 'owner_phone' => trim($v('owner_phone')),
                    'city' => trim($v('city')), 'default_site' => ! empty($_POST['default_site']), 'demo' => ! empty($_POST['demo']),
                ]);
                $url = rtrim(trim($v('app_url')), '/');
                $cron = 'cd '.$base.' && php artisan schedule:run >> /dev/null 2>&1';
                $owner = $result['owner_email'] ? '<tr><td>Broker owner login</td><td><b>'.$h($result['owner_email']).'</b>'.($result['owner_password'] ? ' / <code>'.$h($result['owner_password']).'</code>' : ' / the password you entered').'</td></tr>' : '';
                session_destroy();
                page('Installed', '<h1 class="ok">✓ NOOR Property CRM is installed</h1>
                    <table><tr><td>Login page</td><td><a href="'.$h($url).'/login">'.$h($url).'/login</a></td></tr>
                    <tr><td>Platform admin</td><td><b>'.$h($v('admin_email')).'</b> / the password you entered</td></tr>'.$owner.'</table>
                    <h2>Two last steps in StackCP</h2>
                    <p><b>1. Cron job</b> (Cron jobs → every minute):<br><code>'.$h($cron).'</code></p>
                    <p><b>2. Free SSL</b> for the domain, if it is not on yet.</p>
                    <p class="note">This installer has switched itself off. You can also delete <code>public/install.php</code>.</p>
                    <p><a class="btn" href="'.$h($url).'/login">Open the CRM</a></p>');
            } catch (Throwable $e) {
                $error = 'Install stopped: '.$e->getMessage().' (in '.basename($e->getFile()).':'.$e->getLine().')';
            }
        }
    }
}

$rows = '';
foreach ($checks as $label => $ok) {
    $rows .= '<tr><td>'.$h($label).'</td><td class="'.($ok ? 'ok' : 'bad').'">'.($ok ? '✓' : '✗ needs fixing').'</td></tr>';
}
$f = fn ($name, $label, $type = 'text', $def = '', $extra = '') => '<label>'.$h($label).'<input type="'.$type.'" name="'.$name.'" value="'.($type === 'password' ? '' : $h($v($name, $def))).'" '.$extra.'></label>';

page('Install', '<h1>Install NOOR Property CRM</h1><p>Fill this once. It creates the tables, your admin login and the first broker.</p>'
    .($error ? '<p class="note bad">'.$h($error).'</p>' : '')
    .'<h2>Server check</h2><table>'.$rows.'</table>'
    .($allOk ? '<form method="post" autocomplete="off"><input type="hidden" name="t" value="'.$h($_SESSION['t']).'">
    <h2>Website</h2><div class="grid">'.$f('app_url', 'Website address', 'url', $guessUrl, 'required').$f('platform_name', 'Platform name', 'text', 'NOOR Property CRM').'</div>
    <h2>Database (StackCP → MySQL Databases)</h2><div class="grid">'.$f('db_host', 'Database server', 'text', 'sdb-67.hosting.stackcp.net', 'required').$f('db_port', 'Port', 'number', '3306')
        .$f('db_name', 'Database name', 'text', '', 'required').$f('db_user', 'Database user', 'text', '', 'required').$f('db_pass', 'Database password', 'password').'</div>
    <h2>Your platform admin login</h2><div class="grid">'.$f('admin_name', 'Name', 'text', 'Er. Ankit Sehgal').$f('admin_email', 'Email', 'email', 'ankitsehgal2009@gmail.com', 'required')
        .$f('admin_password', 'Password (min 8)', 'password', '', 'required minlength="8"').'</div>
    <h2>First broker (your client)</h2><div class="grid">'.$f('business_name', 'Business name', 'text', 'NOOR Property').$f('city', 'City', 'text', 'New Chandigarh')
        .$f('owner_name', 'Owner name').$f('owner_phone', 'Owner phone', 'tel').$f('owner_email', 'Owner login email', 'email').$f('owner_password', 'Owner password (blank = make one)', 'password').'</div>
    <p><label class="chk"><input type="checkbox" name="default_site" value="1" checked> Show this broker’s website on this domain</label>
    <label class="chk"><input type="checkbox" name="demo" value="1"> Add demo leads and properties (for testing only)</label></p>
    <button type="submit">Install now</button><p style="font-size:13px;color:#5E5852">Takes up to a minute. Do not close the page.</p></form>'
    : '<p class="note bad">Fix the items marked ✗ first. In StackCP choose PHP 8.3 for this domain and turn on the missing extensions, then reload this page.</p>'));
