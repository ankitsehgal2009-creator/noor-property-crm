<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Setting;
use App\Models\SiteKey;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SaasTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $a;
    private Tenant $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        \Illuminate\Support\Facades\Cache::flush();
        $this->a = Tenant::where('slug', 'noor-property')->first();
        [$this->b] = app(TenantProvisioner::class)->create(['business_name' => 'Sharma Realty', 'owner_name' => 'Vikas Sharma', 'email' => 'vikas@sharma.test',
            'password' => 'password', 'phone' => '9811100000', 'city' => 'Mohali', 'plan_id' => Plan::where('slug', 'starter')->value('id')]);
        Tenancy::run($this->b, fn () => Lead::create(['name' => 'B Buyer', 'phone' => '9000000001', 'source' => 'phone']));
        Tenancy::set(null);
    }

    private function user(string $email): User
    {
        return User::withoutGlobalScope('tenant')->where('email', $email)->first();
    }

    public function test_brokers_cannot_see_each_others_data(): void
    {
        $bLead = Tenancy::run($this->b, fn () => Lead::first());
        $aLead = Tenancy::run($this->a, fn () => Lead::first());
        $owner = $this->user('owner@noor.test');
        $this->actingAs($owner)->get('/app/leads?view=list')->assertOk()->assertSee($aLead->name)->assertDontSee('B Buyer');
        $this->actingAs($owner)->get("/app/leads/{$bLead->id}")->assertNotFound();
        $this->actingAs($this->user('vikas@sharma.test'))->get('/app/leads?view=list')->assertOk()->assertSee('B Buyer')->assertDontSee($aLead->name);
        $this->actingAs($this->user('vikas@sharma.test'))->get("/app/leads/{$aLead->id}")->assertNotFound();
        // Settings are per broker
        Tenancy::run($this->b, fn () => Setting::put('business_name', 'Sharma Realty Pvt'));
        $this->assertSame('NOOR Property', Tenancy::run($this->a, fn () => Setting::get('business_name')));
        $this->assertSame('Sharma Realty Pvt', Tenancy::run($this->b, fn () => Setting::get('business_name')));
        // Each broker got its own starter templates
        $this->assertGreaterThan(0, Tenancy::run($this->b, fn () => \App\Models\WhatsappTemplate::count()));
    }

    public function test_platform_admin_pages_and_broker_switch(): void
    {
        $admin = $this->user('admin@noor.test');
        $this->actingAs($admin)->get('/app')->assertRedirect(route('platform.tenants'));
        foreach (['/app/platform', '/app/platform/brokers', '/app/platform/brokers/new', "/app/platform/brokers/{$this->b->id}", '/app/platform/plans', '/app/platform/payments',
            '/app/platform/settings', '/app/platform/settings/billing', '/app/platform/settings/signup', '/app/platform/settings/email', '/app/branding', '/app/admin/overview'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->post('/app/platform/brokers', ['business_name' => 'Gill Estates', 'owner_name' => 'Harman Gill', 'email' => 'harman@gill.test', 'phone' => '9822200000',
            'plan_id' => Plan::where('slug', 'pro')->value('id'), 'billing_cycle' => 'yearly', 'trial_days' => 7])->assertRedirect()->assertSessionHas('ok');
        $gill = Tenant::where('name', 'Gill Estates')->first();
        $this->assertNotNull($gill->trial_ends_at);
        $this->assertSame('owner', $this->user('harman@gill.test')->role);

        $this->actingAs($admin)->post("/app/platform/brokers/{$this->b->id}/open")->assertRedirect(route('dashboard'));
        $this->actingAs($admin)->withSession(['admin_tenant_id' => $this->b->id])->get('/app/leads?view=list')->assertOk()->assertSee('B Buyer')->assertSee('Back to platform');
        $this->actingAs($admin)->withSession(['admin_tenant_id' => $this->b->id])->post('/app/platform/leave')->assertRedirect();

        // plans
        $this->actingAs($admin)->post('/app/platform/plans', ['name' => 'Solo', 'slug' => 'solo', 'price_monthly' => 499, 'price_yearly' => 4990, 'trial_days' => 7, 'max_users' => 1,
            'features' => ['public_site'], 'active' => 1, 'is_public' => 1])->assertSessionHas('ok');
        $this->assertDatabaseHas('plans', ['slug' => 'solo', 'max_users' => 1]);

        // settings
        $this->actingAs($admin)->post('/app/platform/settings/billing', ['platform_gst_pct' => 18, 'platform_grace_days' => 5, 'platform_invoice_prefix' => 'NPC', 'platform_razorpay_key' => 'rzp_test_x', 'platform_razorpay_secret' => 'sec'])->assertSessionHas('ok');
        $this->assertSame('sec', Setting::platform('platform_razorpay_secret'));
        Tenancy::set($this->b);
        $this->assertNull(Setting::get('platform_razorpay_key_missing'));
        $this->assertArrayNotHasKey('platform_razorpay_secret', Setting::all_cached());
    }

    public function test_staff_and_owner_cannot_open_platform(): void
    {
        $this->actingAs($this->user('owner@noor.test'))->get('/app/platform')->assertForbidden();
        $this->actingAs($this->user('gurpreet@noor.test'))->get('/app/billing')->assertForbidden();
    }

    public function test_signup_starts_trial(): void
    {
        $this->get('/')->assertOk(); // demo broker is the only... no: two brokers → platform page
        $this->get('/pricing')->assertOk()->assertSee('Starter');
        $this->get('/signup')->assertOk();
        $this->post('/signup', ['business_name' => 'Brar Homes', 'owner_name' => 'Jaspreet Brar', 'email' => 'jas@brar.test', 'phone' => '9833300000',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'plan' => 'pro', 'agree' => 1])->assertRedirect(route('dashboard'));
        $t = Tenant::where('name', 'Brar Homes')->first();
        $this->assertSame('trial', $t->state());
        $this->assertAuthenticatedAs($this->user('jas@brar.test'));
    }

    public function test_expired_broker_goes_to_billing_and_paused_is_logged_out(): void
    {
        $this->b->update(['trial_ends_at' => now()->subDays(10), 'subscription_ends_at' => null]);
        $vikas = $this->user('vikas@sharma.test');
        $this->assertSame('expired', $this->b->fresh()->state());
        $this->actingAs($vikas)->get('/app/leads')->assertRedirect(route('billing.index'));
        $this->actingAs($vikas)->get('/app/billing')->assertOk()->assertSee('Renew');

        // manual payment by platform admin unlocks
        $admin = $this->user('admin@noor.test');
        $this->actingAs($admin)->post("/app/platform/brokers/{$this->b->id}/payments", ['plan_id' => $this->b->plan_id, 'cycle' => 'monthly', 'amount' => 999, 'method' => 'upi', 'reference' => 'UTR123'])->assertSessionHas('ok');
        $this->assertSame('active', $this->b->fresh()->state());
        $pay = SubscriptionPayment::where('tenant_id', $this->b->id)->first();
        $this->assertSame('paid', $pay->status);
        $this->assertEquals(1178.82, $pay->total);
        $this->assertNotNull($pay->invoice_no);
        $this->actingAs($vikas)->get('/app/leads')->assertOk();
        $this->actingAs($vikas)->get("/app/billing/invoices/{$pay->id}")->assertOk()->assertSee($pay->invoice_no);
        $this->actingAs($this->user('owner@noor.test'))->get("/app/billing/invoices/{$pay->id}")->assertNotFound();

        $this->b->update(['status' => 'suspended']);
        $this->actingAs($vikas)->get('/app/leads')->assertRedirect('/login');
    }

    public function test_plan_limits(): void
    {
        $vikas = $this->user('vikas@sharma.test'); // Starter: 2 logins
        $this->actingAs($vikas)->post('/app/settings/users/save', ['name' => 'Staff One', 'email' => 's1@sharma.test', 'role' => 'staff', 'active' => 1])->assertSessionHasNoErrors();
        $this->actingAs($vikas)->post('/app/settings/users/save', ['name' => 'Staff Two', 'email' => 's2@sharma.test', 'role' => 'staff', 'active' => 1])->assertSessionHasErrors('limit');
        $this->assertNull(User::withoutGlobalScope('tenant')->where('email', 's2@sharma.test')->first());
    }

    public function test_razorpay_checkout_verify_and_webhook(): void
    {
        Setting::putPlatform('platform_razorpay_key', 'rzp_test_key');
        Setting::putPlatform('platform_razorpay_secret', 'rzp_secret');
        Setting::putPlatform('platform_razorpay_webhook_secret', 'wh_secret');
        Http::fake(['api.razorpay.com/*' => Http::sequence()->push(['id' => 'order_TEST1', 'amount' => 117882], 200)->push(['id' => 'order_TEST2'], 200)]);
        $vikas = $this->user('vikas@sharma.test');
        $o = $this->actingAs($vikas)->postJson('/app/billing/checkout', ['plan_id' => $this->b->plan_id, 'cycle' => 'monthly'])->assertOk()->json();
        $this->assertSame('order_TEST1', $o['order_id']);
        $this->assertSame(117882, $o['amount']);
        $this->actingAs($vikas)->postJson('/app/billing/verify', ['razorpay_order_id' => 'order_TEST1', 'razorpay_payment_id' => 'pay_1', 'razorpay_signature' => 'bad'])->assertStatus(422);
        $sig = hash_hmac('sha256', 'order_TEST1|pay_1', 'rzp_secret');
        $this->actingAs($vikas)->postJson('/app/billing/verify', ['razorpay_order_id' => 'order_TEST1', 'razorpay_payment_id' => 'pay_1', 'razorpay_signature' => $sig])->assertOk()->assertJsonPath('ok', true);
        $end = $this->b->fresh()->subscription_ends_at;
        $this->assertTrue($end->isFuture());

        // webhook for a second order (browser closed)
        $r = $this->actingAs($vikas)->postJson('/app/billing/checkout', ['plan_id' => $this->b->plan_id, 'cycle' => 'yearly']);
        $this->assertSame(200, $r->status(), (string) $r->getContent());
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_2', 'order_id' => 'order_TEST2']]]]);
        $this->call('POST', '/billing/razorpay/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => 'x'], $body)->assertStatus(401);
        $this->call('POST', '/billing/razorpay/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'wh_secret')], $body)->assertOk();
        $this->assertTrue($this->b->fresh()->subscription_ends_at->gt($end->copy()->addMonths(11)));
        $this->assertSame('paid', SubscriptionPayment::where('razorpay_order_id', 'order_TEST2')->value('status'));
    }

    public function test_branding_fonts_and_wording(): void
    {
        $owner = $this->user('owner@noor.test');
        $this->actingAs($owner)->post('/app/branding', ['brand_app_name' => 'Noor Estates', 'brand_tagline' => 'Since 2009', 'brand_font_body' => 'Poppins', 'brand_font_head' => 'Playfair Display',
            'brand_font_hindi' => 'Mukta', 'brand_font_size' => 17, 'brand_head_scale' => 1.2, 'brand_radius' => 8, 'brand_accent_custom' => '#1D4ED8',
            'text_en' => "All leads = Enquiries\nInventory = Properties", 'text_hi' => '', 'brand_login_title' => 'Welcome back'])->assertSessionHas('ok');
        $html = $this->actingAs($owner)->get('/app')->assertOk()->getContent();
        $this->assertStringContainsString('family=Poppins', $html);
        $this->assertStringContainsString('--fs:17px', $html);
        $this->assertStringContainsString('--accent:#1D4ED8', $html);
        $this->assertStringContainsString('Noor Estates', $html);
        $this->assertStringContainsString('Enquiries', $html);
        // other broker unaffected
        $this->assertStringNotContainsString('Enquiries', $this->actingAs($this->user('vikas@sharma.test'))->get('/app')->getContent());
        auth()->logout();
        $this->actingAs($owner)->post('/app/branding/reset')->assertSessionHas('ok');
        $this->assertStringNotContainsString('Noor Estates', $this->actingAs($owner)->get('/app')->getContent());
    }

    public function test_wordpress_site_api(): void
    {
        $owner = $this->user('owner@noor.test');
        $this->actingAs($owner)->get('/app/website')->assertOk();
        $this->actingAs($owner)->post('/app/website/keys', ['name' => 'Main site', 'site_url' => 'https://www.noorproperty.in'])->assertSessionHas('new_key');
        $key = session('new_key');
        $this->assertStringStartsWith('nsk_', $key);
        auth()->logout();
        $h = ['Authorization' => 'Bearer '.$key];

        $this->getJson('/api/v1/site/info')->assertStatus(401);
        $info = $this->getJson('/api/v1/site/info', $h)->assertOk()->assertJsonPath('business.name', 'NOOR Property')->json();
        $this->assertNotEmpty($info['purge_secret']);
        $list = $this->getJson('/api/v1/site/properties?type=plot&sort=price_asc&per_page=2', $h)->assertOk()->json();
        $this->assertCount(2, $list['data']);
        $this->assertSame('plot', $list['data'][0]['type']);
        $this->assertLessThanOrEqual($list['data'][1]['price'], $list['data'][0]['price']);
        $slug = $list['data'][0]['slug'];
        $this->getJson("/api/v1/site/properties/{$slug}", $h)->assertOk()->assertJsonStructure(['data' => ['images', 'price_breakdown', 'seo' => ['title', 'description'], 'similar']]);
        // Another broker's property is invisible with this key
        $bProp = Tenancy::run($this->b, fn () => Property::create(['title' => 'Sharma plot', 'type' => 'plot', 'area' => 100, 'area_unit' => 'sqyd', 'rate' => 30000, 'status' => 'available']));
        $this->getJson("/api/v1/site/properties/{$bProp->slug}", $h)->assertNotFound();

        $this->postJson('/api/v1/site/enquiries', ['name' => 'Web Visitor', 'phone' => '+91 99887 76655', 'message' => 'Call me', 'property' => $slug, 'consent' => true, 'want_visit' => true, 'page_url' => 'https://www.noorproperty.in/property/'.$slug], $h)
            ->assertOk()->assertJsonPath('ok', true);
        $lead = Tenancy::run($this->a, fn () => Lead::where('phone', '9988776655')->first());
        $this->assertNotNull($lead);
        $this->assertSame('website', $lead->source);
        $this->assertSame($this->a->id, $lead->tenant_id);

        // plugin download carries the CRM address and a fresh key
        $res = $this->actingAs($owner)->get('/app/website/plugin?with_key=1')->assertOk();
        $z = new \ZipArchive();
        $z->open($res->baseResponse->getFile()->getPathname());
        $preset = $z->getFromName('noor-property-connector/preset.php');
        $this->assertStringContainsString("'crm_url' => '".rtrim(url('/'), '/')."'", $preset);
        $this->assertStringContainsString("'api_key' => 'nsk_", $preset);
        $this->assertNotFalse($z->getFromName('noor-property-connector/includes/divi/modules.php'));
        $z->close();

        // revoke
        $k = SiteKey::withoutGlobalScope('tenant')->where('name', 'Main site')->first();
        $this->actingAs($owner)->post("/app/website/keys/{$k->id}/revoke")->assertSessionHas('ok');
        auth()->logout();
        $this->getJson('/api/v1/site/info', $h)->assertStatus(401);
    }

    public function test_webhook_finds_broker_by_slug(): void
    {
        Tenancy::run($this->b, fn () => Setting::put('meta_app_secret', 'bsecret'));
        $payload = ['entry' => [['changes' => [['value' => ['contacts' => [['wa_id' => '919811155555', 'profile' => ['name' => 'Ravi']]],
            'messages' => [['from' => '919811155555', 'id' => 'wamid.9', 'type' => 'text', 'text' => ['body' => 'Plot in Mohali?']]]]]]]]];
        $body = json_encode($payload);
        $this->call('POST', '/webhooks/whatsapp/'.$this->b->slug, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'bsecret')], $body)->assertOk();
        $this->assertSame($this->b->id, Lead::withoutGlobalScope('tenant')->where('phone', '9811155555')->value('tenant_id'));
    }
}
