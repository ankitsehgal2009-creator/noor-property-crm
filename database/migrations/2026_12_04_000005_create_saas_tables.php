<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns NOOR into a multi-broker platform: brokers (tenants), plans, subscription payments, website keys,
 * and a tenant_id on every business table. Existing data moves to broker #1.
 */
return new class extends Migration
{
    public const TENANT_TABLES = ['users', 'settings', 'audit_logs', 'notifications_inbox', 'contacts', 'properties', 'property_images', 'property_price_history',
        'leads', 'lead_activities', 'tasks', 'site_visits', 'deals', 'payments', 'documents', 'share_links', 'rate_rules', 'competitor_listings',
        'whatsapp_templates', 'whatsapp_messages', 'campaigns', 'social_posts', 'automation_rules', 'automation_runs', 'ai_usage_logs', 'mcp_tokens',
        'ext_tokens', 'captured_listings'];

    /** Settings that belong to the platform, not to a broker. */
    public const PLATFORM_KEYS = ['update_manifest_url', 'update_token', 'update_public_key', 'last_cron_at', 'heartbeat'];

    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->string('slug', 60)->unique();
            $t->string('tagline', 160)->nullable();
            $t->decimal('price_monthly', 10, 2)->default(0);
            $t->decimal('price_yearly', 10, 2)->default(0);
            $t->unsignedSmallInteger('trial_days')->default(14);
            $t->unsignedInteger('max_users')->nullable();       // null = no limit
            $t->unsignedInteger('max_properties')->nullable();
            $t->unsignedInteger('max_leads')->nullable();
            $t->unsignedInteger('ai_tokens_monthly')->nullable();
            $t->unsignedInteger('capture_monthly')->nullable();
            $t->json('features')->nullable();                   // feature keys included
            $t->boolean('white_label')->default(false);         // own logo/name everywhere, no platform credit
            $t->boolean('custom_domain')->default(false);
            $t->boolean('is_public')->default(true);            // shown on the pricing page
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('tenants', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('slug', 60)->unique();
            $t->string('domain', 190)->nullable()->unique();    // custom domain for the built-in site / CRM
            $t->string('owner_name', 120)->nullable();
            $t->string('email', 190)->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('gstin', 20)->nullable();
            $t->string('status', 12)->default('active');        // active, suspended
            $t->foreignId('plan_id')->nullable();
            $t->string('billing_cycle', 8)->default('monthly'); // monthly, yearly
            $t->timestamp('trial_ends_at')->nullable();
            $t->timestamp('subscription_ends_at')->nullable();
            $t->decimal('custom_price', 10, 2)->nullable();      // special price agreed with this broker
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('subscription_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->index();
            $t->foreignId('plan_id')->nullable();
            $t->string('cycle', 8)->default('monthly');
            $t->decimal('amount', 10, 2);                        // before tax
            $t->decimal('tax', 10, 2)->default(0);
            $t->decimal('total', 10, 2);
            $t->string('method', 20)->default('razorpay');       // razorpay, upi, bank, cash, cheque, free
            $t->string('status', 12)->default('created');        // created, paid, failed, refunded
            $t->string('reference', 120)->nullable();
            $t->string('razorpay_order_id', 60)->nullable()->unique();
            $t->string('razorpay_payment_id', 60)->nullable();
            $t->string('invoice_no', 30)->nullable()->unique();
            $t->timestamp('period_start')->nullable();
            $t->timestamp('period_end')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('recorded_by')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        // Keys for the broker's WordPress / Divi website (NOOR Property Connector plugin).
        Schema::create('site_keys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->index();
            $t->string('name', 80);
            $t->string('site_url', 255)->nullable();
            $t->string('prefix', 12);
            $t->string('key_hash', 64)->unique();
            $t->string('purge_secret', 64)->nullable();          // the CRM signs cache-refresh calls to the site with this
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });

        foreach (self::TENANT_TABLES as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->foreignId('tenant_id')->nullable()->after('id')->index());
            }
        }

        // Codes, slugs and setting keys only need to be unique inside one broker.
        Schema::table('properties', function (Blueprint $t) {
            $t->dropUnique('properties_code_unique');
            $t->dropUnique('properties_slug_unique');
            $t->unique(['tenant_id', 'code']);
            $t->unique(['tenant_id', 'slug']);
        });
        Schema::table('settings', function (Blueprint $t) {
            $t->dropUnique('settings_key_unique');
            $t->unique(['tenant_id', 'key']);
        });
        Schema::table('captured_listings', function (Blueprint $t) {
            $t->dropUnique('captured_listings_url_hash_unique');
            $t->unique(['tenant_id', 'url_hash']);
        });

        // Existing single-broker data becomes broker #1.
        if (DB::table('users')->exists()) {
            $get = fn ($k) => json_decode((string) DB::table('settings')->where('key', $k)->value('value'), true);
            $name = $get('business_name') ?: 'NOOR Property';
            $id = DB::table('tenants')->insertGetId(['name' => $name, 'slug' => \Illuminate\Support\Str::slug($name) ?: 'broker', 'status' => 'active',
                'email' => $get('business_email'), 'phone' => $get('business_phone'), 'city' => $get('business_city'), 'created_at' => now(), 'updated_at' => now()]);
            foreach (self::TENANT_TABLES as $table) {
                $q = DB::table($table)->whereNull('tenant_id');
                if ($table === 'users') {
                    $q->where('role', '!=', 'super_admin');
                }
                if ($table === 'settings') {
                    $q->whereNotIn('key', self::PLATFORM_KEYS);
                }
                $q->update(['tenant_id' => $id]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('captured_listings', function (Blueprint $t) { $t->dropUnique(['tenant_id', 'url_hash']); $t->unique('url_hash'); });
        Schema::table('settings', function (Blueprint $t) { $t->dropUnique(['tenant_id', 'key']); $t->unique('key'); });
        Schema::table('properties', function (Blueprint $t) { $t->dropUnique(['tenant_id', 'code']); $t->dropUnique(['tenant_id', 'slug']); $t->unique('code'); $t->unique('slug'); });
        foreach (self::TENANT_TABLES as $table) {
            if (Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) use ($table) { $t->dropIndex($table.'_tenant_id_index'); $t->dropColumn('tenant_id'); });
            }
        }
        Schema::dropIfExists('site_keys');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('plans');
    }
};
