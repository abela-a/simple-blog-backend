<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seeders = [
            //
        ];

        if (app()->environment('local')) {
            $seeders[] = UserSeeder::class;
            $seeders[] = PostSeeder::class;
        }

        $this->call($seeders);
    }
}
