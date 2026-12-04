<?php

namespace App\Services;

use App\Models\Broadcast;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\Course;
use App\Models\CourseRating;
use App\Models\ScormPackage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class ScormCourseBuilderService
{
    public function __construct(private readonly ScormPackageService $scormPackageService)
    {
    }

    /**
     * Smart-parse an uploaded file (.json, .md, .txt, .csv, .docx, .html, .zip) or pasted raw text
     * into a normalized Course Blueprint array ready for the visual editor.
     *
     * @return array<string, mixed>
     */
    public function importFromMedia(?string $fileAbsolutePath = null, ?string $originalFilename = null, ?string $pastedContent = null): array
    {
        if ($fileAbsolutePath && is_file($fileAbsolutePath)) {
            $ext = strtolower(pathinfo($originalFilename ?: $fileAbsolutePath, PATHINFO_EXTENSION));

            return match ($ext) {
                'json' => $this->parseJsonBlueprint((string) file_get_contents($fileAbsolutePath)),
                'csv' => $this->parseCsvContent((string) file_get_contents($fileAbsolutePath), $originalFilename ?: 'Imported CSV'),
                'xlsx' => $this->parseXlsxFile($fileAbsolutePath, $originalFilename ?: 'Imported Excel'),
                'docx' => $this->parseDocxFile($fileAbsolutePath, $originalFilename ?: 'Imported Document'),
                'zip' => $this->parseZipArchive($fileAbsolutePath, $originalFilename ?: 'Imported Archive'),
                'html', 'htm' => $this->parseHtmlContent((string) file_get_contents($fileAbsolutePath), $originalFilename ?: 'Imported HTML'),
                default => $this->parseMarkdownOrText((string) file_get_contents($fileAbsolutePath), $originalFilename),
            };
        }

        $raw = trim((string) $pastedContent);
        if ($raw === '') {
            throw new InvalidArgumentException('Provide a file or paste content to import.');
        }

        if (str_starts_with($raw, '{') || str_starts_with($raw, '[')) {
            try {
                return $this->parseJsonBlueprint($raw);
            } catch (\Throwable) {
                // Fall back to text parser
            }
        }

        return $this->parseMarkdownOrText($raw);
    }

    /**
     * Build a complete, standards-compliant multi-SCO SCORM 1.2, SCORM 2004, or xAPI (.zip) archive
     * at a temporary path and return the absolute path to the generated .zip file.
     *
     * @param  array<string, mixed>  $blueprint
     */
    public function buildZipArchive(array $blueprint): string
    {
        $standard = in_array($blueprint['standard'] ?? '', [
            ScormPackage::STANDARD_SCORM_12,
            ScormPackage::STANDARD_SCORM_2004,
            ScormPackage::STANDARD_XAPI,
        ], true) ? (string) $blueprint['standard'] : ScormPackage::STANDARD_SCORM_12;

        $courseTitle = trim((string) ($blueprint['title'] ?? 'Interactive SCORM Course')) ?: 'Interactive SCORM Course';
        $courseCode = trim((string) ($blueprint['code'] ?? 'SCORM-101')) ?: 'SCORM-101';
        $modules = is_array($blueprint['modules'] ?? null) ? array_values($blueprint['modules']) : [];

        if (empty($modules)) {
            throw new InvalidArgumentException('Add at least one module with a lesson or quiz before building the package.');
        }

        $tmpDir = storage_path('app/scorm-builder-tmp');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }

        $zipPath = $tmpDir . '/scorm_studio_' . Str::uuid() . '.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create SCORM archive on disk.');
        }

        // Add shared CSS & unified SCORM 1.2 / 2004 / xAPI runtime JS
        $zip->addFromString('assets/studio.css', $this->buildStudioCss());
        $zip->addFromString('assets/runtime.js', $this->buildUnifiedRuntimeJs());

        $scoIndex = 0;
        $manifestSections = [];
        $flatScos = [];
        $bundledMediaFiles = [];

        foreach ($modules as $mIdx => $module) {
            $sectionTitle = trim((string) ($module['title'] ?? ('Module ' . ($mIdx + 1)))) ?: ('Module ' . ($mIdx + 1));
            $items = is_array($module['items'] ?? null) ? array_values($module['items']) : [];
            $sectionScos = [];

            foreach ($items as $item) {
                $scoIndex++;
                $padded = str_pad((string) $scoIndex, 2, '0', STR_PAD_LEFT);
                $scoId = 'SCO_' . $padded;
                $resId = 'RES_' . $padded;
                $href = "scos/sco_{$padded}.html";
                $itemTitle = trim((string) ($item['title'] ?? ('Lesson ' . $scoIndex))) ?: ('Lesson ' . $scoIndex);
                $itemType = (string) ($item['type'] ?? 'lesson');

                // Bundle any local uploaded media stored on 'local' or 'public' disk
                $bundledMediaRel = null;
                if (! empty($item['media_disk_path'])) {
                    $srcDisk = (string) ($item['media_disk'] ?? 'local');
                    $diskPath = (string) $item['media_disk_path'];
                    if (Storage::disk($srcDisk)->exists($diskPath)) {
                        $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($diskPath)) ?: ('asset_' . $scoIndex);
                        $bundledMediaRel = 'media/' . $padded . '_' . $safeBase;
                        $zip->addFromString($bundledMediaRel, Storage::disk($srcDisk)->get($diskPath));
                        $bundledMediaFiles[] = $bundledMediaRel;
                    }
                }

                $html = $this->renderScoHtml(
                    scoId: $scoId,
                    courseTitle: $courseTitle,
                    sectionTitle: $sectionTitle,
                    item: $item,
                    bundledMediaPath: $bundledMediaRel ? ('../' . $bundledMediaRel) : null,
                    tabsMeta: is_array($blueprint['tabs'] ?? null) ? $blueprint['tabs'] : [],
                );

                $zip->addFromString($href, $html);

                $scoMeta = [
                    'sco_id' => $scoId,
                    'res_id' => $resId,
                    'section' => $sectionTitle,
                    'title' => $itemTitle,
                    'type' => $itemType,
                    'href' => $href,
                    'pass_percentage' => (int) ($item['pass_percentage'] ?? 70),
                ];

                $sectionScos[] = $scoMeta;
                $flatScos[] = $scoMeta;
            }

            if (! empty($sectionScos)) {
                $manifestSections[] = [
                    'id' => 'SEC_' . ($mIdx + 1),
                    'title' => $sectionTitle,
                    'scos' => $sectionScos,
                ];
            }
        }

        if (empty($flatScos)) {
            $zip->close();
            @unlink($zipPath);
            throw new InvalidArgumentException('Add at least one lesson, quiz, or lab item inside your modules.');
        }

        // Standalone index.html launcher (for external LMSs that launch index.html directly)
        $zip->addFromString('index.html', $this->renderStandaloneIndexHtml($courseTitle, $flatScos));

        // Save full course blueprint metadata inside package for portability
        $zip->addFromString('course-meta.json', json_encode([
            'generator' => 'think.er HUB SCORM/xAPI Studio',
            'course_code' => $courseCode,
            'course_title' => $courseTitle,
            'standard' => $standard,
            'tabs' => $blueprint['tabs'] ?? [],
            'scos_count' => count($flatScos),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if ($standard === ScormPackage::STANDARD_XAPI) {
            // Add imsmanifest.xml first so multi-SCO section & lesson hierarchy is parsed, plus tincan.xml for xAPI LMSs
            $zip->addFromString('imsmanifest.xml', $this->buildImsManifestXml($courseCode, $courseTitle, $manifestSections, $bundledMediaFiles, false));
            $zip->addFromString('tincan.xml', $this->buildTinCanXml($courseCode, $courseTitle, $flatScos));
        } else {
            $is2004 = $standard === ScormPackage::STANDARD_SCORM_2004;
            $zip->addFromString('imsmanifest.xml', $this->buildImsManifestXml($courseCode, $courseTitle, $manifestSections, $bundledMediaFiles, $is2004));
        }

        $zip->close();

        return $zipPath;
    }

    /**
     * Build the SCORM/xAPI package AND publish it directly to a new or existing Course,
     * populating Overview, Q&A, Notes, Announcements, Reviews, and Learning Tools.
     *
     * @param  array<string, mixed>  $blueprint
     * @return array{course: Course, package: ScormPackage}
     */
    public function publishToCourse(array $blueprint, ?User $author = null): array
    {
        $zipPath = $this->buildZipArchive($blueprint);

        try {
            $tabs = is_array($blueprint['tabs'] ?? null) ? $blueprint['tabs'] : [];
            $overview = is_array($tabs['overview'] ?? null) ? $tabs['overview'] : [];
            $targetCourseId = ! empty($blueprint['target_course_id']) ? (int) $blueprint['target_course_id'] : null;

            if ($targetCourseId) {
                $course = Course::findOrFail($targetCourseId);
                $updates = array_filter([
                    'overview' => trim((string) ($overview['about'] ?? '')) ?: null,
                    'description' => trim((string) ($overview['description'] ?? $overview['about'] ?? '')) ?: null,
                    'key_outcome' => trim((string) ($overview['key_outcome'] ?? '')) ?: null,
                    'requirements' => trim((string) ($overview['requirements'] ?? '')) ?: null,
                    'timeline' => trim((string) ($overview['timeline'] ?? '')) ?: null,
                    'course_by' => trim((string) ($overview['course_by'] ?? '')) ?: null,
                ], fn ($v) => $v !== null);

                if ($course->resolvedDeliveryMode() === Course::DELIVERY_COHORT) {
                    $updates['delivery_mode'] = Course::DELIVERY_HYBRID;
                }

                if (! empty($updates)) {
                    $course->update($updates);
                }
            } else {
                $title = trim((string) ($blueprint['title'] ?? 'Untitled Interactive Course')) ?: 'Untitled Interactive Course';
                $rawCode = strtoupper(trim((string) ($blueprint['code'] ?? '')));
                if ($rawCode === '') {
                    $rawCode = 'TH-' . strtoupper(Str::random(5));
                }
                while (Course::where('code', $rawCode)->exists()) {
                    $rawCode = $rawCode . '-' . rand(10, 99);
                }

                $baseSlug = Str::slug($title) ?: strtolower($rawCode);
                $slug = $baseSlug;
                $suffix = 1;
                while (Course::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $suffix++;
                }

                $course = Course::create([
                    'tenant_id' => $blueprint['tenant_id'] ?? $author?->managedTenantId(),
                    'title' => $title,
                    'slug' => $slug,
                    'code' => $rawCode,
                    'offering_mode' => 'once_off',
                    'delivery_mode' => in_array($blueprint['delivery_mode'] ?? '', [Course::DELIVERY_SELF_PACED, Course::DELIVERY_HYBRID], true)
                        ? $blueprint['delivery_mode']
                        : Course::DELIVERY_SELF_PACED,
                    'course_by' => trim((string) ($overview['course_by'] ?? ($author?->name ?: 'think.er HUB'))),
                    'description' => trim((string) ($overview['description'] ?? $overview['about'] ?? 'Interactive SCORM/xAPI course created in think.er HUB Studio.')),
                    'overview' => trim((string) ($overview['about'] ?? '')),
                    'key_outcome' => trim((string) ($overview['key_outcome'] ?? '')),
                    'requirements' => trim((string) ($overview['requirements'] ?? '')),
                    'timeline' => trim((string) ($overview['timeline'] ?? 'Self-paced')),
                    'is_open_enrollment' => true,
                    'is_active' => true,
                    'gamification_settings' => [
                        'learning_tools' => $tabs['learning_tools'] ?? [],
                        'review_prompt' => $tabs['reviews']['prompt'] ?? null,
                        'notes_prompts' => $tabs['notes']['prompts'] ?? null,
                    ],
                ]);

                if ($author && $author->role === 'instructor') {
                    $course->instructors()->syncWithoutDetaching([$author->id]);
                }
            }

            // If replacing previous SCORM packages on this course when requested
            if (! empty($blueprint['replace_existing_packages'])) {
                ScormPackage::query()->where('course_id', $course->id)->get()->each->delete();
            }

            $package = $this->scormPackageService->importZip($zipPath, [
                'title' => trim((string) ($blueprint['title'] ?? $course->title)),
                'course_id' => $course->id,
                'tenant_id' => $course->tenant_id,
                'disk' => (string) ($blueprint['disk'] ?? 'public'),
            ]);

            // If xAPI standard was chosen, ensure package standard reflects xAPI while preserving multi-SCO lesson_entries
            if (($blueprint['standard'] ?? '') === ScormPackage::STANDARD_XAPI && $package->standard !== ScormPackage::STANDARD_XAPI) {
                $package->update([
                    'standard' => ScormPackage::STANDARD_XAPI,
                    'version' => '1.0.3',
                ]);
            }

            // Seed Q&A Starter Threads into Course ChatRoom
            $qaList = is_array($tabs['qa'] ?? null) ? $tabs['qa'] : [];
            if (! empty($qaList) && $author) {
                $room = ChatRoom::firstOrCreate(
                    ['course_id' => $course->id, 'type' => 'course'],
                    ['name' => $course->title . ' — Q&A', 'created_by' => $author->id]
                );
                $room->members()->syncWithoutDetaching([$author->id]);

                foreach ($qaList as $qa) {
                    $q = trim((string) ($qa['question'] ?? ''));
                    $a = trim((string) ($qa['answer'] ?? ''));
                    if ($q !== '') {
                        ChatMessage::create([
                            'chat_room_id' => $room->id,
                            'user_id' => $author->id,
                            'body' => $a !== '' ? ($q . "\nAnswer: " . $a) : $q,
                        ]);
                    }
                }
            }

            // Seed Announcements into Course Broadcasts
            $announcements = is_array($tabs['announcements'] ?? null) ? $tabs['announcements'] : [];
            if (! empty($announcements) && $author) {
                foreach ($announcements as $ann) {
                    $subj = trim((string) ($ann['subject'] ?? ''));
                    $body = trim((string) ($ann['body'] ?? ''));
                    if ($subj !== '' && $body !== '') {
                        Broadcast::create([
                            'course_id' => $course->id,
                            'user_id' => $author->id,
                            'subject' => $subj,
                            'body' => $body,
                            'recipients_count' => 0,
                            'failed_count' => 0,
                            'sent_at' => now(),
                        ]);
                    }
                }
            }

            // Optional Starter Featured Review if provided by admin
            $seedReview = trim((string) ($tabs['reviews']['seed_review'] ?? ''));
            $seedRating = (int) ($tabs['reviews']['seed_rating'] ?? 0);
            if ($seedReview !== '' && $seedRating >= 1 && $seedRating <= 5 && $author) {
                CourseRating::updateOrCreate(
                    ['course_id' => $course->id, 'user_id' => $author->id],
                    ['rating' => $seedRating, 'review' => $seedReview]
                );
            }

            return [
                'course' => $course->fresh(),
                'package' => $package->fresh(),
            ];
        } finally {
            @unlink($zipPath);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function parseJsonBlueprint(string $rawJson): array
    {
        $decoded = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Invalid JSON structure.');
        }

        // Case 1: Array of quiz questions directly
        if (array_is_list($decoded) && isset($decoded[0]['question'])) {
            return [
                'title' => 'Imported Quiz Course',
                'modules' => [[
                    'title' => 'Module 1: Assessment',
                    'items' => [[
                        'type' => 'quiz',
                        'title' => 'Imported Knowledge Check',
                        'pass_percentage' => 70,
                        'time_limit_minutes' => 15,
                        'questions' => $this->normalizeQuestionsArray($decoded),
                    ]],
                ]],
            ];
        }

        // Case 2: Course JSON with sections/modules or lessons
        if (array_is_list($decoded) && isset($decoded[0]['title'])) {
            $decoded = $decoded[0];
        }

        $modules = [];
        $rawModules = $decoded['modules'] ?? $decoded['sections'] ?? null;

        if (is_array($rawModules)) {
            foreach ($rawModules as $mIdx => $sec) {
                $secItems = [];
                foreach (($sec['items'] ?? $sec['lessons'] ?? []) as $les) {
                    $type = strtolower((string) ($les['type'] ?? 'lesson'));
                    if ($type === 'reading' || $type === 'video') {
                        $type = 'lesson';
                    }
                    $secItems[] = [
                        'type' => in_array($type, ['lesson', 'quiz', 'assignment', 'flashcards'], true) ? $type : 'lesson',
                        'title' => (string) ($les['title'] ?? 'Untitled Step'),
                        'body' => (string) ($les['body'] ?? $les['reading_body'] ?? $les['content'] ?? ''),
                        'video_url' => (string) ($les['video_url'] ?? ''),
                        'takeaway' => (string) ($les['takeaway'] ?? ''),
                        'pass_percentage' => (int) ($les['pass_percentage'] ?? 70),
                        'time_limit_minutes' => (int) ($les['time_limit_minutes'] ?? 0),
                        'questions' => $this->normalizeQuestionsArray($les['questions'] ?? []),
                        'checklist' => is_array($les['checklist'] ?? null) ? array_values($les['checklist']) : [],
                        'cards' => is_array($les['cards'] ?? null) ? array_values($les['cards']) : [],
                    ];
                }
                $modules[] = [
                    'title' => (string) ($sec['title'] ?? ('Module ' . ($mIdx + 1))),
                    'items' => $secItems,
                ];
            }
        }

        return [
            'title' => (string) ($decoded['title'] ?? 'Imported Interactive Course'),
            'code' => (string) ($decoded['code'] ?? ''),
            'overview' => [
                'about' => (string) ($decoded['overview'] ?? $decoded['description'] ?? ''),
                'key_outcome' => (string) ($decoded['key_outcome'] ?? ''),
                'requirements' => (string) ($decoded['requirements'] ?? ''),
                'timeline' => (string) ($decoded['timeline'] ?? 'Self-paced'),
            ],
            'modules' => $modules,
            'tabs' => is_array($decoded['tabs'] ?? null) ? $decoded['tabs'] : [],
        ];
    }

    /**
     * @param  array<int, mixed>  $rawQuestions
     * @return array<int, array<string, mixed>>
     */
    private function normalizeQuestionsArray(array $rawQuestions): array
    {
        $out = [];
        foreach ($rawQuestions as $q) {
            if (! is_array($q)) {
                continue;
            }
            $qType = strtolower((string) ($q['type'] ?? 'mcq'));
            $options = [];
            $correctIdx = (int) ($q['correct_index'] ?? 0);

            if (is_array($q['options'] ?? null)) {
                foreach (array_values($q['options']) as $idx => $opt) {
                    if (is_array($opt)) {
                        $options[] = (string) ($opt['text'] ?? $opt['option_text'] ?? '');
                        if (! empty($opt['is_correct'])) {
                            $correctIdx = $idx;
                        }
                    } else {
                        $options[] = (string) $opt;
                    }
                }
            }

            if (empty($options) && $qType !== 'short') {
                $options = ['True', 'False'];
            }

            $out[] = [
                'type' => in_array($qType, ['mcq', 'tf', 'short'], true) ? $qType : 'mcq',
                'question' => trim((string) ($q['question'] ?? $q['question_text'] ?? 'Question')),
                'options' => $options,
                'correct_index' => $correctIdx,
                'sample_answer' => (string) ($q['sample_answer'] ?? ''),
                'explanation' => (string) ($q['explanation'] ?? ''),
            ];
        }

        return $out;
    }

    /**
     * Parse Markdown / plain text syllabus or lecture notes into structured Modules & Lessons.
     *
     * @return array<string, mixed>
     */
    private function parseMarkdownOrText(string $text, ?string $filename = null): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $courseTitle = $filename ? pathinfo($filename, PATHINFO_FILENAME) : 'Imported Course';
        $modules = [];
        $currentModule = null;
        $currentItem = null;

        $flushItem = function () use (&$currentModule, &$currentItem): void {
            if ($currentItem !== null) {
                $currentItem['body'] = $this->markdownToHtml(trim($currentItem['body']));
                if ($currentModule === null) {
                    $currentModule = ['title' => 'Module 1: Core Concepts', 'items' => []];
                }
                $currentModule['items'][] = $currentItem;
                $currentItem = null;
            }
        };

        $flushModule = function () use (&$modules, &$currentModule, $flushItem): void {
            $flushItem();
            if ($currentModule !== null && ! empty($currentModule['items'])) {
                $modules[] = $currentModule;
            }
            $currentModule = null;
        };

        foreach ($lines as $line) {
            if (preg_match('/^#\s+(.+)$/', $line, $m)) {
                $courseTitle = trim($m[1]);
                continue;
            }
            if (preg_match('/^##\s+(.+)$/', $line, $m)) {
                $flushModule();
                $currentModule = ['title' => trim($m[1]), 'items' => []];
                continue;
            }
            if (preg_match('/^###\s+(.+)$/', $line, $m)) {
                $flushItem();
                $heading = trim($m[1]);
                $isUrlOnly = false;
                $currentItem = [
                    'type' => 'lesson',
                    'title' => $heading,
                    'body' => '',
                    'video_url' => $isUrlOnly ? '' : '',
                    'takeaway' => '',
                    'questions' => [],
                    'checklist' => [],
                ];
                continue;
            }

            if ($currentItem === null) {
                if (trim($line) === '') {
                    continue;
                }
                $currentItem = [
                    'type' => 'lesson',
                    'title' => $currentModule ? ($currentModule['title'] . ' — Overview') : 'Introduction',
                    'body' => '',
                    'video_url' => '',
                    'takeaway' => '',
                    'questions' => [],
                    'checklist' => [],
                ];
            }

            // Auto-detect standalone YouTube / Vimeo URLs in pasted notes
            if (preg_match('#^https?://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/|vimeo\.com/)\S+$#i', trim($line))) {
                $currentItem['video_url'] = trim($line);
                continue;
            }

            $currentItem['body'] .= $line . "\n";
        }

        $flushModule();

        if (empty($modules)) {
            $modules[] = [
                'title' => 'Module 1: Course Content',
                'items' => [[
                    'type' => 'lesson',
                    'title' => 'Lesson 1',
                    'body' => $this->markdownToHtml($text),
                    'video_url' => '',
                    'takeaway' => '',
                    'questions' => [],
                    'checklist' => [],
                ]],
            ];
        }

        return [
            'title' => str_replace(['_', '-'], ' ', $courseTitle),
            'modules' => $modules,
        ];
    }

    /**
     * Parse CSV rows into either a Quiz SCO (if question columns exist) or Lesson SCOs.
     *
     * @return array<string, mixed>
     */
    private function parseCsvContent(string $csvRaw, string $filename): array
    {
        $rows = array_values(array_filter(array_map('str_getcsv', preg_split('/\r\n|\r|\n/', trim($csvRaw)) ?: []), fn ($r) => ! empty(array_filter($r))));
        if (count($rows) < 2) {
            throw new InvalidArgumentException('CSV file must include a header row and at least one data row.');
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows));
        $title = str_replace(['_', '-'], ' ', pathinfo($filename, PATHINFO_FILENAME));

        if (in_array('question', $headers, true)) {
            $questions = [];
            foreach ($rows as $row) {
                $assoc = [];
                foreach ($headers as $i => $h) {
                    $assoc[$h] = trim((string) ($row[$i] ?? ''));
                }
                if (($assoc['question'] ?? '') === '') {
                    continue;
                }
                $opts = array_values(array_filter([
                    $assoc['option_a'] ?? $assoc['a'] ?? '',
                    $assoc['option_b'] ?? $assoc['b'] ?? '',
                    $assoc['option_c'] ?? $assoc['c'] ?? '',
                    $assoc['option_d'] ?? $assoc['d'] ?? '',
                ], fn ($v) => $v !== ''));

                $ansRaw = strtoupper($assoc['answer'] ?? $assoc['correct'] ?? 'A');
                $correctIdx = match ($ansRaw) {
                    'B', '2' => 1,
                    'C', '3' => 2,
                    'D', '4' => 3,
                    default => 0,
                };

                $questions[] = [
                    'type' => 'mcq',
                    'question' => $assoc['question'],
                    'options' => ! empty($opts) ? $opts : ['True', 'False'],
                    'correct_index' => min($correctIdx, max(0, count($opts) - 1)),
                    'explanation' => $assoc['explanation'] ?? '',
                    'sample_answer' => '',
                ];
            }

            return [
                'title' => $title,
                'modules' => [[
                    'title' => 'Module 1: Interactive Quiz',
                    'items' => [[
                        'type' => 'quiz',
                        'title' => $title . ' Quiz',
                        'pass_percentage' => 70,
                        'time_limit_minutes' => 15,
                        'questions' => $questions,
                    ]],
                ]],
            ];
        }

        // Otherwise treat CSV as section, title, content, video_url
        $grouped = [];
        foreach ($rows as $row) {
            $assoc = [];
            foreach ($headers as $i => $h) {
                $assoc[$h] = trim((string) ($row[$i] ?? ''));
            }
            $sec = $assoc['section'] ?? $assoc['module'] ?? 'Module 1';
            $grouped[$sec][] = [
                'type' => 'lesson',
                'title' => $assoc['title'] ?? $assoc['lesson'] ?? 'Lesson',
                'body' => $this->markdownToHtml($assoc['content'] ?? $assoc['body'] ?? ''),
                'video_url' => $assoc['video_url'] ?? '',
                'takeaway' => $assoc['takeaway'] ?? '',
                'questions' => [],
                'checklist' => [],
            ];
        }

        $modules = [];
        foreach ($grouped as $secTitle => $items) {
            $modules[] = ['title' => $secTitle, 'items' => $items];
        }

        return ['title' => $title, 'modules' => $modules];
    }

    /**
     * Smart-parse quiz file (.csv, .xlsx, .json) into one or more grouped Quiz definitions,
     * automatically extracting Target Module (`module`) and Quiz Title (`quiz_title`) from
     * file columns, JSON metadata, Excel sheet names, or the uploaded filename.
     *
     * @return array<int, array{module: ?string, quiz_title: string, pass_percentage: int, questions: array<int, array<string, mixed>>}>
     */
    public function parseQuizGroupsFromFile(string $filePath, string $originalFilename): array
    {
        if (! is_file($filePath)) {
            throw new InvalidArgumentException('Uploaded quiz file could not be found.');
        }

        $ext = strtolower(pathinfo($originalFilename ?: $filePath, PATHINFO_EXTENSION));
        [$fallbackModule, $fallbackQuizTitle] = $this->inferModuleAndQuizFromFilename($originalFilename ?: basename($filePath));

        if ($ext === 'json') {
            $decoded = json_decode((string) file_get_contents($filePath), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($decoded)) {
                throw new InvalidArgumentException('Quiz JSON must be an object or array of question objects.');
            }

            // 1. { "quizzes": [ { "module": "...", "quiz_title": "...", "questions": [...] } ] } or [ { "questions": [...] }, ... ]
            $quizBlocks = null;
            if (isset($decoded['quizzes']) && is_array($decoded['quizzes'])) {
                $quizBlocks = $decoded['quizzes'];
            } elseif (array_is_list($decoded) && isset($decoded[0]) && is_array($decoded[0]) && isset($decoded[0]['questions']) && is_array($decoded[0]['questions'])) {
                $quizBlocks = $decoded;
            }

            if ($quizBlocks !== null) {
                $groups = [];
                foreach ($quizBlocks as $idx => $block) {
                    if (! is_array($block)) {
                        continue;
                    }
                    $mod = $this->cleanNullableString($block['module'] ?? $block['target_module'] ?? $block['section'] ?? $fallbackModule);
                    $qTitle = $this->cleanNullableString($block['quiz_title'] ?? $block['title'] ?? $block['name'] ?? null)
                        ?? ($idx === 0 ? $fallbackQuizTitle : ($fallbackQuizTitle . ' ' . ($idx + 1)));
                    $rawList = is_array($block['questions'] ?? null) ? $block['questions'] : [];
                    $qs = $this->parseJsonQuestionList($rawList);
                    if (! empty($qs)) {
                        $groups[] = [
                            'module' => $mod,
                            'quiz_title' => $qTitle,
                            'pass_percentage' => max(1, min(100, (int) ($block['pass_percentage'] ?? 70))),
                            'questions' => $qs,
                        ];
                    }
                }
                if (empty($groups)) {
                    throw new InvalidArgumentException('No valid question rows were found in the uploaded JSON file.');
                }

                return $groups;
            }

            // 2. { "module": "...", "quiz_title": "...", "questions": [...] } or flat [ { "question": "...", ... } ]
            $topModule = $this->cleanNullableString($decoded['module'] ?? $decoded['target_module'] ?? $decoded['section'] ?? $fallbackModule);
            $topTitle = $this->cleanNullableString($decoded['quiz_title'] ?? $decoded['title'] ?? $decoded['name'] ?? null) ?? $fallbackQuizTitle;
            $topPass = max(1, min(100, (int) ($decoded['pass_percentage'] ?? 70)));
            $list = isset($decoded['questions']) && is_array($decoded['questions']) ? $decoded['questions'] : $decoded;

            return $this->groupQuestionsFromJsonOrAssocList($list, $topModule, $topTitle, $topPass);
        }

        if ($ext === 'xlsx') {
            $sheets = $this->readXlsxSheets($filePath);
            $groups = [];
            foreach ($sheets as $sheet) {
                $grid = $sheet['rows'];
                if (count($grid) < 2) {
                    continue;
                }
                $sheetMod = $fallbackModule;
                $sheetQuizTitle = $fallbackQuizTitle;
                $sheetName = trim((string) $sheet['name']);
                if ($sheetName !== '' && ! preg_match('/^(?:sheet|worksheet|quiz_template)\s*\d*$/i', $sheetName)) {
                    [$inferredSheetMod, $inferredSheetTitle] = $this->inferModuleAndQuizFromLabel($sheetName);
                    if ($inferredSheetMod !== null) {
                        $sheetMod = $inferredSheetMod;
                    }
                    if ($inferredSheetTitle !== '') {
                        $sheetQuizTitle = $inferredSheetTitle;
                    }
                }

                $assocRows = $this->gridToAssocRows($grid);
                foreach ($this->groupAssocQuestionRows($assocRows, $sheetMod, $sheetQuizTitle) as $g) {
                    $groups[] = $g;
                }
            }

            if (empty($groups)) {
                throw new InvalidArgumentException('Excel sheet must include a header row and at least one valid question row.');
            }

            return $groups;
        }

        if ($ext === 'csv' || $ext === 'txt') {
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($filePath)) ?? '';
            $grid = array_values(array_filter(array_map('str_getcsv', preg_split('/\r\n|\r|\n/', trim($raw)) ?: []), fn ($r) => ! empty(array_filter($r))));
            if (count($grid) < 2) {
                throw new InvalidArgumentException('CSV file must include a header row and at least one question row.');
            }
            $assocRows = $this->gridToAssocRows($grid);

            return $this->groupAssocQuestionRows($assocRows, $fallbackModule, $fallbackQuizTitle);
        }

        throw new InvalidArgumentException('Unsupported quiz file format. Upload a .csv, .xlsx, or .json file.');
    }

    /**
     * Parse quiz questions directly from a CSV, Excel (.xlsx), or JSON file for the Interactive Quiz Builder.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseQuizQuestionsFromFile(string $filePath, string $originalFilename): array
    {
        $groups = $this->parseQuizGroupsFromFile($filePath, $originalFilename);
        $flat = [];
        foreach ($groups as $group) {
            foreach ($group['questions'] as $q) {
                $flat[] = $q;
            }
        }

        return $flat;
    }

    /**
     * Generate a downloadable starter Quiz Template in CSV, XLSX (Excel), or JSON format
     * including `module` and `quiz_title` columns for automatic routing.
     */
    public function downloadQuizTemplate(string $format): \Symfony\Component\HttpFoundation\StreamedResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $headers = ['module', 'quiz_title', 'type', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'answer', 'sample_answer', 'explanation'];
        $sampleRows = [
            ['Module 1: Getting Started', 'Module 1 Knowledge Check', 'mcq', 'Which keyboard shortcut saves a document immediately?', 'Ctrl + P', 'Ctrl + S', 'Ctrl + Z', 'Ctrl + X', 'B', '', 'Ctrl + S saves changes immediately.'],
            ['Module 1: Getting Started', 'Module 1 Knowledge Check', 'tf', 'Cloud storage allows files to be accessed across multiple devices.', 'True', 'False', '', '', 'A', '', 'Cloud storage syncs files across devices.'],
            ['Module 1: Getting Started', 'Module 1 Knowledge Check', 'short', 'What does PDF stand for?', '', '', '', '', '', 'Portable Document Format', 'PDF stands for Portable Document Format.'],
        ];

        $fmt = strtolower(trim($format));

        if ($fmt === 'json') {
            $jsonPayload = [
                'module' => 'Module 1: Getting Started',
                'quiz_title' => 'Module 1 Knowledge Check',
                'pass_percentage' => 70,
                'questions' => [
                    [
                        'type' => 'mcq',
                        'question' => 'Which keyboard shortcut saves a document immediately?',
                        'options' => ['Ctrl + P', 'Ctrl + S', 'Ctrl + Z', 'Ctrl + X'],
                        'correct_index' => 1,
                        'sample_answer' => '',
                        'explanation' => 'Ctrl + S saves changes immediately.',
                    ],
                    [
                        'type' => 'tf',
                        'question' => 'Cloud storage allows files to be accessed across multiple devices.',
                        'options' => ['True', 'False'],
                        'correct_index' => 0,
                        'sample_answer' => '',
                        'explanation' => 'Cloud storage syncs files across devices.',
                    ],
                    [
                        'type' => 'short',
                        'question' => 'What does PDF stand for?',
                        'options' => [],
                        'correct_index' => 0,
                        'sample_answer' => 'Portable Document Format',
                        'explanation' => 'PDF stands for Portable Document Format.',
                    ],
                ],
            ];

            return response()->streamDownload(function () use ($jsonPayload): void {
                echo json_encode($jsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }, 'thinkerhub-quiz-template.json', ['Content-Type' => 'application/json; charset=UTF-8']);
        }

        if ($fmt === 'xlsx') {
            $tempPath = tempnam(sys_get_temp_dir(), 'thub_quiz_tpl_') . '.xlsx';
            $writer = new \OpenSpout\Writer\XLSX\Writer;
            $writer->openToFile($tempPath);
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues($headers));
            foreach ($sampleRows as $row) {
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues($row));
            }
            $writer->close();

            return response()->download($tempPath, 'thinkerhub-quiz-template.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        return response()->streamDownload(function () use ($headers, $sampleRows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($sampleRows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'thinkerhub-quiz-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $assocRows
     * @return array<int, array<string, mixed>>
     */
    private function extractQuestionsFromAssocRows(array $assocRows): array
    {
        $questions = [];
        foreach ($assocRows as $assoc) {
            $qText = trim((string) ($assoc['question'] ?? $assoc['question_text'] ?? ''));
            if ($qText === '') {
                continue;
            }

            $qType = strtolower(trim((string) ($assoc['type'] ?? 'mcq')));
            if (! in_array($qType, ['mcq', 'tf', 'short'], true)) {
                $qType = 'mcq';
            }

            $opts = array_values(array_filter([
                trim((string) ($assoc['option_a'] ?? $assoc['a'] ?? '')),
                trim((string) ($assoc['option_b'] ?? $assoc['b'] ?? '')),
                trim((string) ($assoc['option_c'] ?? $assoc['c'] ?? '')),
                trim((string) ($assoc['option_d'] ?? $assoc['d'] ?? '')),
            ], fn ($v) => $v !== ''));

            if ($qType === 'tf' && empty($opts)) {
                $opts = ['True', 'False'];
            } elseif ($qType === 'mcq' && empty($opts)) {
                $opts = ['True', 'False'];
            }

            $ansRaw = strtoupper(trim((string) ($assoc['answer'] ?? $assoc['correct'] ?? 'A')));
            $correctIdx = match ($ansRaw) {
                'B', '2', 'FALSE' => 1,
                'C', '3' => 2,
                'D', '4' => 3,
                default => 0,
            };

            $questions[] = [
                'type' => $qType,
                'question' => $qText,
                'options' => $qType === 'short' ? [] : $opts,
                'correct_index' => $qType === 'short' ? 0 : min($correctIdx, max(0, count($opts) - 1)),
                'sample_answer' => trim((string) ($assoc['sample_answer'] ?? ($qType === 'short' ? ($assoc['answer'] ?? '') : ''))),
                'explanation' => trim((string) ($assoc['explanation'] ?? '')),
            ];
        }

        if (empty($questions)) {
            throw new InvalidArgumentException('No valid question rows were found in the uploaded file.');
        }

        return $questions;
    }

    private function cleanNullableString(mixed $val): ?string
    {
        if (! is_scalar($val)) {
            return null;
        }
        $trimmed = trim((string) $val);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @return array{0: ?string, 1: string}
     */
    private function inferModuleAndQuizFromFilename(string $originalFilename): array
    {
        $stem = trim((string) pathinfo($originalFilename, PATHINFO_FILENAME));

        return $this->inferModuleAndQuizFromLabel($stem);
    }

    /**
     * Smartly extract [Target Module, Quiz Title] from a filename or Excel sheet tab label.
     *
     * @return array{0: ?string, 1: string}
     */
    private function inferModuleAndQuizFromLabel(string $rawLabel): array
    {
        $normalized = str_replace('__', ' - ', trim($rawLabel));
        if ($normalized === '' || strtolower($normalized) === 'thinkerhub-quiz-template') {
            return [null, 'Module Knowledge Check'];
        }

        // Pattern 1: "Module 2 - Excel Formulas Quiz" or "Module 2: Reports — Weekly Quiz"
        if (preg_match('/^((?:module|mod|unit|week|section)\s*\d+(?:\s*:\s*[^—\-]+)?)\s*(?:—|--|\s-\s)\s*(.+)$/i', $normalized, $m)) {
            $modPart = trim(str_replace('_', ' ', $m[1]));
            $titlePart = trim(str_replace(['_', '-'], ' ', $m[2]));

            return [
                $modPart !== '' ? $modPart : null,
                $titlePart !== '' ? Str::title($titlePart) : 'Module Knowledge Check',
            ];
        }

        // Pattern 2: Filename mentions module/unit/week number e.g. "module_2_quiz" or "week-one-check"
        $wordMap = [
            'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5,
            'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10,
        ];
        $inferredMod = null;
        if (preg_match('/\b(?:module|mod|unit|week|section)[\s_-]*(\d+|one|two|three|four|five|six|seven|eight|nine|ten)\b/i', $normalized, $m)) {
            $token = strtolower($m[1]);
            $num = is_numeric($token) ? (int) $token : ($wordMap[$token] ?? null);
            if ($num !== null && $num > 0) {
                $inferredMod = 'Module ' . $num;
            }
        }

        $headline = Str::headline($normalized);

        return [$inferredMod, $headline !== '' ? $headline : 'Module Knowledge Check'];
    }

    /**
     * @param  array<int, array<int, string>>  $grid
     * @return array<int, array<string, string>>
     */
    private function gridToAssocRows(array $grid): array
    {
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($grid) ?: []);
        $assocRows = [];
        foreach ($grid as $r) {
            $assoc = [];
            foreach ($headers as $i => $h) {
                if ($h !== '') {
                    $assoc[$h] = trim((string) ($r[$i] ?? ''));
                }
            }
            $assocRows[] = $assoc;
        }

        return $assocRows;
    }

    /**
     * @param  array<int, mixed>  $list
     * @return array<int, array<string, mixed>>
     */
    private function parseJsonQuestionList(array $list): array
    {
        if (! empty($list) && isset($list[0]) && is_array($list[0]) && ! isset($list[0]['options']) && (isset($list[0]['option_a']) || isset($list[0]['a']) || isset($list[0]['answer']))) {
            return $this->extractQuestionsFromAssocRows($list);
        }

        return $this->normalizeQuestionsArray($list);
    }

    /**
     * @param  array<int, mixed>  $list
     * @return array<int, array{module: ?string, quiz_title: string, pass_percentage: int, questions: array<int, array<string, mixed>>}>
     */
    private function groupQuestionsFromJsonOrAssocList(array $list, ?string $defaultModule, string $defaultQuizTitle, int $defaultPass = 70): array
    {
        $buckets = [];
        $carryMod = $defaultModule;
        $carryTitle = $defaultQuizTitle;

        foreach ($list as $item) {
            if (! is_array($item)) {
                continue;
            }
            $rowMod = $this->cleanNullableString($item['module'] ?? $item['target_module'] ?? $item['module_title'] ?? $item['section'] ?? null);
            $rowTitle = $this->cleanNullableString($item['quiz_title'] ?? $item['quiz'] ?? $item['assessment'] ?? null);

            if ($rowMod !== null) {
                $carryMod = $rowMod;
            }
            if ($rowTitle !== null) {
                $carryTitle = $rowTitle;
            }

            $key = strtolower(($carryMod ?? '') . '||' . $carryTitle);
            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'module' => $carryMod,
                    'quiz_title' => $carryTitle,
                    'pass_percentage' => max(1, min(100, (int) ($item['pass_percentage'] ?? $defaultPass))),
                    'raw_items' => [],
                ];
            }
            $buckets[$key]['raw_items'][] = $item;
        }

        $groups = [];
        foreach ($buckets as $b) {
            $qs = $this->parseJsonQuestionList($b['raw_items']);
            if (! empty($qs)) {
                $groups[] = [
                    'module' => $b['module'],
                    'quiz_title' => $b['quiz_title'],
                    'pass_percentage' => $b['pass_percentage'],
                    'questions' => $qs,
                ];
            }
        }

        if (empty($groups)) {
            throw new InvalidArgumentException('No valid question rows were found in the uploaded file.');
        }

        return $groups;
    }

    /**
     * @param  array<int, array<string, string>>  $assocRows
     * @return array<int, array{module: ?string, quiz_title: string, pass_percentage: int, questions: array<int, array<string, mixed>>}>
     */
    private function groupAssocQuestionRows(array $assocRows, ?string $defaultModule, string $defaultQuizTitle, int $defaultPass = 70): array
    {
        $buckets = [];
        $carryMod = $defaultModule;
        $carryTitle = $defaultQuizTitle;

        foreach ($assocRows as $assoc) {
            $qText = trim((string) ($assoc['question'] ?? $assoc['question_text'] ?? ''));
            if ($qText === '') {
                continue;
            }

            $rowMod = $this->cleanNullableString($assoc['module'] ?? $assoc['target_module'] ?? $assoc['module_title'] ?? $assoc['section'] ?? null);
            $rowTitle = $this->cleanNullableString($assoc['quiz_title'] ?? $assoc['quiz'] ?? $assoc['title'] ?? $assoc['assessment'] ?? null);

            if ($rowMod !== null) {
                $carryMod = $rowMod;
            }
            if ($rowTitle !== null) {
                $carryTitle = $rowTitle;
            }

            $key = strtolower(($carryMod ?? '') . '||' . $carryTitle);
            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'module' => $carryMod,
                    'quiz_title' => $carryTitle,
                    'pass_percentage' => max(1, min(100, (int) ($assoc['pass_percentage'] ?? $defaultPass))),
                    'rows' => [],
                ];
            }
            $buckets[$key]['rows'][] = $assoc;
        }

        $groups = [];
        foreach ($buckets as $b) {
            $qs = $this->extractQuestionsFromAssocRows($b['rows']);
            if (! empty($qs)) {
                $groups[] = [
                    'module' => $b['module'],
                    'quiz_title' => $b['quiz_title'],
                    'pass_percentage' => $b['pass_percentage'],
                    'questions' => $qs,
                ];
            }
        }

        if (empty($groups)) {
            throw new InvalidArgumentException('No valid question rows were found in the uploaded file.');
        }

        return $groups;
    }

    /**
     * Read all non-empty sheets from an Excel (.xlsx) workbook using OpenSpout.
     *
     * @return array<int, array{name: string, rows: array<int, array<int, string>>}>
     */
    private function readXlsxSheets(string $xlsxPath): array
    {
        $reader = new \OpenSpout\Reader\XLSX\Reader;
        $reader->open($xlsxPath);
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $vals = array_map(fn ($cell) => trim((string) $cell->getValue()), $row->getCells());
                if (! empty(array_filter($vals, fn ($v) => $v !== ''))) {
                    $rows[] = $vals;
                }
            }
            if (! empty($rows)) {
                $sheets[] = [
                    'name' => method_exists($sheet, 'getName') ? (string) $sheet->getName() : '',
                    'rows' => $rows,
                ];
            }
        }
        $reader->close();

        return $sheets;
    }

    /**
     * Read rows from the first non-empty sheet of an Excel (.xlsx) workbook.
     *
     * @return array<int, array<int, string>>
     */
    private function readXlsxRows(string $xlsxPath): array
    {
        $sheets = $this->readXlsxSheets($xlsxPath);

        return $sheets[0]['rows'] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    private function parseXlsxFile(string $xlsxPath, string $filename): array
    {
        $grid = $this->readXlsxRows($xlsxPath);
        if (count($grid) < 2) {
            throw new InvalidArgumentException('Excel sheet must include a header row and at least one data row.');
        }
        $csvBuffer = fopen('php://temp', 'r+');
        foreach ($grid as $r) {
            fputcsv($csvBuffer, $r);
        }
        rewind($csvBuffer);
        $csvText = (string) stream_get_contents($csvBuffer);
        fclose($csvBuffer);

        return $this->parseCsvContent($csvText, $filename);
    }

    /**
     * Extract headings and paragraphs from a Microsoft Word (.docx) file with zero external dependencies.
     *
     * @return array<string, mixed>
     */
    private function parseDocxFile(string $docxPath, string $filename): array
    {
        $zip = new ZipArchive;
        if ($zip->open($docxPath) !== true) {
            throw new InvalidArgumentException('Unable to open .docx document.');
        }

        $xmlString = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! is_string($xmlString) || $xmlString === '') {
            throw new InvalidArgumentException('Invalid .docx document: word/document.xml missing.');
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        $loaded = $dom->loadXML(ltrim($xmlString));
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            throw new InvalidArgumentException('Could not parse .docx XML content.');
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $paragraphs = $xpath->query('//w:body/w:p');

        $mdLines = ['# ' . str_replace(['_', '-'], ' ', pathinfo($filename, PATHINFO_FILENAME))];

        if ($paragraphs) {
            foreach ($paragraphs as $p) {
                $styleNodes = $xpath->query('.//w:pPr/w:pStyle/@w:val', $p);
                $style = ($styleNodes && $styleNodes->length > 0) ? strtolower((string) $styleNodes->item(0)?->nodeValue) : '';
                $texts = $xpath->query('.//w:t', $p);
                $parts = [];
                if ($texts) {
                    foreach ($texts as $t) {
                        $parts[] = (string) $t->nodeValue;
                    }
                }
                $line = trim(implode('', $parts));

                if ($line === '') {
                    continue;
                }

                if (str_contains($style, 'heading1') || $style === 'title') {
                    $mdLines[] = '## ' . $line;
                } elseif (str_contains($style, 'heading2') || str_contains($style, 'heading3')) {
                    $mdLines[] = '### ' . $line;
                } else {
                    $mdLines[] = $line;
                }
            }
        }

        return $this->parseMarkdownOrText(implode("\n\n", $mdLines), $filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function parseHtmlContent(string $html, string $filename): array
    {
        $body = $html;
        if (preg_match('/<body[^>]*>([\s\S]*?)<\/body>/i', $html, $m)) {
            $body = trim($m[1]);
        }

        $title = str_replace(['_', '-'], ' ', pathinfo($filename, PATHINFO_FILENAME));
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $tm)) {
            $title = trim(strip_tags($tm[1])) ?: $title;
        }

        return [
            'title' => $title,
            'modules' => [[
                'title' => 'Module 1: Imported Content',
                'items' => [[
                    'type' => 'lesson',
                    'title' => $title,
                    'body' => $body,
                    'video_url' => '',
                    'takeaway' => '',
                    'questions' => [],
                    'checklist' => [],
                ]],
            ]],
        ];
    }

    /**
     * Remix an existing ZIP of HTML/Markdown/SCORM files into editable studio modules.
     *
     * @return array<string, mixed>
     */
    private function parseZipArchive(string $zipPath, string $filename): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new InvalidArgumentException('Unable to open uploaded ZIP archive.');
        }

        $items = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, ['html', 'htm', 'md'], true) && strtolower(basename($name)) !== 'index.html') {
                $raw = (string) $zip->getFromIndex($i);
                $stepTitle = str_replace(['_', '-'], ' ', pathinfo($name, PATHINFO_FILENAME));
                if ($ext === 'md') {
                    $body = $this->markdownToHtml($raw);
                } else {
                    if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $raw, $tm)) {
                        $stepTitle = trim(strip_tags($tm[1])) ?: $stepTitle;
                    }
                    $body = preg_match('/<body[^>]*>([\s\S]*?)<\/body>/i', $raw, $bm) ? trim($bm[1]) : $raw;
                }
                $items[] = [
                    'type' => 'lesson',
                    'title' => ucfirst($stepTitle),
                    'body' => $body,
                    'video_url' => '',
                    'takeaway' => '',
                    'questions' => [],
                    'checklist' => [],
                ];
            }
        }
        $zip->close();

        if (empty($items)) {
            throw new InvalidArgumentException('No HTML or Markdown lesson files were found inside the ZIP.');
        }

        return [
            'title' => str_replace(['_', '-'], ' ', pathinfo($filename, PATHINFO_FILENAME)),
            'modules' => [[
                'title' => 'Module 1: Imported Archive Lessons',
                'items' => $items,
            ]],
        ];
    }

    private function markdownToHtml(string $md): string
    {
        if (str_contains($md, '<p>') || str_contains($md, '<div') || str_contains($md, '<h2')) {
            return $md;
        }

        return Str::markdown($md, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * Render a full-width, interactive HTML5 SCO page for Lesson, Quiz, Assignment/Lab, or Flashcards.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $tabsMeta
     */
    private function renderScoHtml(
        string $scoId,
        string $courseTitle,
        string $sectionTitle,
        array $item,
        ?string $bundledMediaPath = null,
        array $tabsMeta = [],
    ): string {
        $type = (string) ($item['type'] ?? 'lesson');
        $title = e((string) ($item['title'] ?? 'Lesson'));
        $secEsc = e($sectionTitle);
        $courseEsc = e($courseTitle);

        $mediaBlock = $this->renderMediaEmbedHtml($item, $bundledMediaPath);
        $theaterBlock = '';
        $hasVideoTheater = $type === 'lesson' && $mediaBlock !== '' && (str_contains($mediaBlock, '<video') || str_contains($mediaBlock, '<iframe'));
        $cardMediaBlock = $hasVideoTheater ? '' : $mediaBlock;
        if ($hasVideoTheater) {
            $theaterBlock = "<section class=\"video-theater\">\n  {$mediaBlock}\n</section>\n";
        }
        $notesPrompt = trim((string) ($tabsMeta['notes']['prompts'] ?? ''));
        $notesCallout = $notesPrompt !== ''
            ? '<div class="callout"><div class="callout-title">Guided Study Note Prompt</div><p>' . nl2br(e($notesPrompt)) . '</p></div>'
            : '';

        if ($type === 'quiz') {
            $questions = $this->normalizeQuestionsArray(is_array($item['questions'] ?? null) ? $item['questions'] : []);
            $passPct = max(1, min(100, (int) ($item['pass_percentage'] ?? 70)));
            $timeLimit = max(0, (int) ($item['time_limit_minutes'] ?? 0));
            $quizJson = json_encode([
                'pass_percentage' => $passPct,
                'time_limit_minutes' => $timeLimit,
                'questions' => $questions,
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

            $inner = <<<HTML
<div class="sco-card">
  <div class="sco-eyebrow">{$secEsc} &middot; Interactive Quiz</div>
  <h1 class="sco-title">{$title}</h1>
  <div class="quiz-meta-bar">
    <span><strong>Questions:</strong> <span id="q-count">0</span></span>
    <span><strong>Pass Score:</strong> {$passPct}%</span>
    <span id="q-timer-wrap" style="display:none;"><strong>Time Remaining:</strong> <span id="q-timer">--:--</span></span>
  </div>
  <div id="quiz-score-banner" class="score-banner"></div>
  <div id="quiz-questions-root"></div>
  <div class="sco-footer">
    <span class="sco-hint">Answer every question and submit to record your score in the LMS.</span>
    <div style="display:flex;gap:10px;">
      <button type="button" id="btn-retry-quiz" class="btn btn-outline" style="display:none;" onclick="window.StudioQuiz.reset()">Retake Quiz</button>
      <button type="button" id="btn-submit-quiz" class="btn btn-primary" onclick="window.StudioQuiz.submit()">Submit Quiz &rarr;</button>
    </div>
  </div>
</div>
<script>window.STUDIO_QUIZ_DATA = {$quizJson};</script>
HTML;
        } elseif ($type === 'assignment') {
            $bodyHtml = (string) ($item['body'] ?? '');
            if ($bodyHtml !== '' && $bodyHtml === strip_tags($bodyHtml)) {
                $bodyHtml = $this->markdownToHtml($bodyHtml);
            }
            $checks = array_values(array_filter(array_map('trim', is_array($item['checklist'] ?? null) ? $item['checklist'] : [])));
            if (empty($checks)) {
                $checks = ['Completed all practical steps and verified my output'];
            }
            $checkHtml = '';
            foreach ($checks as $cIdx => $cText) {
                $cEsc = e($cText);
                $checkHtml .= "<label class=\"chk-row\"><input type=\"checkbox\" class=\"studio-chk\" data-idx=\"{$cIdx}\"> <span>{$cEsc}</span></label>";
            }

            $inner = <<<HTML
<div class="sco-card">
  <div class="sco-eyebrow">{$secEsc} &middot; Practical Lab &amp; Deliverable</div>
  <h1 class="sco-title">{$title}</h1>
  {$mediaBlock}
  <div class="sco-prose">{$bodyHtml}</div>
  <h3>Deliverable Verification Checklist</h3>
  <div class="chk-list">{$checkHtml}</div>
  <div style="margin-top:16px;">
    <label style="display:block;font-weight:700;font-size:0.86rem;margin-bottom:6px;">Reflection / Submission Notes (saved automatically)</label>
    <textarea id="studio-lab-notes" class="studio-textarea" rows="3" placeholder="Summarize your solution, link, or key observations..."></textarea>
  </div>
  <div id="lab-msg" class="score-banner"></div>
  <div class="sco-footer">
    <span class="sco-hint">Tick all checklist items above to unlock completion.</span>
    <button type="button" class="btn btn-primary" onclick="window.StudioRuntime.completeChecklist()">Mark Lab Complete &amp; Continue &rarr;</button>
  </div>
</div>
HTML;
        } elseif ($type === 'flashcards') {
            $cards = is_array($item['cards'] ?? null) ? array_values($item['cards']) : [];
            $cardsJson = json_encode($cards, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

            $inner = <<<HTML
<div class="sco-card">
  <div class="sco-eyebrow">{$secEsc} &middot; Active Recall Flashcards</div>
  <h1 class="sco-title">{$title}</h1>
  <p class="sco-hint">Click the card to flip between prompt and explanation. Review all cards to complete.</p>
  <div id="flashcard-stage" class="flashcard-box" onclick="window.StudioCards.flip()"></div>
  <div class="sco-footer">
    <div style="display:flex;gap:8px;align-items:center;">
      <button type="button" class="btn btn-outline" onclick="window.StudioCards.move(-1)">&larr; Prev Card</button>
      <span id="fc-counter" style="font-weight:700;font-size:0.88rem;padding:0 8px;">1 / 1</span>
      <button type="button" class="btn btn-outline" onclick="window.StudioCards.move(1)">Next Card &rarr;</button>
    </div>
    <button type="button" class="btn btn-primary" onclick="window.StudioRuntime.markComplete('completed', 100)">Complete Flashcards &amp; Continue &rarr;</button>
  </div>
</div>
<script>window.STUDIO_CARDS_DATA = {$cardsJson};</script>
HTML;
        } else {
            $bodyHtml = (string) ($item['body'] ?? '');
            if ($bodyHtml !== '' && $bodyHtml === strip_tags($bodyHtml)) {
                $bodyHtml = $this->markdownToHtml($bodyHtml);
            }
            $takeaway = trim((string) ($item['takeaway'] ?? ''));
            $takeawayHtml = $takeaway !== ''
                ? '<div class="callout"><div class="callout-title">Key Takeaway</div><p>' . nl2br(e($takeaway)) . '</p></div>'
                : '';

            $inner = <<<HTML
<div class="sco-card">
  <div class="sco-eyebrow">{$secEsc}</div>
  <h1 class="sco-title">{$title}</h1>
  {$cardMediaBlock}
  <div class="sco-prose">{$bodyHtml}</div>
  {$takeawayHtml}
  {$notesCallout}
  <div class="sco-footer">
    <span class="sco-hint">Review the lesson material above, then click Complete to unlock the next step.</span>
    <button type="button" id="btn-complete-lesson" class="btn btn-primary" onclick="window.StudioRuntime.markComplete('completed', 100)">Mark Complete &amp; Continue &rarr;</button>
  </div>
</div>
HTML;
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$title} — {$courseEsc}</title>
  <link rel="stylesheet" href="../assets/studio.css">
</head>
<body data-sco-id="{$scoId}">
  {$theaterBlock}<main class="sco-shell">
    {$inner}
  </main>
  <script src="../assets/runtime.js"></script>
</body>
</html>
HTML;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function renderMediaEmbedHtml(array $item, ?string $bundledMediaPath): string
    {
        $blocks = [];
        $videoUrl = trim((string) ($item['video_url'] ?? ''));

        if ($videoUrl !== '') {
            $parsed = \App\Support\VideoEmbedParser::parse($videoUrl);
            if (! empty($parsed['embed_url']) && empty($parsed['is_direct_file'])) {
                $src = e($parsed['embed_url']);
                $blocks[] = "<div class=\"media-frame\"><iframe src=\"{$src}\" allowfullscreen allow=\"autoplay; fullscreen\"></iframe></div>";
            } else {
                $src = e($videoUrl);
                $blocks[] = "<div class=\"media-frame\"><video controls playsinline src=\"{$src}\"></video></div>";
            }
        }

        if ($bundledMediaPath) {
            $ext = strtolower(pathinfo($bundledMediaPath, PATHINFO_EXTENSION));
            $safeSrc = e($bundledMediaPath);
            if (in_array($ext, ['mp4', 'webm', 'ogg'], true)) {
                $blocks[] = "<div class=\"media-frame\"><video controls playsinline src=\"{$safeSrc}\"></video></div>";
            } elseif (in_array($ext, ['mp3', 'wav', 'm4a'], true)) {
                $blocks[] = "<div class=\"audio-box\"><audio controls src=\"{$safeSrc}\" style=\"width:100%;\"></audio></div>";
            } elseif ($ext === 'pdf') {
                $blocks[] = "<div class=\"pdf-box\"><iframe src=\"{$safeSrc}\" style=\"width:100%;height:520px;border:0;\"></iframe><p style=\"margin:8px 0 0;font-size:0.84rem;\"><a href=\"{$safeSrc}\" target=\"_blank\" download>Download PDF Resource</a></p></div>";
            } elseif (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'], true)) {
                $blocks[] = "<div class=\"img-box\"><img src=\"{$safeSrc}\" alt=\"Lesson visual\" style=\"max-width:100%;height:auto;border-radius:10px;\"></div>";
            } else {
                $blocks[] = "<div class=\"callout\"><div class=\"callout-title\">Attached Resource</div><p><a href=\"{$safeSrc}\" download>Download Attached File</a></p></div>";
            }
        }

        return implode("\n", $blocks);
    }

    /**
     * @param  array<int, array<string, mixed>>  $manifestSections
     * @param  array<int, string>  $bundledMediaFiles
     */
    private function buildImsManifestXml(string $code, string $title, array $manifestSections, array $bundledMediaFiles, bool $is2004): string
    {
        $idSafe = preg_replace('/[^A-Za-z0-9_-]/', '_', $code) ?: 'THINKERHUB_COURSE';
        $titleEsc = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $schemaVer = $is2004 ? '2004 3rd Edition' : '1.2';
        $adlNs = $is2004 ? 'http://www.adlnet.org/xsd/adlcp_v1p3' : 'http://www.adlnet.org/xsd/adlcp_rootv1p2';
        $scormTypeAttr = $is2004 ? 'adlcp:scormType="sco"' : 'adlcp:scormtype="sco"';

        $itemsXml = '';
        $resourcesXml = '';

        foreach ($manifestSections as $sec) {
            $secId = htmlspecialchars((string) $sec['id'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $secTitle = htmlspecialchars((string) $sec['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $itemsXml .= "      <item identifier=\"{$secId}\" isvisible=\"true\">\n        <title>{$secTitle}</title>\n";

            foreach ($sec['scos'] as $sco) {
                $scoId = htmlspecialchars((string) $sco['sco_id'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $resId = htmlspecialchars((string) $sco['res_id'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $scoTitle = htmlspecialchars((string) $sco['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $href = htmlspecialchars((string) $sco['href'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $mastery = ! $is2004 && $sco['type'] === 'quiz'
                    ? "\n          <adlcp:masteryscore>" . (int) $sco['pass_percentage'] . "</adlcp:masteryscore>"
                    : '';

                $itemsXml .= "        <item identifier=\"{$scoId}\" identifierref=\"{$resId}\" isvisible=\"true\">\n          <title>{$scoTitle}</title>{$mastery}\n        </item>\n";
                $resourcesXml .= "    <resource identifier=\"{$resId}\" type=\"webcontent\" {$scormTypeAttr} href=\"{$href}\">\n      <file href=\"{$href}\"/>\n      <file href=\"assets/studio.css\"/>\n      <file href=\"assets/runtime.js\"/>\n    </resource>\n";
            }

            $itemsXml .= "      </item>\n";
        }

        $extraAssets = '';
        foreach ($bundledMediaFiles as $mf) {
            $mfEsc = htmlspecialchars($mf, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $extraAssets .= "      <file href=\"{$mfEsc}\"/>\n";
        }
        if ($extraAssets !== '') {
            $resourcesXml .= "    <resource identifier=\"RES_SHARED_MEDIA\" type=\"webcontent\" href=\"index.html\">\n{$extraAssets}    </resource>\n";
        }

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<manifest identifier="{$idSafe}" version="1.0"
  xmlns="http://www.imsproject.org/xsd/imscp_rootv1p1p2"
  xmlns:adlcp="{$adlNs}">
  <metadata>
    <schema>ADL SCORM</schema>
    <schemaversion>{$schemaVer}</schemaversion>
  </metadata>
  <organizations default="ORG_MAIN">
    <organization identifier="ORG_MAIN">
      <title>{$titleEsc}</title>
{$itemsXml}    </organization>
  </organizations>
  <resources>
{$resourcesXml}  </resources>
</manifest>
XML;
    }

    /**
     * @param  array<int, array<string, mixed>>  $flatScos
     */
    private function buildTinCanXml(string $code, string $title, array $flatScos): string
    {
        $titleEsc = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $firstHref = htmlspecialchars((string) ($flatScos[0]['href'] ?? 'index.html'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $actId = 'https://thinkerhub.online/xapi/courses/' . strtolower(preg_replace('/[^A-Za-z0-9_-]/', '-', $code) ?: 'course');

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<tincan xmlns="http://projecttincan.com/tincan.xsd">
  <activities>
    <activity id="{$actId}" type="http://adlnet.gov/expapi/activities/course">
      <name>{$titleEsc}</name>
      <description lang="en-US">{$titleEsc}</description>
      <launch lang="en-US">{$firstHref}</launch>
    </activity>
  </activities>
</tincan>
XML;
    }

    /**
     * @param  array<int, array<string, mixed>>  $flatScos
     */
    private function renderStandaloneIndexHtml(string $courseTitle, array $flatScos): string
    {
        $firstHref = e((string) ($flatScos[0]['href'] ?? 'scos/sco_01.html'));
        $titleEsc = e($courseTitle);

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="refresh" content="0; url={$firstHref}">
  <title>{$titleEsc}</title>
</head>
<body>
  <p>Loading <a href="{$firstHref}">{$titleEsc}</a>...</p>
</body>
</html>
HTML;
    }

    private function buildStudioCss(): string
    {
        return <<<'CSS'
:root {
  --primary: #0A2D27;
  --teal: #0D9488;
  --gold: #F59E0B;
  --bg: #FFFFFF;
  --surface: #FFFFFF;
  --text: #0F172A;
  --muted: #64748B;
  --border: #E2E8F0;
}
* { box-sizing: border-box; }
html, body {
  margin: 0; padding: 0; width: 100%; min-height: 100%;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
  background: var(--bg); color: var(--text); line-height: 1.7; -webkit-font-smoothing: antialiased;
}
.sco-shell { width: 100%; max-width: 100%; padding: 28px 36px 56px; }
.sco-card { width: 100%; max-width: 960px; margin: 0 auto; }
.sco-eyebrow {
  display: inline-block; font-size: 0.74rem; font-weight: 700; text-transform: uppercase;
  letter-spacing: 0.08em; color: var(--teal); background: #F0FDFA; padding: 4px 10px;
  border-radius: 999px; margin-bottom: 10px;
}
.sco-title { font-size: 1.75rem; font-weight: 800; color: var(--primary); margin: 0 0 20px; line-height: 1.25; }
.sco-prose { font-size: 1rem; color: #334155; }
.sco-prose h2, .sco-prose h3 { color: var(--primary); margin-top: 24px; }
.sco-prose code { background: #F1F5F9; padding: 2px 6px; border-radius: 4px; font-size: 0.9em; color: var(--primary); }
.sco-prose pre { background: #0F172A; color: #F8FAFC; padding: 16px; border-radius: 10px; overflow-x: auto; }
.video-theater { width: 100%; background: #000; }
.video-theater .media-frame { border-radius: 0; margin: 0 auto; max-width: 1120px; max-height: 76vh; }
.media-frame { position: relative; width: 100%; aspect-ratio: 16 / 9; background: #000; border-radius: 12px; overflow: hidden; margin-bottom: 22px; }
.media-frame iframe, .media-frame video { width: 100%; height: 100%; border: 0; }
video:fullscreen { width: 100vw; height: 100vh; background: #000; object-fit: contain; }
.audio-box, .pdf-box, .img-box { margin-bottom: 22px; }
.callout { background: #F0FDFA; border-left: 4px solid var(--teal); padding: 14px 18px; border-radius: 0 10px 10px 0; margin: 20px 0; }
.callout-title { font-size: 0.76rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--primary); margin-bottom: 4px; }
.callout p { margin: 0; font-size: 0.94rem; color: #1E293B; }
.sco-footer {
  display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;
  margin-top: 32px; padding: 18px 22px; background: #F8FAFC; border: 1px solid var(--border); border-radius: 12px;
}
.sco-hint { font-size: 0.85rem; color: var(--muted); }
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 6px;
  padding: 11px 22px; border-radius: 8px; font-weight: 700; font-size: 0.88rem;
  cursor: pointer; border: none; transition: all 0.15s ease;
}
.btn-primary { background: var(--primary); color: #fff; }
.btn-primary:hover { background: #134E4A; }
.btn-outline { background: #fff; color: var(--primary); border: 1.5px solid #CBD5E1; }
.btn-outline:hover { border-color: var(--teal); color: var(--teal); }
.quiz-meta-bar {
  display: flex; flex-wrap: wrap; gap: 18px; background: #F8FAFC; border: 1px solid var(--border);
  padding: 12px 18px; border-radius: 10px; font-size: 0.88rem; margin-bottom: 20px;
}
.q-card { border: 1px solid var(--border); border-radius: 12px; padding: 18px 20px; margin-bottom: 16px; background: #fff; }
.q-card.correct { border-left: 5px solid #16A34A; background: #F0FDF4; }
.q-card.incorrect { border-left: 5px solid #DC2626; background: #FEF2F2; }
.q-title { font-weight: 700; font-size: 1rem; color: var(--primary); margin: 0 0 12px; }
.opt-row {
  display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border: 1px solid var(--border);
  border-radius: 8px; margin-bottom: 8px; cursor: pointer; background: #fff; font-size: 0.93rem;
}
.opt-row:hover { border-color: var(--teal); background: #F0FDFA; }
.q-exp { margin-top: 10px; font-size: 0.86rem; color: #334155; padding: 10px 12px; background: rgba(255,255,255,0.8); border-radius: 8px; display: none; }
.score-banner { display: none; padding: 16px 20px; border-radius: 10px; font-weight: 700; margin-bottom: 18px; }
.score-banner.pass { display: block; background: #DCFCE7; color: #166534; border: 1px solid #86EFAC; }
.score-banner.fail { display: block; background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }
.chk-row { display: flex; align-items: flex-start; gap: 10px; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 8px; cursor: pointer; }
.chk-row input { margin-top: 4px; accent-color: var(--teal); transform: scale(1.15); }
.studio-textarea { width: 100%; padding: 10px 12px; border: 1px solid #CBD5E1; border-radius: 8px; font-family: inherit; font-size: 0.93rem; }
.flashcard-box {
  min-height: 220px; border: 2px solid var(--teal); border-radius: 14px; background: #F0FDFA;
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  padding: 28px; text-align: center; cursor: pointer; font-size: 1.15rem; font-weight: 700; color: var(--primary); margin: 16px 0;
}
@media (max-width: 640px) { .sco-shell { padding: 18px 16px 40px; } .sco-title { font-size: 1.35rem; } }
CSS;
    }

    private function buildUnifiedRuntimeJs(): string
    {
        return <<<'JS'
(function(window) {
  function findWinProp(prop) {
    var win = window;
    for (var i = 0; i < 10; i++) {
      try { if (win[prop]) return win[prop]; } catch (e) {}
      if (!win.parent || win.parent === win) break;
      win = win.parent;
    }
    return null;
  }

  var api12 = findWinProp('API');
  var api2004 = findWinProp('API_1484_11');
  var xapi = findWinProp('thinkerXapi');

  if (api12) { try { api12.LMSInitialize(''); } catch (e) {} }
  if (api2004) { try { api2004.Initialize(''); } catch (e) {} }

  var StudioRuntime = {
    isAlreadyCompleted: function() {
      try {
        var s = api2004 ? api2004.GetValue('cmi.completion_status') : (api12 ? api12.LMSGetValue('cmi.core.lesson_status') : '');
        s = String(s || '').toLowerCase();
        return s === 'completed' || s === 'passed';
      } catch (e) { return false; }
    },
    getSuspend: function() {
      try {
        var raw = api2004 ? api2004.GetValue('cmi.suspend_data') : (api12 ? api12.LMSGetValue('cmi.suspend_data') : '');
        return raw ? JSON.parse(raw) : {};
      } catch (e) { return {}; }
    },
    setSuspend: function(obj) {
      var str = JSON.stringify(obj || {});
      if (api12) { api12.LMSSetValue('cmi.suspend_data', str); api12.LMSCommit(''); }
      if (api2004) { api2004.SetValue('cmi.suspend_data', str); api2004.Commit(''); }
    },
    setProgressFraction: function(cur, tot) {
      if (!tot || tot <= 0) return;
      var frac = Math.min(0.99, Math.max(0, cur / tot));
      var completed = StudioRuntime.isAlreadyCompleted();
      if (api12) {
        api12.LMSSetValue('cmi.core.lesson_location', cur + '/' + tot);
        if (!completed) {
          api12.LMSSetValue('cmi.core.lesson_status', 'incomplete');
        }
        api12.LMSCommit('');
      }
      if (api2004) {
        if (!completed) {
          api2004.SetValue('cmi.progress_measure', String(frac.toFixed(2)));
        }
        api2004.SetValue('cmi.location', cur + '/' + tot);
        api2004.Commit('');
      }
    },
    markComplete: function(status, score) {
      status = status || 'completed';
      var hasScore = typeof score === 'number';
      if (api12) {
        if (hasScore) {
          api12.LMSSetValue('cmi.core.score.min', '0');
          api12.LMSSetValue('cmi.core.score.max', '100');
          api12.LMSSetValue('cmi.core.score.raw', String(Math.round(score)));
        }
        api12.LMSSetValue('cmi.core.lesson_status', status);
        api12.LMSCommit('');
      }
      if (api2004) {
        if (hasScore) {
          api2004.SetValue('cmi.score.raw', String(Math.round(score)));
          api2004.SetValue('cmi.score.scaled', String((score / 100).toFixed(2)));
        }
        api2004.SetValue('cmi.progress_measure', status === 'failed' ? '0.95' : '1.0');
        api2004.SetValue('cmi.completion_status', status === 'failed' ? 'incomplete' : 'completed');
        api2004.SetValue('cmi.success_status', status === 'passed' ? 'passed' : (status === 'failed' ? 'failed' : 'unknown'));
        api2004.Commit('');
      }
      if (xapi && typeof xapi.sendStatement === 'function') {
        xapi.sendStatement({
          verb: { id: status === 'failed' ? 'http://adlnet.gov/expapi/verbs/failed' : 'http://adlnet.gov/expapi/verbs/completed' },
          result: { completion: status !== 'failed', success: status !== 'failed', score: hasScore ? { raw: Math.round(score), min: 0, max: 100 } : undefined }
        });
      }
      var btn = document.getElementById('btn-complete-lesson');
      if (btn && status !== 'failed') { btn.textContent = 'Completed!'; }
    },
    completeChecklist: function() {
      var boxes = document.querySelectorAll('.studio-chk');
      var all = true;
      var states = [];
      boxes.forEach(function(b) { states.push(b.checked); if (!b.checked) all = false; });
      var notes = document.getElementById('studio-lab-notes');
      this.setSuspend({ checks: states, notes: notes ? notes.value : '' });
      var msg = document.getElementById('lab-msg');
      if (!all) {
        if (msg) { msg.className = 'score-banner fail'; msg.textContent = 'Please verify and tick every checklist item before completing this lab.'; }
        return;
      }
      if (msg) { msg.className = 'score-banner pass'; msg.textContent = 'Lab verified and marked complete!'; }
      this.markComplete('completed', 100);
    }
  };

  window.StudioRuntime = StudioRuntime;

  // Hydrate Checklist state & Review Completion UI if present
  window.addEventListener('DOMContentLoaded', function() {
    var lessonBtn = document.getElementById('btn-complete-lesson');
    if (lessonBtn && StudioRuntime.isAlreadyCompleted()) {
      lessonBtn.textContent = 'Completed · Next Lesson \u2192';
      lessonBtn.style.background = '#15803d';
    }

    document.querySelectorAll('video').forEach(function(vid) {
      vid.addEventListener('ended', function() {
        if (!StudioRuntime.isAlreadyCompleted()) {
          StudioRuntime.markComplete('completed', 100);
        }
      });
    });

    var boxes = document.querySelectorAll('.studio-chk');
    var notes = document.getElementById('studio-lab-notes');
    if (boxes.length > 0) {
      var saved = StudioRuntime.getSuspend();
      if (saved.checks) { boxes.forEach(function(b, i) { b.checked = !!saved.checks[i]; }); }
      if (saved.notes && notes) { notes.value = saved.notes; }
      var sync = function() {
        var done = 0; var st = [];
        boxes.forEach(function(b) { st.push(b.checked); if (b.checked) done++; });
        StudioRuntime.setSuspend({ checks: st, notes: notes ? notes.value : '' });
        StudioRuntime.setProgressFraction(done, boxes.length);
      };
      boxes.forEach(function(b) { b.addEventListener('change', sync); });
      if (notes) { notes.addEventListener('input', sync); }
    }

    // Hydrate Quiz Engine if present
    if (window.STUDIO_QUIZ_DATA) {
      var qData = window.STUDIO_QUIZ_DATA;
      var qs = qData.questions || [];
      var root = document.getElementById('quiz-questions-root');
      var cnt = document.getElementById('q-count');
      if (cnt) cnt.textContent = String(qs.length);

      var renderQuiz = function() {
        if (!root) return;
        var html = '';
        qs.forEach(function(q, idx) {
          html += '<div class="q-card" id="qcard-' + idx + '"><p class="q-title">' + (idx + 1) + '. ' + q.question + '</p>';
          if (q.type === 'short') {
            html += '<input type="text" class="studio-textarea q-short" data-q="' + idx + '" placeholder="Type your answer...">';
          } else {
            (q.options || []).forEach(function(opt, oIdx) {
              html += '<label class="opt-row"><input type="radio" name="q_' + idx + '" value="' + oIdx + '" onchange="window.StudioQuiz.onAnswer()"> <span>' + opt + '</span></label>';
            });
          }
          if (q.explanation) {
            html += '<div class="q-exp" id="qexp-' + idx + '"><strong>Explanation:</strong> ' + q.explanation + '</div>';
          }
          html += '</div>';
        });
        root.innerHTML = html;
      };

      renderQuiz();

      window.StudioQuiz = {
        onAnswer: function() {
          var answered = 0;
          qs.forEach(function(_, i) {
            if (document.querySelector('input[name="q_' + i + '"]:checked')) answered++;
          });
          StudioRuntime.setProgressFraction(answered, qs.length);
        },
        submit: function() {
          if (qs.length === 0) { StudioRuntime.markComplete('passed', 100); return; }
          var correct = 0;
          qs.forEach(function(q, idx) {
            var card = document.getElementById('qcard-' + idx);
            var exp = document.getElementById('qexp-' + idx);
            var isRight = false;
            if (q.type === 'short') {
              var inp = document.querySelector('.q-short[data-q="' + idx + '"]');
              var val = (inp ? inp.value : '').trim().toLowerCase();
              var expected = String(q.sample_answer || '').trim().toLowerCase();
              isRight = expected === '' ? val.length > 0 : val.indexOf(expected) !== -1;
            } else {
              var sel = document.querySelector('input[name="q_' + idx + '"]:checked');
              isRight = !!(sel && parseInt(sel.value, 10) === parseInt(q.correct_index || 0, 10));
            }
            if (isRight) correct++;
            if (card) card.className = 'q-card ' + (isRight ? 'correct' : 'incorrect');
            if (exp) exp.style.display = 'block';
          });
          var pct = Math.round((correct / qs.length) * 100);
          var passed = pct >= (qData.pass_percentage || 70);
          var banner = document.getElementById('quiz-score-banner');
          if (banner) {
            banner.className = 'score-banner ' + (passed ? 'pass' : 'fail');
            banner.textContent = (passed ? 'Passed! ' : 'Not passed yet — ') + 'You scored ' + pct + '% (' + correct + '/' + qs.length + ').';
          }
          var retryBtn = document.getElementById('btn-retry-quiz');
          if (retryBtn) retryBtn.style.display = passed ? 'none' : 'inline-flex';
          StudioRuntime.markComplete(passed ? 'passed' : 'failed', pct);
        },
        reset: function() {
          var banner = document.getElementById('quiz-score-banner');
          if (banner) banner.className = 'score-banner';
          renderQuiz();
        }
      };
    }

    // Hydrate Flashcards if present
    if (window.STUDIO_CARDS_DATA) {
      var cards = window.STUDIO_CARDS_DATA.length ? window.STUDIO_CARDS_DATA : [{ front: 'Key Concept', back: 'Definition' }];
      var cIdx = 0; var flipped = false;
      var renderCard = function() {
        var box = document.getElementById('flashcard-stage');
        var ctr = document.getElementById('fc-counter');
        if (box) box.innerHTML = '<div><div style="font-size:0.72rem;text-transform:uppercase;color:#0D9488;margin-bottom:8px;">' + (flipped ? 'Answer / Explanation' : 'Prompt — Click to Flip') + '</div><div>' + (flipped ? cards[cIdx].back : cards[cIdx].front) + '</div></div>';
        if (ctr) ctr.textContent = (cIdx + 1) + ' / ' + cards.length;
        StudioRuntime.setProgressFraction(cIdx + 1, cards.length);
      };
      window.StudioCards = {
        flip: function() { flipped = !flipped; renderCard(); },
        move: function(d) { cIdx = Math.max(0, Math.min(cards.length - 1, cIdx + d)); flipped = false; renderCard(); }
      };
      renderCard();
    }
  });
})(window);
JS;
    }
}
