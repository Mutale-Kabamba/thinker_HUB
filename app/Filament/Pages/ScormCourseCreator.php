<?php

namespace App\Filament\Pages;

use App\Models\Course;
use App\Models\ScormPackage;
use App\Services\ScormCourseBuilderService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ScormCourseCreator extends Page
{
    use WithFileUploads;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|\UnitEnum|null $navigationGroup = 'ACADEMICS & CONTENT';

    protected static ?string $navigationLabel = 'SCORM / xAPI Studio';

    protected static ?string $slug = 'scorm-course-creator';

    protected static ?int $navigationSort = 13;

    protected string $view = 'filament.pages.scorm-course-creator';

    // Step navigation (1: Setup & Smart Import, 2: Curriculum & Media, 3: Interactive Quiz Builder, 4: Classroom Tabs & Publish)
    public int $activeStep = 1;

    // Course Setup
    public string $publishTarget = 'new'; // 'new' or 'existing'
    public string $targetCourseId = '';
    public string $courseTitle = '';
    public string $courseCode = '';
    public string $standard = ScormPackage::STANDARD_SCORM_12;
    public string $deliveryMode = Course::DELIVERY_SELF_PACED;
    public bool $replaceExistingPackages = false;

    // Smart Media Import
    public $importFile = null;
    public string $pastedImportText = '';

    // Per-item media upload staging
    public array $itemMediaUploads = [];

    // Top-level Step 3 Smart Quiz Uploader (.csv, .xlsx, .json)
    public $topQuizImportFile = null;
    public array $detectedQuizPreview = [];

    // Per-quiz question file upload staging (.csv, .xlsx, .json)
    public array $quizImportFiles = [];
    public array $quizImportAppend = [];

    // Modules & SCO Items
    public array $modules = [];

    // Classroom Tabs (Overview, Q&A, Notes, Announcements, Reviews, Learning Tools)
    public array $tabs = [
        'overview' => [
            'course_by' => 'think.er HUB',
            'timeline' => 'Self-paced',
            'about' => '',
            'key_outcome' => '',
            'requirements' => '',
        ],
        'qa' => [],
        'notes' => [
            'prompts' => '',
        ],
        'announcements' => [],
        'reviews' => [
            'prompt' => 'Tell us how this interactive course helped your workflow.',
            'seed_rating' => 0,
            'seed_review' => '',
        ],
        'learning_tools' => [
            'reminder_title' => 'Time to learn!',
            'reminder_time' => '20:00',
            'reminder_frequency' => 'Daily',
            'offline_enabled' => true,
        ],
    ];

    // Published result banner
    public ?string $publishedClassroomUrl = null;
    public ?string $publishedCourseTitle = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->isAdmin() || $user->isProgramAdmin()));
    }

    public function getTitle(): string|Htmlable
    {
        return 'SCORM / xAPI Course Creator Studio';
    }

    public function mount(): void
    {
        $user = auth()->user();
        if ($user && filled($user->name)) {
            $this->tabs['overview']['course_by'] = $user->name;
        }

        if (empty($this->modules)) {
            $this->modules = [
                [
                    'title' => 'Module 1: Getting Started',
                    'items' => [
                        $this->blankItem('lesson', 'Welcome & Core Concepts'),
                    ],
                ],
            ];
        }
    }

    public function loadSampleBlueprint(): void
    {
        $this->courseTitle = 'Practical AI & Workplace Automation';
        $this->courseCode = 'AI-STUDIO-' . rand(100, 999);
        $this->standard = ScormPackage::STANDARD_SCORM_12;
        $this->tabs['overview'] = [
            'course_by' => auth()->user()?->name ?: 'think.er HUB',
            'timeline' => '2 Weeks · Self-Paced',
            'about' => 'Hands-on interactive training covering prompt engineering, spreadsheet automation, and verifiable workplace workflows.',
            'key_outcome' => 'Design and deploy 3 reusable AI productivity workflows with measurable accuracy.',
            'requirements' => 'Basic computer literacy and internet browser access.',
        ];
        $this->tabs['qa'] = [
            [
                'question' => 'Can I study this course offline?',
                'answer' => 'Yes! Open the Learning tools tab in the classroom and click Save Course Offline.',
            ],
        ];
        $this->tabs['notes']['prompts'] = 'Write down 2 repetitive tasks in your daily work that this module can automate.';
        $this->tabs['announcements'] = [
            [
                'subject' => 'Welcome to Practical AI & Workplace Automation!',
                'body' => "Welcome aboard! Complete each module in sequence — your progress and quiz scores sync automatically in real time.",
            ],
        ];
        $this->modules = [
            [
                'title' => 'Module 1: Foundations of Prompt Design',
                'items' => [
                    [
                        'type' => 'lesson',
                        'title' => '1. The Context-Task-Constraint Framework',
                        'body' => "<p>Clear prompts follow three building blocks: <strong>Context</strong> (role and background), <strong>Task</strong> (exact action required), and <strong>Constraints</strong> (format, tone, and boundaries).</p><ul><li>Always specify output structure (table, checklist, JSON).</li><li>Include one concrete example when accuracy matters.</li></ul>",
                        'video_url' => '',
                        'takeaway' => 'Specific context + explicit output constraints eliminate 80% of vague AI responses.',
                        'pass_percentage' => 70,
                        'time_limit_minutes' => 10,
                        'questions' => [],
                        'checklist' => [],
                        'cards' => [],
                    ],
                    [
                        'type' => 'flashcards',
                        'title' => '2. Key Prompting Terms (Flip Cards)',
                        'body' => '',
                        'video_url' => '',
                        'takeaway' => '',
                        'pass_percentage' => 70,
                        'time_limit_minutes' => 0,
                        'questions' => [],
                        'checklist' => [],
                        'cards' => [
                            ['front' => 'Zero-Shot Prompt', 'back' => 'Asking the model to perform a task directly without giving prior examples.'],
                            ['front' => 'Few-Shot Prompt', 'back' => 'Providing 2–3 input/output examples inside the prompt to guide formatting and tone.'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Module 2: Applied Lab & Knowledge Check',
                'items' => [
                    [
                        'type' => 'assignment',
                        'title' => '3. Hands-On Lab: Draft a Workflow Prompt',
                        'body' => '<p>Create a structured prompt that summarizes weekly meeting notes into an action-item table with Owner and Deadline columns.</p>',
                        'video_url' => '',
                        'takeaway' => '',
                        'pass_percentage' => 70,
                        'time_limit_minutes' => 0,
                        'questions' => [],
                        'checklist' => [
                            'Defined the role and context clearly',
                            'Specified a Markdown table output with Owner & Deadline columns',
                            'Tested the prompt on a sample meeting transcript',
                        ],
                        'cards' => [],
                    ],
                    [
                        'type' => 'quiz',
                        'title' => '4. Module Mastery Quiz',
                        'body' => '',
                        'video_url' => '',
                        'takeaway' => '',
                        'pass_percentage' => 70,
                        'time_limit_minutes' => 10,
                        'questions' => [
                            [
                                'type' => 'mcq',
                                'question' => 'Which element tells an AI assistant the exact structure (such as a table or bullet list) you want back?',
                                'options' => ['Output Constraint', 'Temperature', 'Token Limit', 'Browser Cache'],
                                'correct_index' => 0,
                                'sample_answer' => '',
                                'explanation' => 'Output constraints specify the exact format, length, and tone of the response.',
                            ],
                            [
                                'type' => 'tf',
                                'question' => 'Providing 2–3 concrete examples in a prompt is called Few-Shot prompting.',
                                'options' => ['True', 'False'],
                                'correct_index' => 0,
                                'sample_answer' => '',
                                'explanation' => 'Few-shot prompting supplies examples so the model mirrors the desired pattern.',
                            ],
                        ],
                        'checklist' => [],
                        'cards' => [],
                    ],
                ],
            ],
        ];

        Notification::make()
            ->title('Sample Course Blueprint Loaded')
            ->body('Explore Steps 2–4 or click Publish to Classroom right away.')
            ->success()
            ->send();
    }

    public function runSmartImport(ScormCourseBuilderService $builder): void
    {
        try {
            $filePath = null;
            $origName = null;

            if ($this->importFile) {
                $filePath = $this->importFile->getRealPath();
                $origName = $this->importFile->getClientOriginalName();
            }

            $parsed = $builder->importFromMedia($filePath, $origName, $this->pastedImportText);

            if (! empty($parsed['title']) && trim($this->courseTitle) === '') {
                $this->courseTitle = (string) $parsed['title'];
            }
            if (! empty($parsed['code']) && trim($this->courseCode) === '') {
                $this->courseCode = (string) $parsed['code'];
            }
            if (! empty($parsed['overview']) && is_array($parsed['overview'])) {
                $this->tabs['overview'] = array_merge($this->tabs['overview'], array_filter($parsed['overview']));
            }
            if (! empty($parsed['tabs']) && is_array($parsed['tabs'])) {
                $this->tabs = array_replace_recursive($this->tabs, $parsed['tabs']);
            }
            if (! empty($parsed['modules']) && is_array($parsed['modules'])) {
                $this->modules = array_values($parsed['modules']);
            }

            $this->importFile = null;
            $this->pastedImportText = '';
            $this->activeStep = 2;

            Notification::make()
                ->title('Content Imported Successfully')
                ->body('Built ' . count($this->modules) . ' module(s). Review and customize your lessons below.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Import Could Not Be Parsed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function addModule(): void
    {
        $next = count($this->modules) + 1;
        $this->modules[] = [
            'title' => "Module {$next}: New Section",
            'items' => [
                $this->blankItem('lesson', 'New Lesson'),
            ],
        ];
    }

    public function removeModule(int $mIdx): void
    {
        unset($this->modules[$mIdx]);
        $this->modules = array_values($this->modules);
    }

    public function addItem(int $mIdx, string $type = 'lesson'): void
    {
        if (! isset($this->modules[$mIdx])) {
            return;
        }
        $label = match ($type) {
            'quiz' => 'Interactive Quiz',
            'assignment' => 'Practical Lab & Checklist',
            'flashcards' => 'Key Concept Flashcards',
            default => 'New Lesson',
        };
        $this->modules[$mIdx]['items'][] = $this->blankItem($type, $label);
    }

    public function removeItem(int $mIdx, int $iIdx): void
    {
        if (! isset($this->modules[$mIdx]['items'][$iIdx])) {
            return;
        }
        unset($this->modules[$mIdx]['items'][$iIdx]);
        $this->modules[$mIdx]['items'] = array_values($this->modules[$mIdx]['items']);
    }

    public function addQuestion(int $mIdx, int $iIdx, string $qType = 'mcq'): void
    {
        if (! isset($this->modules[$mIdx]['items'][$iIdx])) {
            return;
        }
        $this->modules[$mIdx]['items'][$iIdx]['questions'][] = [
            'type' => $qType,
            'question' => '',
            'options' => $qType === 'tf' ? ['True', 'False'] : ['Option A', 'Option B', 'Option C', 'Option D'],
            'correct_index' => 0,
            'sample_answer' => '',
            'explanation' => '',
        ];
    }

    public function removeQuestion(int $mIdx, int $iIdx, int $qIdx): void
    {
        unset($this->modules[$mIdx]['items'][$iIdx]['questions'][$qIdx]);
        $this->modules[$mIdx]['items'][$iIdx]['questions'] = array_values($this->modules[$mIdx]['items'][$iIdx]['questions'] ?? []);
    }

    public function downloadQuizTemplate(string $format, ScormCourseBuilderService $builder)
    {
        return $builder->downloadQuizTemplate($format);
    }

    public function updatedTopQuizImportFile(): void
    {
        $this->detectedQuizPreview = [];
        if (! $this->topQuizImportFile) {
            return;
        }

        try {
            $groups = app(ScormCourseBuilderService::class)->parseQuizGroupsFromFile(
                $this->topQuizImportFile->getRealPath(),
                $this->topQuizImportFile->getClientOriginalName()
            );

            $fallbackModTitle = $this->modules[max(0, count($this->modules) - 1)]['title'] ?? 'Module 1: Getting Started';
            foreach ($groups as $g) {
                $this->detectedQuizPreview[] = [
                    'module' => $g['module'] ?: $fallbackModTitle,
                    'quiz_title' => $g['quiz_title'],
                    'count' => count($g['questions']),
                ];
            }
        } catch (\Throwable) {
            $this->detectedQuizPreview = [];
        }
    }

    public function importNewQuizFromFile(ScormCourseBuilderService $builder): void
    {
        if (! $this->topQuizImportFile) {
            Notification::make()
                ->title('Select a Quiz File First')
                ->body('Choose a .csv, .xlsx, or .json quiz file before clicking Import Quiz.')
                ->warning()
                ->send();

            return;
        }

        try {
            $originalName = $this->topQuizImportFile->getClientOriginalName();
            $groups = $builder->parseQuizGroupsFromFile(
                $this->topQuizImportFile->getRealPath(),
                $originalName
            );

            if (empty($this->modules)) {
                $this->modules = [
                    [
                        'title' => 'Module 1: Getting Started',
                        'items' => [],
                    ],
                ];
            }

            $totalQuestions = 0;
            $importedLabels = [];

            foreach ($groups as $group) {
                $mIdx = $this->resolveOrCreateTargetModuleIndex($group['module']);
                $quizTitle = $group['quiz_title'];
                $questions = $group['questions'];
                $passPct = (int) ($group['pass_percentage'] ?? 70);
                $totalQuestions += count($questions);

                $existingQuizIdx = null;
                foreach (($this->modules[$mIdx]['items'] ?? []) as $iIdx => $existingItem) {
                    if (($existingItem['type'] ?? '') === 'quiz' && strcasecmp(trim((string) ($existingItem['title'] ?? '')), $quizTitle) === 0) {
                        $existingQuizIdx = $iIdx;
                        break;
                    }
                }

                if ($existingQuizIdx !== null) {
                    $this->modules[$mIdx]['items'][$existingQuizIdx]['questions'] = $questions;
                    $this->modules[$mIdx]['items'][$existingQuizIdx]['pass_percentage'] = $passPct;
                } else {
                    $newQuiz = $this->blankItem('quiz', $quizTitle);
                    $newQuiz['pass_percentage'] = $passPct;
                    $newQuiz['questions'] = $questions;
                    $this->modules[$mIdx]['items'][] = $newQuiz;
                }

                $importedLabels[] = '"' . $quizTitle . '" → ' . ($this->modules[$mIdx]['title'] ?? ('Module ' . ($mIdx + 1)));
            }

            $this->topQuizImportFile = null;
            $this->detectedQuizPreview = [];

            Notification::make()
                ->title('Quiz Imported Automatically')
                ->body('Imported ' . $totalQuestions . ' question(s): ' . implode('; ', $importedLabels) . '.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Quiz Import Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    protected function resolveOrCreateTargetModuleIndex(?string $moduleHint): int
    {
        if ($moduleHint === null || trim($moduleHint) === '') {
            return max(0, count($this->modules) - 1);
        }

        $hint = trim($moduleHint);
        $hintLower = strtolower($hint);

        // 1. Exact case-insensitive title match
        foreach ($this->modules as $idx => $mod) {
            if (strtolower(trim((string) ($mod['title'] ?? ''))) === $hintLower) {
                return $idx;
            }
        }

        // 2. Pure numeric module reference ("1", "2", ...)
        if (ctype_digit($hint)) {
            $zeroIdx = max(0, ((int) $hint) - 1);
            if (isset($this->modules[$zeroIdx])) {
                return $zeroIdx;
            }
        }

        // 3. Smart prefix / substring / numbered module match
        if (preg_match('/^(?:module|mod|unit|week|section)\s*(\d+)(?:\s*:\s*(.+))?$/i', $hint, $m)) {
            $modNum = (int) $m[1];
            $customSub = trim((string) ($m[2] ?? ''));

            foreach ($this->modules as $idx => $mod) {
                $existingTitle = trim((string) ($mod['title'] ?? ''));
                if (preg_match('/^(?:module|mod|unit|week|section)\s*' . $modNum . '\b/i', $existingTitle)) {
                    // If existing module is untouched default and uploaded file provides a specific module title, adopt it
                    if ($customSub !== '' && $existingTitle === 'Module 1: Getting Started') {
                        $this->modules[$idx]['title'] = $hint;
                    }
                    if ($customSub === '' || stripos($existingTitle, $customSub) !== false || $existingTitle === 'Module 1: Getting Started') {
                        return $idx;
                    }
                }
            }

            if ($customSub === '' && $modNum >= 1 && isset($this->modules[$modNum - 1])) {
                return $modNum - 1;
            }
        }

        foreach ($this->modules as $idx => $mod) {
            $existingLower = strtolower(trim((string) ($mod['title'] ?? '')));
            if ($existingLower !== '' && (str_contains($existingLower, $hintLower) || str_contains($hintLower, $existingLower))) {
                return $idx;
            }
        }

        // 4. Auto-create new target module when file specifies one that doesn't exist yet
        $newTitle = preg_match('/^(?:module|mod|unit|week|section)\b/i', $hint)
            ? $hint
            : ('Module ' . (count($this->modules) + 1) . ': ' . $hint);

        $this->modules[] = [
            'title' => $newTitle,
            'items' => [],
        ];

        return count($this->modules) - 1;
    }

    public function importQuizQuestions(int $mIdx, int $iIdx, ScormCourseBuilderService $builder): void
    {
        $uploaded = $this->quizImportFiles[$mIdx][$iIdx] ?? null;
        if (! $uploaded) {
            Notification::make()
                ->title('Select a Quiz File First')
                ->body('Choose a .csv, .xlsx, or .json quiz file before clicking Import.')
                ->warning()
                ->send();

            return;
        }

        try {
            $imported = $builder->parseQuizQuestionsFromFile(
                $uploaded->getRealPath(),
                $uploaded->getClientOriginalName()
            );

            $append = ! empty($this->quizImportAppend[$mIdx][$iIdx]);
            $existing = $this->modules[$mIdx]['items'][$iIdx]['questions'] ?? [];

            $this->modules[$mIdx]['items'][$iIdx]['questions'] = $append
                ? array_values(array_merge($existing, $imported))
                : $imported;

            unset($this->quizImportFiles[$mIdx][$iIdx]);

            Notification::make()
                ->title('Quiz Questions Imported')
                ->body('Imported ' . count($imported) . ' question(s) successfully.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Quiz Import Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function addChecklistItem(int $mIdx, int $iIdx): void
    {
        $this->modules[$mIdx]['items'][$iIdx]['checklist'][] = 'Verify step completion';
    }

    public function removeChecklistItem(int $mIdx, int $iIdx, int $cIdx): void
    {
        unset($this->modules[$mIdx]['items'][$iIdx]['checklist'][$cIdx]);
        $this->modules[$mIdx]['items'][$iIdx]['checklist'] = array_values($this->modules[$mIdx]['items'][$iIdx]['checklist'] ?? []);
    }

    public function addFlashcard(int $mIdx, int $iIdx): void
    {
        $this->modules[$mIdx]['items'][$iIdx]['cards'][] = ['front' => '', 'back' => ''];
    }

    public function removeFlashcard(int $mIdx, int $iIdx, int $fIdx): void
    {
        unset($this->modules[$mIdx]['items'][$iIdx]['cards'][$fIdx]);
        $this->modules[$mIdx]['items'][$iIdx]['cards'] = array_values($this->modules[$mIdx]['items'][$iIdx]['cards'] ?? []);
    }

    public function addQaPair(): void
    {
        $this->tabs['qa'][] = ['question' => '', 'answer' => ''];
    }

    public function removeQaPair(int $idx): void
    {
        unset($this->tabs['qa'][$idx]);
        $this->tabs['qa'] = array_values($this->tabs['qa']);
    }

    public function addAnnouncement(): void
    {
        $this->tabs['announcements'][] = ['subject' => '', 'body' => ''];
    }

    public function removeAnnouncement(int $idx): void
    {
        unset($this->tabs['announcements'][$idx]);
        $this->tabs['announcements'] = array_values($this->tabs['announcements']);
    }

    public function downloadPackageZip(ScormCourseBuilderService $builder): ?BinaryFileResponse
    {
        try {
            $blueprint = $this->assembleBlueprint();
            $zipPath = $builder->buildZipArchive($blueprint);
            $safeName = Str::slug($blueprint['title'] ?: 'scorm-course') . '-' . $this->standard . '.zip';

            return response()->download($zipPath, $safeName)->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Could Not Build ZIP')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return null;
        }
    }

    public function publishCourse(ScormCourseBuilderService $builder): void
    {
        try {
            $blueprint = $this->assembleBlueprint();
            $result = $builder->publishToCourse($blueprint, auth()->user());

            $course = $result['course'];
            $package = $result['package'];

            $this->publishedCourseTitle = $course->title;
            $this->publishedClassroomUrl = $course->slug
                ? route('course.classroom', ['course' => $course->slug, 'lessonId' => $package->lesson_id])
                : null;

            Notification::make()
                ->title('SCORM / xAPI Course Published!')
                ->body("{$course->title} is live in the Classroom with all modules and tabs ready.")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            report($e);

            Notification::make()
                ->title('Publish Failed')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function assembleBlueprint(): array
    {
        $modules = $this->modules;

        // Persist any staged per-item media uploads onto local storage for bundling into the SCORM ZIP
        foreach ($this->itemMediaUploads as $mIdx => $itemUploads) {
            if (! is_array($itemUploads)) {
                continue;
            }
            foreach ($itemUploads as $iIdx => $uploadedFile) {
                if ($uploadedFile && isset($modules[$mIdx]['items'][$iIdx])) {
                    $storedPath = $uploadedFile->storeAs(
                        'scorm-studio-uploads',
                        Str::uuid() . '_' . $uploadedFile->getClientOriginalName(),
                        'local'
                    );
                    $modules[$mIdx]['items'][$iIdx]['media_disk'] = 'local';
                    $modules[$mIdx]['items'][$iIdx]['media_disk_path'] = $storedPath;
                }
            }
        }

        return [
            'target_course_id' => $this->publishTarget === 'existing' && $this->targetCourseId !== '' ? (int) $this->targetCourseId : null,
            'title' => trim($this->courseTitle) ?: 'Interactive SCORM Course',
            'code' => trim($this->courseCode),
            'standard' => $this->standard,
            'delivery_mode' => $this->deliveryMode,
            'replace_existing_packages' => $this->replaceExistingPackages,
            'tenant_id' => auth()->user()?->managedTenantId(),
            'modules' => $modules,
            'tabs' => $this->tabs,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function blankItem(string $type, string $title): array
    {
        return [
            'type' => $type,
            'title' => $title,
            'body' => $type === 'lesson' ? '<p>Enter your lesson explanation, examples, or step-by-step instructions here.</p>' : '',
            'video_url' => '',
            'takeaway' => '',
            'pass_percentage' => 70,
            'time_limit_minutes' => 10,
            'questions' => $type === 'quiz' ? [[
                'type' => 'mcq',
                'question' => 'Sample Question: What is the primary takeaway of this module?',
                'options' => ['Option A', 'Option B', 'Option C', 'Option D'],
                'correct_index' => 0,
                'sample_answer' => '',
                'explanation' => '',
            ]] : [],
            'checklist' => $type === 'assignment' ? ['Completed practical exercise and verified results'] : [],
            'cards' => $type === 'flashcards' ? [['front' => 'Key Term', 'back' => 'Clear explanation']] : [],
        ];
    }

    protected function getAvailableCourses()
    {
        return Course::query()
            ->visibleToAdministrator(auth()->user(), includeGlobal: true)
            ->orderBy('title')
            ->get(['id', 'title', 'code']);
    }

    protected function getViewData(): array
    {
        return [
            'availableCourses' => $this->getAvailableCourses(),
        ];
    }
}
