<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A store is the tenant. Every tenant-owned table carries store_id.
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug', 63)->unique(); // becomes the subdomain: {slug}.yourdomain.com (63 = DNS label limit)
            $table->text('description')->nullable();
            $table->string('whatsapp', 20);
            $table->string('logo_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('brand_color', 7)->nullable(); // e.g. #C8401B; null = default brand color of the design system

            $table->string('zip_code', 9)->nullable();
            $table->string('street')->nullable();
            $table->string('number', 20)->nullable();
            $table->string('neighborhood')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 2)->nullable();

            $table->boolean('is_open')->default(false); // manual open/closed switch
            $table->boolean('accepts_delivery')->default(true);
            $table->boolean('accepts_pickup')->default(true);
            $table->unsignedInteger('min_order_cents')->default(0);
            $table->unsignedSmallInteger('delivery_time_minutes')->nullable();
            $table->unsignedSmallInteger('pickup_time_minutes')->nullable();

            // Per-store sequential order number (increment inside a transaction with lockForUpdate)
            $table->unsignedInteger('last_order_number')->default(0);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
