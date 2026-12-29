<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Model events stay on: orders need them for public_id and the status history. */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([DemoStoreSeeder::class, DemoOrdersSeeder::class]);
    }
}
