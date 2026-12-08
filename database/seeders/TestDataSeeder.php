<?php

namespace Database\Seeders;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        // Create test user
        $user = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'role' => 'organization',
            ]
        );

        // Create organization
        $org = Organization::updateOrCreate(
            ['slug' => 'test-org'],
            ['name' => 'Test Organization']
        );

        // Create organization member
        $member = OrganizationMember::where('organization_id', $org->id)
            ->where('user_id', $user->id)
            ->first();
        if ($member) {
            $member->update(['role' => 'owner', 'status' => 'active']);
        } else {
            OrganizationMember::create([
                'organization_id' => $org->id,
                'user_id' => $user->id,
                'role' => 'owner',
                'status' => 'active',
            ]);
        }

        // Create HR Manager job with exact slug
        Job::updateOrCreate(
            ['slug' => 'hr-manager'],
            [
                'organization_id' => $org->id,
                'employer_id' => $user->id,
                'title' => 'HR Manager',
                'company' => $org->name,
                'description' => '<p>We are looking for an experienced HR Manager to lead our human resources department.</p><h3>Responsibilities</h3><ul><li>Manage recruitment and onboarding processes</li><li>Handle employee relations and conflict resolution</li><li>Oversee performance management systems</li><li>Develop HR policies and procedures</li><li>Manage compensation and benefits programs</li></ul><h3>Requirements</h3><ul><li>5+ years HR experience</li><li>CIPD Level 5 or equivalent</li><li>Strong knowledge of UK employment law</li><li>Excellent communication skills</li></ul>',
                'category' => 'Human Resources',
                'location' => 'London',
                'country_code' => 'GB',
                'employment_type' => 'full_time',
                'workplace_type' => 'hybrid',
                'start_date' => now()->addDays(30),
                'due_date' => now()->addDays(60),
                'status' => JobStatus::Open,
                'requires_identity_document' => true,
                'identity_requirement_reason' => 'This role involves access to sensitive employee data and requires enhanced DBS check.',
            ]
        );

        // Create a second job for testing
        Job::updateOrCreate(
            ['slug' => 'senior-software-engineer'],
            [
                'organization_id' => $org->id,
                'employer_id' => $user->id,
                'title' => 'Senior Software Engineer',
                'company' => $org->name,
                'description' => '<p>We are looking for a Senior Software Engineer to join our team.</p>',
                'category' => 'Engineering',
                'location' => 'Manchester',
                'country_code' => 'GB',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
                'start_date' => now()->addDays(30),
                'due_date' => now()->addDays(60),
                'status' => JobStatus::Open,
            ]
        );
    }
}