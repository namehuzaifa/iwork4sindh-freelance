<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Reference data every installation needs. Sample accounts are separate: see DemoSeeder. */
    public function run(): void
    {
        $this->call(ReferenceSeeder::class);
    }
}
