<?php

namespace Tests\Feature;

use App\Models\Deal;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        \Illuminate\Support\Facades\Cache::flush();
        // Work inside the demo broker, as the app does for a signed-in broker user.
        \App\Support\Tenancy::set(\App\Models\Tenant::where('slug', 'noor-property')->first());
    }

    private function pagesFor(string $role): array
    {
        $lead = Lead::first();
        $prop = Property::first();
        $deal = Deal::first();
        $common = ['/app', '/app/leads', '/app/leads?view=list', '/app/leads/create', "/app/leads/{$lead->id}", "/app/leads/{$lead->id}/edit",
            '/app/properties', "/app/properties/{$prop->id}", '/app/profile', '/app/notifications', '/app/search?q=Amit'];
        $staff = ['/app/tasks', '/app/tasks?tab=overdue', '/app/tasks?tab=done', '/app/visits', '/app/contacts', '/app/contacts/create', '/app/calculators',
            '/app/calculators?rate=40000&area=250&plc=5&conv_value=10&conv_unit=marla', '/app/assistant', '/app/whatsapp', '/app/whatsapp/919876500001',
            '/app/properties/create', "/app/properties/{$prop->id}/edit", '/app/deals', "/app/deals/{$deal->id}", "/app/deals/{$deal->id}/edit", '/app/deals/create',
            '/app/campaigns', '/app/campaigns/create', '/app/campaigns/create?channel=whatsapp', '/app/marketing'];
        $owner = ['/app/automations', '/app/automations/create', '/app/partners', '/app/reports', '/app/owner', '/app/branding', '/app/billing'];
        foreach (array_keys(\App\Http\Controllers\SettingsController::TABS) as $t) {
            $owner[] = "/app/settings/{$t}";
        }
        $admin = [];
        foreach (array_keys(\App\Http\Controllers\AdminController::TABS) as $t) {
            $admin[] = "/app/admin/{$t}";
        }
        return match ($role) {
            'super_admin' => array_merge($common, $staff, $owner, $admin),
            'owner' => array_merge($common, $staff, $owner),
            'staff' => array_merge($common, $staff),
            'partner' => ['/app/leads', '/app/leads/create', '/app/properties', '/app/profile'],
        };
    }

    public function test_public_pages(): void
    {
        $p = Property::first();
        foreach (['/', '/properties', '/properties?type=plot', "/property/{$p->slug}", '/area/Sector%205', '/about', '/privacy', '/sitemap.xml', '/robots.txt', '/login', '/manifest.webmanifest', '/lang/hi'] as $url) {
            $this->get($url)->assertStatus($url === '/lang/hi' ? 302 : 200);
        }
        $this->get('/')->assertSee('NOOR Property');
    }

    public function test_every_role_can_open_its_pages(): void
    {
        foreach (['super_admin', 'owner', 'staff', 'partner'] as $role) {
            $user = User::withoutGlobalScope('tenant')->where('role', $role)->first();
            $session = $role === 'super_admin' ? ['admin_tenant_id' => \App\Models\Tenant::first()->id] : [];
            foreach ($this->pagesFor($role) as $url) {
                $res = $this->actingAs($user)->withSession($session)->get($url);
                $this->assertTrue($res->isOk(), "{$role} {$url} returned ".$res->status()."\n".($res->exception ? $res->exception->getMessage()." @ ".$res->exception->getFile().":".$res->exception->getLine() : ""));
            }
        }
    }

    public function test_hindi_pages_render(): void
    {
        $owner = User::where('role', 'owner')->first();
        $owner->update(['locale' => 'hi']);
        foreach (['/app', '/app/leads', '/app/properties', '/app/tasks'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }

    public function test_partner_cannot_open_owner_pages(): void
    {
        $partner = User::where('role', 'partner')->first();
        foreach (['/app/deals', '/app/owner', '/app/settings', '/app/admin', '/app/reports'] as $url) {
            $this->actingAs($partner)->get($url)->assertForbidden();
        }
        // partner sees only own leads
        $other = Lead::whereNull('partner_id')->first();
        $this->actingAs($partner)->get("/app/leads/{$other->id}")->assertForbidden();
    }

    public function test_staff_cannot_open_admin(): void
    {
        $staff = User::where('role', 'staff')->first();
        $this->actingAs($staff)->get('/app/admin')->assertForbidden();
        $this->actingAs($staff)->get('/app/settings')->assertForbidden();
    }

    public function test_lead_create_duplicate_and_matching(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner)->post('/app/leads', ['name' => 'Test Buyer', 'phone' => '+91 98765 11111', 'source' => 'walk_in', 'purpose' => 'buy',
            'property_type' => 'plot', 'budget_max' => 12000000, 'stage' => 'new', 'temperature' => 'warm'])->assertRedirect();
        $lead = Lead::where('phone', '9876511111')->first();
        $this->assertNotNull($lead);
        $this->assertNotNull($lead->assigned_to, 'round-robin automation should assign staff');
        $this->assertTrue($lead->matchingProperties()->count() > 0);
        // duplicate
        $this->actingAs($owner)->post('/app/leads', ['name' => 'Dup', 'phone' => '9876511111', 'source' => 'walk_in', 'purpose' => 'buy', 'stage' => 'new', 'temperature' => 'warm'])
            ->assertRedirect("/app/leads/{$lead->id}");
        $this->assertEquals(1, Lead::where('phone', '9876511111')->count());
    }

    public function test_property_with_watermarked_image(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::fake('local');
        $owner = User::where('role', 'owner')->first();
        $img = \Illuminate\Http\UploadedFile::fake()->image('plot.jpg', 1200, 800);
        $this->actingAs($owner)->post('/app/properties', ['title' => 'Test plot', 'purpose' => 'sale', 'type' => 'plot', 'city' => 'New Chandigarh', 'sector' => 'Sector 9',
            'area' => 200, 'area_unit' => 'sqyd', 'rate' => 40000, 'plc_pct' => 5, 'status' => 'available', 'images' => [$img]])->assertRedirect();
        $p = Property::where('title', 'Test plot')->with('images')->first();
        $this->assertEquals(8400000.0, (float) $p->total_price);
        $this->assertCount(1, $p->images);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($p->images[0]->path);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($p->images[0]->original_path);
        $this->assertNotEmpty($p->seo_title);
    }

    public function test_share_link_and_enquiry(): void
    {
        $owner = User::where('role', 'owner')->first();
        $lead = Lead::first();
        $this->actingAs($owner)->post("/app/leads/{$lead->id}/share", ['property_ids' => [Property::first()->id]])->assertRedirect();
        $link = \App\Models\ShareLink::first();
        auth()->logout();
        $this->get("/for/{$link->token}")->assertOk()->assertSee($lead->name);
        $this->post('/enquiry', ['name' => 'Web Visitor', 'phone' => '9988776655', 'consent' => 1, 'property_id' => Property::first()->id])->assertRedirect();
        $this->assertDatabaseHas('leads', ['phone' => '9988776655', 'source' => 'website', 'whatsapp_opt_in' => true]);
    }

    public function test_mcp_server(): void
    {
        $owner = User::where('role', 'owner')->first();
        $raw = 'noor_testtoken123';
        \App\Models\McpToken::create(['name' => 't', 'user_id' => $owner->id, 'token_hash' => hash('sha256', $raw), 'prefix' => 'noor_test', 'can_write' => true]);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => []])->assertStatus(401);
        $h = ['Authorization' => 'Bearer '.$raw];
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => []], $h)->assertOk()->assertJsonPath('result.serverInfo.name', 'noor-property-crm');
        $tools = $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'], $h)->json('result.tools');
        $this->assertContains('add_lead', array_column($tools, 'name'));
        $r = $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => ['name' => 'find_properties', 'arguments' => ['type' => 'plot']]], $h)->assertOk();
        $this->assertStringContainsString('Sector', $r->json('result.content.0.text'));
        $r = $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 4, 'method' => 'tools/call', 'params' => ['name' => 'search_leads', 'arguments' => ['query' => 'Amit']]], $h);
        $this->assertStringContainsString('•', $r->json('result.content.0.text'), 'phones are masked');
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], $h)->assertStatus(202);
    }

    public function test_whatsapp_webhook_creates_lead(): void
    {
        \App\Models\Setting::put('meta_app_secret', 'secret');
        $payload = ['entry' => [['changes' => [['value' => ['contacts' => [['wa_id' => '919811122233', 'profile' => ['name' => 'Karan']]],
            'messages' => [['from' => '919811122233', 'id' => 'wamid.1', 'type' => 'text', 'text' => ['body' => 'Need 200 gaj plot']]]]]]]]];
        $body = json_encode($payload);
        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'secret')], $body)->assertOk();
        $this->assertDatabaseHas('leads', ['phone' => '9811122233', 'source' => 'whatsapp']);
        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=bad'], $body)->assertStatus(401);
    }

    public function test_automation_scheduler_and_digest(): void
    {
        Lead::query()->update(['created_at' => now()->subDays(5), 'last_contacted_at' => null]);
        app(\App\Services\AutomationEngine::class)->runScheduled();
        $this->assertTrue(\App\Models\AutomationRun::count() > 0);
        $this->assertNotEmpty(app(\App\Services\DigestService::class)->text());
    }

    public function test_calculations(): void
    {
        $this->assertEquals('₹ 1,25,00,000', \App\Support\Money::inr(12500000));
        $this->assertEquals('₹ 1.25 Cr', \App\Support\Money::short(12500000));
        $this->assertEquals('₹ 45 L', \App\Support\Money::short(4500000));
        $this->assertEqualsWithDelta(20.0, \App\Support\Area::convert(1, 'kanal', 'marla'), 0.001);
        $this->assertEqualsWithDelta(9.0, \App\Support\Area::convert(1, 'sqyd', 'sqft'), 0.001);
    }

    public function test_update_backup_and_signature(): void
    {
        $svc = app(\App\Services\UpdateService::class);
        $sql = $svc->dumpDatabase();
        $this->assertStringContainsString('INSERT INTO `leads`', $sql);
        $this->assertFalse($svc->check()['ok'] && $svc->check()['available'] ?? false);
    }

    public function test_creative_poster(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $files = app(\App\Services\CreativeService::class)->make(Property::first(), 'just_listed', 'en');
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($files['image']);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($files['story']);
    }
}
