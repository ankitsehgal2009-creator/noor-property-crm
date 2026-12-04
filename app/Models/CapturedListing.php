<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CapturedListing extends Model
{
    use BelongsToTenant;
    protected $fillable = ['url_hash', 'url', 'portal', 'title', 'price_text', 'price', 'bhk', 'area_text', 'area', 'area_unit', 'rate', 'property_type', 'purpose',
        'location', 'sector', 'possession', 'posted_by', 'contact_name', 'phones', 'image', 'description', 'extra', 'status', 'property_id', 'contact_id',
        'captured_by', 'times_seen', 'previous_price', 'last_seen_at'];

    protected function casts(): array
    {
        return ['phones' => 'array', 'extra' => 'array', 'last_seen_at' => 'datetime', 'price' => 'float', 'area' => 'float', 'rate' => 'float', 'previous_price' => 'float'];
    }

    public function property() { return $this->belongsTo(Property::class); }
    public function contact() { return $this->belongsTo(Contact::class); }
    public function capturer() { return $this->belongsTo(User::class, 'captured_by'); }

    public static function hashUrl(string $url): string
    {
        $p = parse_url($url) ?: [];
        $host = preg_replace('/^www\./', '', strtolower($p['host'] ?? ''));
        $path = rtrim($p['path'] ?? '', '/');
        $q = '';
        if (! empty($p['query']) && preg_match('/(?:^|&)(id|pid|propid|property_id|listing)=([^&]+)/i', $p['query'], $m)) {
            $q = '?'.strtolower($m[1]).'='.$m[2];
        }
        return sha1($host.strtolower($path).$q);
    }
}
