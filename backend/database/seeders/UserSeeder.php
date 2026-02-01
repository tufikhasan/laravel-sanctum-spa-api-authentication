<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a specific test user with shop
        User::factory()->create([
            'name' => 'John Doe',
            'email' => 'johndoe@ecommerce.com',
        ]);
    }
}