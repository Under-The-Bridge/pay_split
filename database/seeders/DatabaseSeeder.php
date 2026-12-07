<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Group;
use App\Models\Member;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory(2)->create([
        //     'password' => '12345'
        // ]);
        // Group::factory(3)->create();
        for($i = 0; $i < 3; $i++){
            Member::create([
                'user_id' => User::inRandomOrder()->value('id'),
                'group_id' => Group::inRandomOrder()->value('id')
            ]);
        }
    }
}
