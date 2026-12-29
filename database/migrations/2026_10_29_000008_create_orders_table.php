<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique(); // used in the tracking URL (never expose sequential ids)
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('number'); // per-store display number (#123)

            // Suggested enums in the app (PHP backed enums), stored as strings:
            // status: pending, confirmed, preparing, out_for_delivery, completed, cancelled
            $table->string('status', 20)->default('pending');
            // fulfillment_type: delivery, pickup
            $table->string('fulfillment_type', 20);
            // payment_method: cash, card_on_delivery, pix_manual
            $table->string('payment_method', 30);
            // payment_status: pending, paid
            $table->string('payment_status', 20)->default('pending');
            $table->unsignedInteger('change_for_cents')->nullable(); // "troco para"

            // Customer and address are snapshots: later edits must not alter past orders.
            $table->string('customer_name');
            $table->string('customer_phone', 20);
            $table->string('address_street')->nullable();
            $table->string('address_number', 20)->nullable();
            $table->string('address_complement')->nullable();
            $table->string('address_neighborhood')->nullable();
            $table->string('address_reference')->nullable();
            $table->foreignId('delivery_zone_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('delivery_fee_cents')->default(0);
            $table->unsignedInteger('total_cents');
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['store_id', 'number']);
            $table->index(['store_id', 'status', 'created_at']); // orders panel
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
