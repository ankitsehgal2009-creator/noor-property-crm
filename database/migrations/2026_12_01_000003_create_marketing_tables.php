<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name');                 // internal name, also Meta template name
            $t->string('language', 10)->default('en'); // en, hi
            $t->string('category', 20)->default('utility'); // marketing, utility, authentication
            $t->text('body');                   // with {{1}} {{2}} placeholders, or {name} for wa.me
            $t->string('meta_status', 20)->default('local'); // local, pending, approved, rejected
            $t->string('rejection_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('whatsapp_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->nullable()->index();
            $t->string('phone', 20)->index();
            $t->string('direction', 3); // in, out
            $t->text('body')->nullable();
            $t->string('template')->nullable();
            $t->string('wa_message_id')->nullable()->index();
            $t->string('status', 20)->default('queued'); // queued, sent, delivered, read, failed, received
            $t->string('error')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->foreignId('campaign_id')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('channel', 20); // whatsapp, meta_ads
            $t->string('name');
            $t->string('status', 20)->default('draft'); // draft, pending_approval, scheduled, running, paused, completed, failed
            $t->foreignId('property_id')->nullable();
            $t->foreignId('template_id')->nullable();
            $t->json('audience')->nullable();  // segment filters or ad targeting
            $t->json('creative')->nullable();  // headline, text, images
            $t->decimal('daily_budget', 12, 2)->nullable();
            $t->decimal('total_budget', 12, 2)->nullable();
            $t->decimal('spend', 12, 2)->default(0);
            $t->unsignedInteger('reach')->default(0);
            $t->unsignedInteger('clicks')->default(0);
            $t->unsignedInteger('leads_count')->default(0);
            $t->unsignedInteger('sent')->default(0);
            $t->string('objective', 30)->nullable(); // lead_ads, click_to_whatsapp, traffic, boost
            $t->string('meta_campaign_id')->nullable();
            $t->string('meta_adset_id')->nullable();
            $t->string('meta_ad_id')->nullable();
            $t->string('meta_form_id')->nullable();
            $t->string('error')->nullable();
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->foreignId('created_by')->nullable();
            $t->foreignId('approved_by')->nullable();
            $t->timestamps();
        });

        Schema::create('social_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->nullable();
            $t->string('template', 30)->default('just_listed');
            $t->string('language', 5)->default('en');
            $t->text('caption')->nullable();
            $t->string('image_path')->nullable();
            $t->string('story_path')->nullable();
            $t->json('channels')->nullable(); // instagram, facebook, gbp
            $t->dateTime('scheduled_at')->nullable();
            $t->string('status', 20)->default('needs_approval'); // needs_approval, scheduled, posted, failed
            $t->json('result')->nullable();
            $t->foreignId('created_by')->nullable();
            $t->foreignId('approved_by')->nullable();
            $t->timestamps();
        });

        Schema::create('automation_rules', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('trigger', 40); // lead_created, lead_stale, visit_booked, price_dropped, payment_due, property_sold, deal_stage_changed
            $t->json('conditions')->nullable();
            $t->json('actions');
            $t->boolean('active')->default(true);
            $t->unsignedInteger('run_count')->default(0);
            $t->timestamp('last_run_at')->nullable();
            $t->timestamps();
        });

        Schema::create('automation_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rule_id')->index();
            $t->string('subject_type', 40)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('summary');
            $t->string('status', 10)->default('ok');
            $t->timestamps();
        });

        Schema::create('ai_usage_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('feature', 40)->index(); // description, seo, whatsapp_reply, ad_copy, caption, assistant, mcp, lead_parse
            $t->string('provider', 20);         // claude, openai, gemini
            $t->string('model', 80)->nullable();
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->decimal('cost_inr', 10, 4)->default(0);
            $t->boolean('success')->default(true);
            $t->string('error')->nullable();
            $t->timestamps();
        });

        Schema::create('mcp_tokens', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('token_hash', 64)->unique();
            $t->string('prefix', 12);
            $t->foreignId('user_id');
            $t->boolean('can_write')->default(false);
            $t->boolean('can_see_contacts')->default(false);
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });

        Schema::create('app_updates', function (Blueprint $t) {
            $t->id();
            $t->string('from_version', 20);
            $t->string('to_version', 20);
            $t->string('status', 20); // success, failed, rolled_back
            $t->string('backup_path')->nullable();
            $t->text('log')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['app_updates', 'mcp_tokens', 'ai_usage_logs', 'automation_runs', 'automation_rules', 'social_posts', 'campaigns', 'whatsapp_messages', 'whatsapp_templates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
