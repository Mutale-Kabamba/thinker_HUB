<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageMigrateToR2CommandTest extends TestCase
{
    public function test_dry_run_lists_files_without_copying(): void
    {
        Storage::fake('public');
        Storage::fake('r2');

        Storage::disk('public')->put('courses/thumb.png', 'png-data');

        $this->artisan('storage:migrate-to-r2 --dry-run')
            ->expectsOutputToContain('[DRY RUN] courses/thumb.png')
            ->assertExitCode(0);

        Storage::disk('r2')->assertMissing('courses/thumb.png');
    }

    public function test_it_copies_files_skips_matching_and_overwrites_on_flag(): void
    {
        Storage::fake('public');
        Storage::fake('r2');

        Storage::disk('public')->put('materials/guide.pdf', 'pdf-v1');
        Storage::disk('public')->put('avatars/user-1.jpg', 'jpg-bytes');

        $this->artisan('storage:migrate-to-r2')
            ->expectsOutputToContain('Copied: 2, Skipped: 0, Failed: 0')
            ->assertExitCode(0);

        $this->assertSame('pdf-v1', Storage::disk('r2')->get('materials/guide.pdf'));
        $this->assertSame('jpg-bytes', Storage::disk('r2')->get('avatars/user-1.jpg'));

        // Re-running without --overwrite skips identical files
        $this->artisan('storage:migrate-to-r2')
            ->expectsOutputToContain('Copied: 0, Skipped: 2, Failed: 0')
            ->assertExitCode(0);

        // Updating source file to a different size copies only the changed file
        Storage::disk('public')->put('materials/guide.pdf', 'pdf-v2-longer');

        $this->artisan('storage:migrate-to-r2')
            ->expectsOutputToContain('Copied: 1, Skipped: 1, Failed: 0')
            ->assertExitCode(0);

        $this->assertSame('pdf-v2-longer', Storage::disk('r2')->get('materials/guide.pdf'));

        // Passing --overwrite copies all files even when size matches
        $this->artisan('storage:migrate-to-r2 --overwrite')
            ->expectsOutputToContain('Copied: 2, Skipped: 0, Failed: 0')
            ->assertExitCode(0);
    }

    public function test_it_fails_cleanly_when_r2_credentials_are_missing(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('courses/thumb.png', 'png-data');

        config()->set('filesystems.disks.r2', [
            'driver' => 's3',
            'key' => '',
            'secret' => '',
            'region' => 'auto',
            'bucket' => 'thinker',
            'endpoint' => 'https://example.r2.cloudflarestorage.com',
        ]);

        $this->artisan('storage:migrate-to-r2')
            ->expectsOutputToContain("Target disk [r2] is missing 'key'")
            ->assertExitCode(1);
    }
}
