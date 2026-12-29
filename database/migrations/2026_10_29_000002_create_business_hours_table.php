<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Several rows per weekday are allowed (e.g. lunch and dinner shifts).
        // If closes_at < opens_at, the shift ends after midnight.
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday ... 6 = Saturday
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestamps();

            $table->index(['store_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_hours');
    }
};
