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
        User::factory(1)->admin()->create();
        User::factory(15)->active()->create();
        User::factory(3)->inactive()->create();
        User::factory(2)->unverified()->create();
    }
}
