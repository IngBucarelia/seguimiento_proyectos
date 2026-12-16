<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seed principal de la base de datos.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndAdminSeeder::class,
            ProjectSeeder::class,
            TaskSeeder::class,
            DailyLogSeeder::class,
            MeetingMinuteSeeder::class,
            DeliveryActSeeder::class,
            SoftwareRequirementSpecSeeder::class,
            ImprovementSuggestionSeeder::class,
        ]);
    }
}
