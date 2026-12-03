<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;
use App\Models\Course;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Sitemap as SitemapTag;
use Spatie\Sitemap\Tags\Url;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mail:probe {--to=}', function (): int {
    $to = (string) ($this->option('to') ?: config('mail.from.address'));

    if ($to === '') {
        $this->error('No recipient email provided. Use --to=address@example.com or configure MAIL_FROM_ADDRESS.');
        return self::FAILURE;
    }

    $this->info('Mail configuration snapshot:');
    $this->line('MAIL_MAILER: '.(string) config('mail.default'));
    $this->line('SMTP host: '.(string) config('mail.mailers.smtp.host'));
    $this->line('SMTP port: '.(string) config('mail.mailers.smtp.port'));
    $this->line('SMTP scheme: '.var_export(config('mail.mailers.smtp.scheme'), true));
    $this->line('From address: '.(string) config('mail.from.address'));
    $this->line('To address: '.$to);

    try {
        Mail::raw('Thinker HUB mail probe at '.now()->toDateTimeString(), function ($message) use ($to): void {
            $message->to($to)->subject('Thinker HUB Mail Probe');
        });

        $this->info('Mail probe sent successfully.');
        return self::SUCCESS;
    } catch (\Throwable $exception) {
        $this->error('Mail probe failed: '.$exception->getMessage());
        return self::FAILURE;
    }
})->purpose('Send a probe email and print exact SMTP diagnostics.');

Artisan::command('seo:generate {--base-url=}', function (): int {
    $this->info('Generating sitemap index, child sitemaps, and robots.txt...');

    $configuredBaseUrl = (string) ($this->option('base-url') ?: config('app.url'));
    $baseUrl = rtrim($configuredBaseUrl, '/');

    if ($baseUrl === '') {
        $this->error('No base URL provided. Set APP_URL or pass --base-url=https://your-domain.com');

        return self::FAILURE;
    }

    if (app()->environment('production') && str_contains($baseUrl, 'localhost')) {
        $this->error('Refusing to generate production sitemap with localhost URLs. Set APP_URL to your live domain or pass --base-url.');

        return self::FAILURE;
    }

    $routeUrl = static function (string $name, array $parameters = []) use ($baseUrl): string {
        $path = (string) route($name, $parameters, false);

        if ($path === '/' || $path === '') {
            return $baseUrl;
        }

        return $baseUrl.'/'.ltrim($path, '/');
    };

    $staticSitemap = Sitemap::create()
        ->add(
            Url::create($routeUrl('home'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setPriority(1.0)
                ->setLastModificationDate(now())
        )
        ->add(
            Url::create($routeUrl('landing.courses'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setPriority(0.9)
                ->setLastModificationDate(now())
        )
        ->add(
            Url::create($routeUrl('hub.index'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                ->setPriority(0.85)
                ->setLastModificationDate(now())
        )
        ->add(
            Url::create($routeUrl('landing.instructors'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setPriority(0.75)
                ->setLastModificationDate(now())
        )
        ->add(
            Url::create($routeUrl('landing.instructors.apply'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                ->setPriority(0.7)
                ->setLastModificationDate(now())
        )
        ->add(
            Url::create($routeUrl('landing.contact'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                ->setPriority(0.6)
                ->setLastModificationDate(now())
        )
        ->add(
            Url::create($routeUrl('landing.privacy'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                ->setPriority(0.4)
                ->setLastModificationDate(now())
        )
        ->add(
            Url::create($routeUrl('landing.cookies'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                ->setPriority(0.4)
                ->setLastModificationDate(now())
        )
        ->add(
            Url::create($routeUrl('landing.terms'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                ->setPriority(0.4)
                ->setLastModificationDate(now())
        );

    $coursesSitemap = Sitemap::create();
    $courseUrlsCount = 0;

    try {
        $hasSqliteDatabaseFile = true;

        if (config('database.default') === 'sqlite') {
            $sqlitePath = (string) config('database.connections.sqlite.database');
            $hasSqliteDatabaseFile = $sqlitePath === ':memory:' || ($sqlitePath !== '' && is_file($sqlitePath));
        }

        if ($hasSqliteDatabaseFile && Schema::hasTable('courses')) {
            Course::query()
                ->where('is_active', true)
                ->latest('updated_at')
                ->get(['id', 'title', 'code', 'updated_at'])
                ->each(function (Course $course) use ($coursesSitemap, &$courseUrlsCount, $routeUrl, $baseUrl): void {
                    $slugSource = trim((string) ($course->title ?: $course->code ?: $course->id));
                    $slug = Str::slug($slugSource);

                    $courseUrl = Url::create($routeUrl('landing.courses.show', ['course' => $course->id, 'slug' => $slug]))
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                        ->setPriority(0.85)
                        ->setLastModificationDate($course->updated_at ?? now());

                    // Attach a representative image for richer sitemap indexing.
                    $courseUrl->addImage($baseUrl.'/images/logos/green.png', $course->title, '', $course->title);

                    $coursesSitemap->add($courseUrl);
                    $courseUrlsCount++;
                });
        }

        if ($hasSqliteDatabaseFile && Schema::hasTable('hub_posts')) {
            \App\Models\HubPost::query()
                ->where('is_published', true)
                ->latest('updated_at')
                ->get(['id', 'slug', 'title', 'updated_at'])
                ->each(function (\App\Models\HubPost $post) use ($staticSitemap, $routeUrl): void {
                    if (! empty($post->slug)) {
                        $staticSitemap->add(
                            Url::create($routeUrl('hub.show', ['post' => $post->slug]))
                                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                                ->setPriority(0.75)
                                ->setLastModificationDate($post->updated_at ?? now())
                        );
                    }
                });
        }

        if ($hasSqliteDatabaseFile && Schema::hasTable('users')) {
            \App\Models\User::query()
                ->whereIn('role', ['instructor', 'researcher', 'blogger', 'employer'])
                ->where('is_active', true)
                ->get(['id', 'name', 'updated_at'])
                ->each(function (\App\Models\User $member) use ($staticSitemap, $routeUrl): void {
                    $slug = Str::slug($member->name ?: (string) $member->id);
                    $staticSitemap->add(
                        Url::create($routeUrl('landing.instructors.show', ['instructor' => $member->id, 'slug' => $slug]))
                            ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                            ->setPriority(0.65)
                            ->setLastModificationDate($member->updated_at ?? now())
                    );
                });
        }
    } catch (\Throwable $e) {
        report($e);
        $this->warn('Dynamic records could not be loaded for sitemap. Static pages were still generated.');
    }

    $staticPath = public_path('sitemap-static.xml');
    $coursesPath = public_path('sitemap-courses.xml');
    $indexPath = public_path('sitemap.xml');

    $staticSitemap->writeToFile($staticPath);

    $sitemapIndex = SitemapIndex::create()
        ->add(
            SitemapTag::create($baseUrl.'/sitemap-static.xml')
                ->setLastModificationDate(now())
        );

    if ($courseUrlsCount > 0) {
        $coursesSitemap->writeToFile($coursesPath);

        $sitemapIndex->add(
            SitemapTag::create($baseUrl.'/sitemap-courses.xml')
                ->setLastModificationDate(now())
        );
    } elseif (is_file($coursesPath)) {
        @unlink($coursesPath);
        $this->warn('No active course URLs found. Skipped sitemap-courses.xml generation.');
    }

    $sitemapIndex->writeToFile($indexPath);

    $sitemapUrl = $baseUrl.'/sitemap.xml';

    $robots = implode(PHP_EOL, [
        'User-agent: *',
        'Allow: /',
        'Disallow: /manage',
        'Disallow: /instructor',
        'Disallow: /student',
        'Disallow: /parent',
        'Disallow: /dashboard',
        'Disallow: /checkout',
        'Disallow: /profile',
        'Disallow: /livewire',
        'Sitemap: '.$sitemapUrl,
        '',
    ]);

    file_put_contents(public_path('robots.txt'), $robots);

    $this->info('SEO assets generated successfully.');

    return self::SUCCESS;
})->purpose('Generate SEO sitemap.xml and robots.txt using Spatie sitemap.');

Schedule::command('seo:generate')
    ->dailyAt('02:30')
    ->withoutOverlapping();

Artisan::command('evaluations:publish', function (): int {
    $publishedQuizzes = \App\Models\Quiz::publishScheduled();

    $assignmentObserver = new \App\Observers\AssignmentObserver();
    $assignments = \App\Models\Assignment::query()
        ->whereNotNull('publish_at')
        ->where('publish_at', '<=', now())
        ->get();
    $assignmentsCount = 0;
    foreach ($assignments as $assignment) {
        $assignmentObserver->handleRelease($assignment);
        $assignmentsCount++;
    }

    $assessmentObserver = new \App\Observers\AssessmentObserver();
    $assessments = \App\Models\Assessment::query()
        ->whereNotNull('publish_at')
        ->where('publish_at', '<=', now())
        ->get();
    $assessmentsCount = 0;
    foreach ($assessments as $assessment) {
        $assessmentObserver->handleRelease($assessment);
        $assessmentsCount++;
    }

    $this->info("Published {$publishedQuizzes} quizzes, checked {$assignmentsCount} assignments and {$assessmentsCount} assessments.");

    return self::SUCCESS;
})->purpose('Publish any scheduled quizzes, assignments, and assessments whose publish_at timestamp has passed.');

Schedule::command('evaluations:publish')
    ->everyMinute()
    ->withoutOverlapping();

Artisan::command('quizzes:publish', function (): int {
    $published = \App\Models\Quiz::publishScheduled();
    $this->info("Published {$published} scheduled quizzes.");

    return self::SUCCESS;
})->purpose('Publish any scheduled quizzes whose publish_at timestamp has passed.');

Schedule::command('quizzes:publish')
    ->everyMinute()
    ->withoutOverlapping();

Artisan::command('storage:migrate-to-r2 {--source=public : Source filesystem disk name} {--target=r2 : Target R2 filesystem disk name} {--dry-run : Preview files without copying} {--overwrite : Overwrite files that already exist on target}', function (): int {
    $source = (string) $this->option('source');
    $target = (string) $this->option('target');
    $dryRun = (bool) $this->option('dry-run');
    $overwrite = (bool) $this->option('overwrite');

    $sourceDisk = \Illuminate\Support\Facades\Storage::disk($source);
    $targetDisk = \Illuminate\Support\Facades\Storage::disk($target);

    $sourceConfig = method_exists($sourceDisk, 'getConfig')
        ? (array) $sourceDisk->getConfig()
        : (array) config("filesystems.disks.{$source}", []);
    $targetConfig = method_exists($targetDisk, 'getConfig')
        ? (array) $targetDisk->getConfig()
        : (array) config("filesystems.disks.{$target}", []);

    if (($targetConfig['driver'] ?? null) === 's3') {
        foreach (['key', 'secret', 'bucket', 'endpoint'] as $requiredKey) {
            if (empty($targetConfig[$requiredKey])) {
                $this->error("Target disk [{$target}] is missing '{$requiredKey}'. Check your AWS_* / CLOUDFLARE_R2_* env variables.");

                return self::FAILURE;
            }
        }
    }

    if (($sourceConfig['driver'] ?? null) === 's3'
        && ($targetConfig['driver'] ?? null) === 's3'
        && ($sourceConfig['bucket'] ?? null) === ($targetConfig['bucket'] ?? null)
        && rtrim((string) ($sourceConfig['endpoint'] ?? ''), '/') === rtrim((string) ($targetConfig['endpoint'] ?? ''), '/')) {
        $this->error("Source [{$source}] and target [{$target}] point to the same bucket and endpoint. Run this while Laravel Cloud storage is still attached before detaching it.");

        return self::FAILURE;
    }

    $files = collect($sourceDisk->allFiles())
        ->reject(fn (string $path): bool => str_starts_with(basename($path), '.'))
        ->values();

    if ($files->isEmpty()) {
        $this->info("No files found on source disk [{$source}]. Nothing to copy.");

        return self::SUCCESS;
    }

    $this->info(sprintf(
        '%s %d file(s) from [%s] (%s) -> [%s] (%s)...',
        $dryRun ? 'Dry run:' : 'Copying',
        $files->count(),
        $source,
        (string) ($sourceConfig['bucket'] ?? $sourceConfig['root'] ?? $source),
        $target,
        (string) ($targetConfig['bucket'] ?? $targetConfig['root'] ?? $target),
    ));

    $copied = 0;
    $skipped = 0;
    $failed = 0;

    foreach ($files as $path) {
        try {
            if (! $overwrite && $targetDisk->exists($path)) {
                $sameSize = false;
                try {
                    $sameSize = $sourceDisk->size($path) === $targetDisk->size($path);
                } catch (\Throwable) {
                    $sameSize = false;
                }

                if ($sameSize) {
                    $skipped++;

                    continue;
                }
            }

            if ($dryRun) {
                $this->line("  [DRY RUN] {$path}");
                $copied++;

                continue;
            }

            $stream = $sourceDisk->readStream($path);
            if (! is_resource($stream)) {
                $this->error("  [FAILED] Could not open read stream: {$path}");
                $failed++;

                continue;
            }

            try {
                $written = $targetDisk->writeStream($path, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if ($written) {
                $this->line("  [COPIED] {$path}");
                $copied++;
            } else {
                $this->error("  [FAILED] Write returned false: {$path}");
                $failed++;
            }
        } catch (\Throwable $e) {
            $this->error("  [FAILED] {$path}: {$e->getMessage()}");
            $failed++;
        }
    }

    $this->newLine();
    $this->info("Done. Copied: {$copied}, Skipped: {$skipped}, Failed: {$failed}");

    return $failed > 0 ? self::FAILURE : self::SUCCESS;
})->purpose('Copy all files from the current source disk (e.g. Laravel Cloud public) to Cloudflare R2.');

