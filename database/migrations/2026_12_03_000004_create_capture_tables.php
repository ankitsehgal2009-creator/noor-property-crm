<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sign-ins and connection keys for the NOOR Property Capture Chrome extension.
        Schema::create('ext_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->index();
            $t->string('kind', 10)->default('session'); // session (signed in from the extension), key (pcx_ key made on the website)
            $t->string('name', 120)->nullable();         // device or key label
            $t->string('prefix', 12);
            $t->string('token_hash', 64)->unique();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });

        // Listings read from property portals by the extension. Kept apart from inventory until someone imports them.
        Schema::create('captured_listings', function (Blueprint $t) {
            $t->id();
            $t->string('url_hash', 40)->unique();
            $t->string('url', 1000);
            $t->string('portal', 80)->nullable()->index();
            $t->string('title')->nullable();
            $t->string('price_text', 80)->nullable();
            $t->decimal('price', 16, 2)->nullable()->index();
            $t->string('bhk', 10)->nullable();
            $t->string('area_text', 80)->nullable();
            $t->decimal('area', 12, 2)->nullable();
            $t->string('area_unit', 10)->nullable();
            $t->decimal('rate', 14, 2)->nullable();
            $t->string('property_type', 30)->nullable()->index();
            $t->string('purpose', 10)->default('sale');
            $t->string('location')->nullable();
            $t->string('sector')->nullable()->index();
            $t->string('possession', 80)->nullable();
            $t->string('posted_by', 120)->nullable();
            $t->string('contact_name', 120)->nullable();
            $t->json('phones')->nullable();
            $t->string('image', 1000)->nullable();
            $t->text('description')->nullable();
            $t->json('extra')->nullable();
            $t->string('status', 12)->default('new')->index(); // new, imported, ignored
            $t->foreignId('property_id')->nullable();
            $t->foreignId('contact_id')->nullable();
            $t->foreignId('captured_by')->nullable();
            $t->unsignedInteger('times_seen')->default(1);
            $t->decimal('previous_price', 16, 2)->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('captured_listings');
        Schema::dropIfExists('ext_tokens');
    }
};
