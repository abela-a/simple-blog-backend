<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        if ($users->count() > 0) {
            Post::factory(15)
                ->published()
                ->create(['user_id' => $users->random()->id]);

            Post::factory(5)
                ->draft()
                ->create(['user_id' => $users->random()->id]);

            foreach ($users->take(3) as $user) {
                Post::factory(2)->create([
                    'user_id' => $user->id,
                    'category_code' => 'tech',
                    'status' => 'published',
                    'is_published' => true,
                    'published_at' => now()->subDays(rand(1, 30)),
                ]);
            }
        }
    }
}
