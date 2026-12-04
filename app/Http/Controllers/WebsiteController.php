<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\SiteKey;
use Illuminate\Http\Request;

/** "Website (WordPress)": connect the broker's WordPress / Divi site with the NOOR Property Connector plugin. */
class WebsiteController extends Controller
{
    public const PLUGIN_VERSION = '1.0.0';

    public function index()
    {
        return view('website.index', ['title' => __('Website (WordPress)'), 'subtitle' => __('Show your CRM listings on your WordPress / Divi website'), 'active' => 'website',
            'keys' => SiteKey::whereNull('revoked_at')->latest()->get(), 'newKey' => session('new_key'), 'version' => self::PLUGIN_VERSION]);
    }

    public function createKey(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:80', 'site_url' => 'nullable|url|max:255']);
        [, $plain] = SiteKey::issue($d['name'], $d['site_url'] ?? null);
        AuditLog::record('website.key_created', null, ['name' => $d['name']]);
        return back()->with('new_key', $plain)->with('ok', __('Key created. Copy it now — it will not be shown again.'));
    }

    public function revoke(SiteKey $key)
    {
        $key->update(['revoked_at' => now()]);
        AuditLog::record('website.key_revoked', null, ['key' => $key->id]);
        return back()->with('ok', __('Key revoked. That website stops showing listings until a new key is added.'));
    }

    /** The plugin zip. With ?with_key=1 a fresh key is made and written in, so the plugin connects on activation. */
    public function download(Request $request)
    {
        $src = resource_path('wordpress/noor-property-connector');
        abort_unless(is_dir($src), 404);
        $plain = '';
        if ($request->boolean('with_key')) {
            [, $plain] = SiteKey::issue(__('Plugin download :d', ['d' => now()->format('d M Y H:i')]));
            AuditLog::record('website.key_created', null, ['via' => 'download']);
        }
        $tmp = tempnam(sys_get_temp_dir(), 'wp');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $f) {
            $rel = 'noor-property-connector/'.str_replace('\\', '/', substr($f->getPathname(), strlen($src) + 1));
            $zip->addFromString($rel, file_get_contents($f->getPathname()));
        }
        $zip->addFromString('noor-property-connector/preset.php', "<?php\n// Written by the CRM when this copy was downloaded. Delete it to set things up by hand.\ndefined('ABSPATH') || exit;\nreturn ".var_export([
            'crm_url' => rtrim(url('/'), '/'), 'api_key' => $plain, 'business' => (string) Setting::get('business_name'),
        ], true).";\n");
        $zip->close();
        return response()->download($tmp, 'noor-property-connector-'.self::PLUGIN_VERSION.'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }
}
