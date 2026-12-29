<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const TABLES = ['categories', 'products', 'option_groups', 'options', 'delivery_zones'];

    public function up(): void
    {
        // Public pages show this ULID instead of the sequential id.
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->ulid('public_id')->nullable()->after('id');
            });

            foreach (DB::table($name)->pluck('id') as $id) {
                DB::table($name)->where('id', $id)->update(['public_id' => (string) Str::ulid()]);
            }

            Schema::table($name, function (Blueprint $table) {
                $table->ulid('public_id')->nullable(false)->unique()->change();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropUnique(['public_id']);
                $table->dropColumn('public_id');
            });
        }
    }
};
