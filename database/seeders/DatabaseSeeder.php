<?php

namespace Database\Seeders;

use App\Models\User;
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
        // Seed world data (countries, states, cities, etc.)
        $this->call(WorldSeeder::class);

        User::factory()->admin()->create([
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'adminstrators@example.com',
        ]);

        // Create test organization
        User::factory()->organization()->create([
            'first_name' => 'Test',
            'last_name' => 'Organization',
            'email' => 'tests@example.com',
        ]);

        // Create test applicant
        User::factory()->create([
            'first_name' => 'Test',
            'last_name' => 'Applicant',
            'email' => 'applicants@example.com',
        ]);

        // Run the job seeder
        $this->call(JobSeeder::class);
        $this->call(ApplicationForm::class);
    }
}
