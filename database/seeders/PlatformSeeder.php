<?php

namespace Database\Seeders;

use App\Models\Platform;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        Platform::create(['name' => 'PC']);
        Platform::create(['name' => 'PS5']);
        Platform::create(['name' => 'Xbox']);
        Platform::create(['name' => 'Switch']);
    }
}
