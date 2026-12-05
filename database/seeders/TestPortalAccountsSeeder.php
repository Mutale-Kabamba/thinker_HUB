<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestPortalAccountsSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $passwordHash = Hash::make('ThinkerTest@2026');

        // Ensure a sample active course exists so Instructor & Student workspace switching works immediately
        $course = Course::query()->firstOrCreate(
            ['code' => 'TEST-101'],
            [
                'title' => 'Modern Cloud & AI Productivity Lab (Test Course)',
                'slug' => 'modern-cloud-ai-productivity-lab-test-course',
                'offering_mode' => 'once_off',
                'delivery_mode' => Course::DELIVERY_HYBRID,
                'course_by' => 'think.er HUB',
                'description' => 'Test course for verifying Admin, Instructor, Student, and SCORM/xAPI workflows.',
                'is_open_enrollment' => true,
                'is_active' => true,
            ]
        );

        // 1. All-in-One Switchable Account (Admin + Instructor + Student workspaces unlocked)
        $allInOne = User::query()->updateOrCreate(
            ['email' => 'tester@thinkerhub.online'],
            [
                'name' => 'Thinker QA Tester (All Roles)',
                'password' => $passwordHash,
                'role' => 'admin',
                'track' => 'Advanced',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $course->instructors()->syncWithoutDetaching([$allInOne->id]);
        Enrollment::query()->firstOrCreate([
            'user_id' => $allInOne->id,
            'course_id' => $course->id,
        ]);

        // 2. Dedicated Admin Test Account
        User::query()->updateOrCreate(
            ['email' => 'test.admin@thinkerhub.online'],
            [
                'name' => 'Test Admin',
                'password' => $passwordHash,
                'role' => 'admin',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        // 3. Dedicated Instructor Test Account
        $instructor = User::query()->updateOrCreate(
            ['email' => 'test.instructor@thinkerhub.online'],
            [
                'name' => 'Test Instructor',
                'password' => $passwordHash,
                'role' => 'instructor',
                'specialty' => 'Cloud & AI Engineering',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $course->instructors()->syncWithoutDetaching([$instructor->id]);

        // 4. Dedicated Student Test Account
        $student = User::query()->updateOrCreate(
            ['email' => 'test.student@thinkerhub.online'],
            [
                'name' => 'Test Student',
                'password' => $passwordHash,
                'role' => 'student',
                'track' => 'Beginner',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        Enrollment::query()->firstOrCreate([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        // 5. Dedicated Employer Test Account (Contributor Desk - Opportunities)
        User::query()->updateOrCreate(
            ['email' => 'test.employer@thinkerhub.online'],
            [
                'name' => 'Test Employer',
                'password' => $passwordHash,
                'role' => 'employer',
                'company' => 'think.er HUB Hiring Partner',
                'default_portal' => 'contributor',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        // 6. Dedicated Blogger Test Account (Contributor Desk - Short Blogs)
        User::query()->updateOrCreate(
            ['email' => 'test.blogger@thinkerhub.online'],
            [
                'name' => 'Test Blogger',
                'password' => $passwordHash,
                'role' => 'blogger',
                'default_portal' => 'contributor',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        // 7. Dedicated Researcher Test Account (Contributor Desk - Tips & Tricks)
        User::query()->updateOrCreate(
            ['email' => 'test.researcher@thinkerhub.online'],
            [
                'name' => 'Test Researcher',
                'password' => $passwordHash,
                'role' => 'researcher',
                'specialty' => 'Applied Tech & Tutorials',
                'default_portal' => 'contributor',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
    }
}
