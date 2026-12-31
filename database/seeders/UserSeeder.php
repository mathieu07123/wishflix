<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Joueur démo',
            'email' => 'demo@wishflix.com',
            'password' => 'demo1234',
        ]);

        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@wishflix.com',
            'password' => 'admin1234',
            'is_admin' => true,
        ]);
    }
}
