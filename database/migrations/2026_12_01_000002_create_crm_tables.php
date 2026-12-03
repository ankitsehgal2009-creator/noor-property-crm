<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Property owners, other brokers and developers whose inventory we sell
        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('owner'); // owner, broker, developer
            $t->string('name');
            $t->string('phone', 20)->nullable()->index();
            $t->string('alt_phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('firm')->nullable();
            $t->decimal('commission_pct', 5, 2)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('title');
            $t->string('title_hi')->nullable();
            $t->string('slug')->unique();
            $t->string('purpose', 10)->default('sale'); // sale, rent
            $t->string('type', 30)->index();           // plot, flat, floor, house, villa, commercial, booth, shop, land
            $t->string('city')->default('New Chandigarh');
            $t->string('sector')->nullable()->index();
            $t->string('address')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->decimal('area', 12, 2)->nullable();
            $t->string('area_unit', 10)->default('sqyd'); // sqyd, sqft, marla, kanal, gaj, bigha, acre
            $t->decimal('rate', 14, 2)->nullable();       // price per area unit
            $t->decimal('plc_pct', 5, 2)->default(0);      // preferential location charges
            $t->decimal('extra_charges', 14, 2)->default(0);
            $t->decimal('total_price', 16, 2)->nullable()->index();
            $t->unsignedTinyInteger('bedrooms')->nullable();
            $t->unsignedTinyInteger('bathrooms')->nullable();
            $t->string('facing')->nullable();
            $t->string('road_width')->nullable();
            $t->boolean('corner')->default(false);
            $t->boolean('park_facing')->default(false);
            $t->string('ownership')->nullable();
            $t->text('description')->nullable();
            $t->text('description_hi')->nullable();
            $t->json('amenities')->nullable();
            $t->string('video_url')->nullable();
            $t->string('status', 20)->default('available')->index(); // available, hold, sold, rented, draft
            $t->boolean('is_public')->default(true);
            $t->boolean('featured')->default(false);
            $t->boolean('hide_address')->default(true);
            $t->boolean('own_inventory')->default(true);
            $t->foreignId('contact_id')->nullable()->index(); // owner / broker
            $t->foreignId('created_by')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->boolean('seo_approved')->default(false);
            $t->unsignedInteger('views')->default(0);
            $t->timestamps();
        });

        Schema::create('property_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->index();
            $t->string('original_path');   // private storage, never served publicly
            $t->string('path');            // watermarked public version
            $t->string('thumb_path')->nullable();
            $t->string('alt')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('property_price_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->index();
            $t->decimal('rate', 14, 2)->nullable();
            $t->decimal('total_price', 16, 2)->nullable();
            $t->timestamps();
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 20)->index();
            $t->string('alt_phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('source', 30)->default('walk_in')->index(); // walk_in, phone, whatsapp, website, meta_ad, instagram, facebook, portal, referral, partner
            $t->string('purpose', 10)->default('buy'); // buy, rent, sell
            $t->string('property_type', 30)->nullable();
            $t->string('preferred_sectors')->nullable();
            $t->decimal('budget_min', 16, 2)->nullable();
            $t->decimal('budget_max', 16, 2)->nullable();
            $t->decimal('area_min', 12, 2)->nullable();
            $t->decimal('area_max', 12, 2)->nullable();
            $t->string('area_unit', 10)->default('sqyd');
            $t->string('stage', 20)->default('new')->index(); // new, contacted, visit, negotiation, won, lost
            $t->string('temperature', 10)->default('warm');   // hot, warm, cold
            $t->unsignedTinyInteger('score')->default(0);
            $t->foreignId('assigned_to')->nullable()->index();
            $t->foreignId('partner_id')->nullable()->index();
            $t->foreignId('property_id')->nullable(); // property they enquired about
            $t->string('campaign')->nullable();
            $t->boolean('whatsapp_opt_in')->default(false);
            $t->string('opt_in_source')->nullable();
            $t->timestamp('opt_in_at')->nullable();
            $t->timestamp('last_contacted_at')->nullable();
            $t->date('next_follow_up')->nullable()->index();
            $t->string('lost_reason')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('lead_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->index();
            $t->foreignId('user_id')->nullable();
            $t->string('type', 20); // call, whatsapp, note, visit, stage, email, system
            $t->string('outcome', 40)->nullable(); // connected, no_answer, busy, interested, not_interested
            $t->text('body')->nullable();
            $t->timestamps();
        });

        // Follow-ups, reminders and to-dos share one table
        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20)->default('follow_up'); // follow_up, todo, reminder
            $t->string('title');
            $t->text('notes')->nullable();
            $t->foreignId('lead_id')->nullable()->index();
            $t->foreignId('property_id')->nullable();
            $t->foreignId('deal_id')->nullable();
            $t->foreignId('assigned_to')->nullable()->index();
            $t->dateTime('due_at')->nullable()->index();
            $t->dateTime('done_at')->nullable();
            $t->string('priority', 10)->default('normal');
            $t->boolean('notified')->default(false);
            $t->foreignId('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('site_visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->index();
            $t->foreignId('property_id')->nullable()->index();
            $t->foreignId('staff_id')->nullable()->index();
            $t->dateTime('scheduled_at')->index();
            $t->string('status', 20)->default('scheduled'); // scheduled, done, cancelled, no_show
            $t->string('feedback')->nullable();
            $t->unsignedTinyInteger('rating')->nullable();
            $t->boolean('reminder_sent')->default(false);
            $t->timestamps();
        });

        // Closed / in-progress deals: the client who bought through the broker
        Schema::create('deals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->nullable()->index();
            $t->foreignId('property_id')->nullable()->index();
            $t->string('client_name');
            $t->string('client_phone', 20)->nullable();
            $t->decimal('deal_value', 16, 2)->default(0);
            $t->decimal('commission_pct', 5, 2)->nullable();
            $t->decimal('commission_amount', 14, 2)->default(0);
            $t->decimal('commission_received', 14, 2)->default(0);
            $t->foreignId('staff_id')->nullable();
            $t->decimal('staff_share_pct', 5, 2)->nullable();
            $t->foreignId('partner_id')->nullable()->index();
            $t->decimal('partner_share_pct', 5, 2)->nullable();
            $t->boolean('partner_paid')->default(false);
            $t->string('stage', 20)->default('token'); // token, agreement, payments, registry, handover, closed, cancelled
            $t->date('token_date')->nullable();
            $t->date('registry_date')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deal_id')->index();
            $t->string('label');
            $t->decimal('amount', 16, 2);
            $t->date('due_date')->nullable()->index();
            $t->date('paid_date')->nullable();
            $t->string('mode', 20)->nullable(); // cash, cheque, upi, bank, loan
            $t->string('reference')->nullable();
            $t->boolean('reminder_sent')->default(false);
            $t->timestamps();
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deal_id')->nullable()->index();
            $t->foreignId('property_id')->nullable()->index();
            $t->foreignId('lead_id')->nullable();
            $t->string('type', 30);  // brochure, kyc, title, agreement, receipt, noc, registry, possession, other
            $t->string('name');
            $t->string('path')->nullable();
            $t->unsignedTinyInteger('version')->default(1);
            $t->string('status', 20)->default('pending'); // pending, received, verified, needs_approval, approved, changes_requested, sent, not_started
            $t->foreignId('uploaded_by')->nullable();
            $t->foreignId('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        // Private client links: /for/{token} shows only selected properties
        Schema::create('share_links', function (Blueprint $t) {
            $t->id();
            $t->string('token', 40)->unique();
            $t->foreignId('lead_id')->nullable()->index();
            $t->string('client_name');
            $t->json('property_ids');
            $t->foreignId('created_by')->nullable();
            $t->unsignedInteger('views')->default(0);
            $t->timestamp('last_viewed_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });

        // Editable rate tables: circle rates, stamp duty and registration rules
        Schema::create('rate_rules', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20); // circle, stamp, registration
            $t->string('area_name');  // e.g. Sector 3, Mullanpur
            $t->string('property_type', 30)->nullable();
            $t->string('buyer_category', 20)->nullable(); // male, female, joint, any
            $t->decimal('value', 14, 2); // circle: ₹ per unit, stamp/registration: %
            $t->string('unit', 10)->nullable();
            $t->decimal('fixed_fee', 14, 2)->default(0);
            $t->date('effective_from')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('competitor_listings', function (Blueprint $t) {
            $t->id();
            $t->string('competitor');
            $t->string('property_type', 30)->nullable();
            $t->string('sector')->nullable();
            $t->decimal('area', 12, 2)->nullable();
            $t->string('area_unit', 10)->default('sqyd');
            $t->decimal('rate', 14, 2)->nullable();
            $t->string('source')->nullable(); // portal name or URL, entered by hand
            $t->text('note')->nullable();
            $t->date('seen_on')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['competitor_listings', 'rate_rules', 'share_links', 'documents', 'payments', 'deals', 'site_visits', 'tasks', 'lead_activities', 'leads', 'property_price_history', 'property_images', 'properties', 'contacts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
