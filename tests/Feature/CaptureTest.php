<?php

namespace Tests\Feature;

use App\Models\CapturedListing;
use App\Models\ExtToken;
use App\Models\Property;
use App\Models\Setting;
use App\Models\User;
use App\Support\CaptureParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaptureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        \Illuminate\Support\Facades\Cache::flush();
    }

    private function item(string $id, array $over = []): array
    {
        return $over + ['url' => "https://www.99acres.com/plot-sector-115-mohali-r{$id}", 'title' => '200 Sq Yd Residential Plot in Sector 115, New Chandigarh',
            'price_text' => '₹1.1 Cr', 'area_text' => '200 sq yd', 'location' => 'Sector 115, New Chandigarh', 'posted_by' => 'Dealer', 'contact_name' => 'Ravi Estates',
            'phones' => ['+91 98765 43210'], 'image' => 'https://img.example.com/a.jpg', 'extra' => ['Facing' => 'East']];
    }

    public function test_parser_reads_indian_prices_and_areas(): void
    {
        $this->assertSame(11000000.0, CaptureParser::price('₹1.1 Cr'));
        $this->assertSame(4500000.0, CaptureParser::price('₹ 45 Lac'));
        $this->assertSame(3500000.0, CaptureParser::price('₹35,00,000'));
        $this->assertSame(25000.0, CaptureParser::price('₹25k'));
        $this->assertNull(CaptureParser::price('₹5,500 per sq.ft'));
        $this->assertSame([200.0, 'sqyd'], CaptureParser::area('200 sq. yards'));
        $this->assertSame([1450.0, 'sqft'], CaptureParser::area('1,450 sqft'));
        $this->assertSame([10.0, 'marla'], CaptureParser::area('10 Marla'));
        $this->assertSame('floor', CaptureParser::type('3 BHK Independent Builder Floor'));
        $this->assertSame('plot', CaptureParser::type('Residential Plot'));
        $this->assertSame('Sector 115', CaptureParser::sector('Plot in sec-115 Mohali'));
    }

    public function test_extension_login_capture_and_profile(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->postJson('/api/v1/ext/login', ['email' => $owner->email, 'password' => 'wrong'])->assertStatus(422);
        $this->postJson('/api/v1/ext/register', [])->assertStatus(403);
        $this->getJson('/api/v1/ext/me')->assertStatus(401);

        $login = $this->postJson('/api/v1/ext/login', ['email' => $owner->email, 'password' => 'password', 'device' => 'Chrome on Mac'])
            ->assertOk()->assertJsonPath('user.email', $owner->email)->assertJsonPath('subscription.allowed', true)->json();
        $token = $login['token'];
        $this->assertStringStartsWith('pcx_', $token);
        $this->assertNotEmpty($login['config']['portals']);

        $h = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/v1/ext/me', $h)->assertOk()->assertJsonStructure(['user', 'workspace', 'workspaces', 'subscription', 'config', 'urls' => ['captures', 'dashboard']]);
        $this->getJson('/api/v1/ext/config', $h)->assertOk()->assertJsonStructure(['config' => ['portals', 'challenge_words', 'max_pages', 'min_delay_seconds']]);

        $r = $this->postJson('/api/v1/ext/captures', ['page_url' => 'https://www.99acres.com/search', 'portal' => '99acres.com', 'items' => [$this->item('1'), $this->item('2')]], $h)
            ->assertOk()->assertJsonPath('result.created', 2)->assertJsonPath('result.updated', 0);
        $this->assertStringContainsString('/app/capture', $r->json('view_url'));

        $l = CapturedListing::first();
        $this->assertSame(11000000.0, $l->price);
        $this->assertSame('sqyd', $l->area_unit);
        $this->assertSame(55000.0, $l->rate);
        $this->assertSame('plot', $l->property_type);
        $this->assertSame('Sector 115', $l->sector);

        // same listing again, cheaper → update with price drop, no new row
        $this->postJson('/api/v1/ext/captures', ['portal' => '99acres.com', 'items' => [$this->item('1', ['price_text' => '₹1.05 Cr', 'url' => 'https://99acres.com/plot-sector-115-mohali-r1/'])]], $h)
            ->assertOk()->assertJsonPath('result.created', 0)->assertJsonPath('result.updated', 1);
        $l->refresh();
        $this->assertSame(2, $l->times_seen);
        $this->assertSame(11000000.0, $l->previous_price);
        $this->assertSame(2, CapturedListing::count());

        // monthly limit
        Setting::put('capture_monthly_limit', 3);
        $this->postJson('/api/v1/ext/captures', ['portal' => '99acres.com', 'items' => [$this->item('3'), $this->item('4')]], $h)
            ->assertOk()->assertJsonPath('result.created', 1)->assertJsonPath('result.over_limit', 1)->assertJsonPath('subscription.remaining', 0);

        $this->postJson('/api/v1/ext/logout', [], $h)->assertOk();
        $this->getJson('/api/v1/ext/me', $h)->assertStatus(401);
    }

    public function test_partner_cannot_use_extension_and_feature_switch(): void
    {
        $partner = User::where('role', 'partner')->first();
        $this->postJson('/api/v1/ext/login', ['email' => $partner->email, 'password' => 'password'])->assertStatus(403);

        $owner = User::where('role', 'owner')->first();
        [, $key] = ExtToken::issue($owner, 'key', 'Office PC');
        Setting::put('features_off', ['capture']);
        \Illuminate\Support\Facades\Cache::flush();
        $this->postJson('/api/v1/ext/captures', ['items' => [$this->item('9')]], ['Authorization' => 'Bearer '.$key])->assertStatus(403);
        $this->getJson('/api/v1/ext/me', ['Authorization' => 'Bearer '.$key])->assertOk()->assertJsonPath('subscription.allowed', false);
    }

    public function test_web_pages_import_and_keys(): void
    {
        $owner = User::where('role', 'owner')->first();
        [, $key] = ExtToken::issue($owner, 'key', 'Laptop');
        $this->postJson('/api/v1/ext/captures', ['portal' => 'magicbricks.com', 'items' => [$this->item('7', ['url' => 'https://www.magicbricks.com/propertyDetails/x?id=777'])]], ['Authorization' => 'Bearer '.$key])->assertOk();
        $l = CapturedListing::first();

        $this->actingAs($owner);
        $this->get('/app/capture')->assertOk()->assertSee('200 Sq Yd Residential Plot');
        $this->get('/app/capture?status=all&sort=rate&dropped=1&portal=magicbricks.com')->assertOk();
        $this->get('/app/capture/extension')->assertOk()->assertSee('Laptop');

        $this->post("/app/capture/{$l->id}/contact")->assertRedirect();
        $this->assertDatabaseHas('contacts', ['name' => 'Ravi Estates', 'type' => 'broker', 'phone' => '9876543210']);
        $this->post("/app/capture/{$l->id}/competitor")->assertRedirect();
        $this->assertDatabaseHas('competitor_listings', ['competitor' => 'Ravi Estates', 'rate' => 55000]);

        $before = Property::count();
        $res = $this->post("/app/capture/{$l->id}/import");
        $p = Property::latest('id')->first();
        $res->assertRedirect(route('properties.edit', $p));
        $this->assertSame($before + 1, Property::count());
        $this->assertSame('draft', $p->status);
        $this->assertFalse((bool) $p->is_public);
        $this->assertEquals(200, $p->area);
        $this->assertEquals(55000, $p->rate);
        $this->assertSame('imported', $l->fresh()->status);

        $this->post('/app/capture/extension/keys', ['name' => 'Front desk'])->assertSessionHas('new_key');
        $t = ExtToken::where('name', 'Front desk')->first();
        $this->post("/app/capture/extension/keys/{$t->id}/revoke")->assertRedirect();
        $this->assertNotNull($t->fresh()->revoked_at);
        $this->post('/app/capture/extension/settings', ['capture_monthly_limit' => 500, 'capture_delay' => 8, 'capture_max_pages' => 5])->assertRedirect();
        $this->assertEquals(500, Setting::get('capture_monthly_limit'));

        $zip = $this->get('/app/capture/extension/download');
        $zip->assertOk();
        $path = $zip->baseResponse->getFile()->getPathname();
        $z = new \ZipArchive();
        $z->open($path);
        $this->assertStringContainsString("DEFAULT_SITE_URL = '".url('/')."'", $z->getFromName('noor-property-capture/config.js'));
        $m = json_decode($z->getFromName('noor-property-capture/manifest.json'), true);
        $this->assertSame('NOOR Property Capture', $m['name']);
        $this->assertContains(rtrim(url('/'), '/').'/*', $m['host_permissions']);
        $z->close();
    }

    public function test_website_sign_in_returns_token_to_extension(): void
    {
        $staff = User::where('role', 'staff')->first();
        $uri = 'https://abcdefghijklmnopabcdefghijklmnop.chromiumapp.org/connected';
        $this->get('/extension/start?'.http_build_query(['redirect_uri' => $uri, 'state' => 'state-123456']))->assertRedirect('/login');
        $this->actingAs($staff);
        $this->get('/extension/start?'.http_build_query(['redirect_uri' => 'https://evil.example.com/x', 'state' => 'state-123456']))->assertStatus(400);
        $this->get('/extension/start?'.http_build_query(['redirect_uri' => $uri, 'state' => 'state-123456', 'device' => 'Chrome on Windows']))->assertOk()->assertSee('Chrome on Windows');
        $res = $this->post('/extension/approve', ['redirect_uri' => $uri, 'state' => 'state-123456', 'device' => 'Chrome on Windows', 'decision' => 'allow']);
        $loc = $res->headers->get('Location');
        $this->assertStringStartsWith($uri.'#token=pcx_', $loc);
        parse_str(parse_url($loc, PHP_URL_FRAGMENT), $frag);
        $this->assertSame('state-123456', $frag['state']);
        $this->getJson('/api/v1/ext/me', ['Authorization' => 'Bearer '.$frag['token']])->assertOk()->assertJsonPath('user.email', $staff->email);
    }
}
