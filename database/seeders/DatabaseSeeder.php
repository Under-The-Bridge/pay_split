<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $group = Group::factory()->create();
        $group->members()->attach($group->owner_id);
    }
}
