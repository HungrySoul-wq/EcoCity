<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DirectionSeeder::class,
            DemoUserSeeder::class,
            DemoTeamSeeder::class,
            DemoEventSeeder::class,
            DemoVolunteerApplicationSeeder::class,
        ]);
    }
}
