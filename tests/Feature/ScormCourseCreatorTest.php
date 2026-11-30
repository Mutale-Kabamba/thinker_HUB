<?php

namespace Tests\Feature;

use App\Filament\Pages\ScormCourseCreator;
use App\Livewire\CoursePlayer;
use App\Models\Broadcast;
use App\Models\ChatMessage;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\ScormPackage;
use App\Models\User;
use App\Services\ScormCourseBuilderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class ScormCourseCreatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_smart_importer_parses_markdown_csv_quiz_and_docx_documents(): void
    {
        $builder = app(ScormCourseBuilderService::class);

        // 1. Markdown + YouTube link smart import
        $md = "# Cloud Productivity Mastery\n## Module 1: Cloud Basics\n### Lesson 1: Intro Video\nhttps://www.youtube.com/watch?v=dQw4w9WgXcQ\nWelcome to cloud workflows.\n## Module 2: Security\n### Lesson 2: Access Control\nUse least-privilege roles.";
        $parsedMd = $builder->importFromMedia(pastedContent: $md);

        $this->assertSame('Cloud Productivity Mastery', $parsedMd['title']);
        $this->assertCount(2, $parsedMd['modules']);
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $parsedMd['modules'][0]['items'][0]['video_url']);

        // 2. CSV quiz smart import
        $csvPath = tempnam(sys_get_temp_dir(), 'quiz_') . '.csv';
        file_put_contents($csvPath, "question,option_a,option_b,option_c,option_d,answer,explanation\nWhat shortcut saves a file?,Ctrl+P,Ctrl+S,Ctrl+Z,Ctrl+X,B,Ctrl+S saves immediately.");
        try {
            $parsedCsv = $builder->importFromMedia($csvPath, 'office_quiz.csv');
            $quizItem = $parsedCsv['modules'][0]['items'][0];
            $this->assertSame('quiz', $quizItem['type']);
            $this->assertSame(1, $quizItem['questions'][0]['correct_index']);
            $this->assertSame('Ctrl+S saves immediately.', $quizItem['questions'][0]['explanation']);
        } finally {
            @unlink($csvPath);
        }

        // 3. Word (.docx) smart import
        $docxPath = tempnam(sys_get_temp_dir(), 'doc_') . '.docx';
        $zip = new ZipArchive;
        $zip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?>
            <w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
              <w:body>
                <w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr><w:r><w:t>Unit 1: Spreadsheet Design</w:t></w:r></w:p>
                <w:p><w:pPr><w:pStyle w:val="Heading2"/></w:pPr><w:r><w:t>Formulas and References</w:t></w:r></w:p>
                <w:p><w:r><w:t>Always use absolute references for tax rates.</w:t></w:r></w:p>
              </w:body>
            </w:document>');
        $zip->close();

        try {
            $parsedDocx = $builder->importFromMedia($docxPath, 'excel_guide.docx');
            $this->assertSame('Unit 1: Spreadsheet Design', $parsedDocx['modules'][0]['title']);
            $this->assertSame('Formulas and References', $parsedDocx['modules'][0]['items'][0]['title']);
        } finally {
            @unlink($docxPath);
        }

        // 4. Quiz Builder CSV, Excel (.xlsx), and JSON template generation + roundtrip import
        $xlsxResponse = $builder->downloadQuizTemplate('xlsx');
        $xlsxFilePath = $xlsxResponse->getFile()->getPathname();
        $xlsxQuestions = $builder->parseQuizQuestionsFromFile($xlsxFilePath, 'thinkerhub-quiz-template.xlsx');
        @unlink($xlsxFilePath);

        $this->assertCount(3, $xlsxQuestions);
        $this->assertSame('mcq', $xlsxQuestions[0]['type']);
        $this->assertSame(1, $xlsxQuestions[0]['correct_index']);
        $this->assertSame('tf', $xlsxQuestions[1]['type']);
        $this->assertSame('short', $xlsxQuestions[2]['type']);
        $this->assertSame('Portable Document Format', $xlsxQuestions[2]['sample_answer']);
    }

    public function test_scorm_course_creator_publishes_multi_sco_course_with_quiz_and_all_classroom_tabs(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Lead Author', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $this->actingAs($admin);

        Livewire::test(ScormCourseCreator::class)
            ->call('loadSampleBlueprint')
            ->set('courseTitle', 'Workplace AI Studio Course')
            ->set('courseCode', 'AI-909')
            ->set('standard', ScormPackage::STANDARD_XAPI)
            ->call('publishCourse')
            ->assertSet('publishedCourseTitle', 'Workplace AI Studio Course')
            ->assertNotSet('publishedClassroomUrl', null);

        $course = Course::where('code', 'AI-909')->firstOrFail();
        $this->assertSame(Course::DELIVERY_SELF_PACED, $course->delivery_mode);

        // 2 modules and 4 interactive SCOs (lesson, flashcards, lab assignment, quiz) provisioned natively
        $this->assertSame(2, CourseSection::where('course_id', $course->id)->count());
        $this->assertSame(4, Lesson::where('course_id', $course->id)->count());

        $package = ScormPackage::where('course_id', $course->id)->firstOrFail();
        $this->assertSame(ScormPackage::STANDARD_XAPI, $package->standard);

        // Seeded Q&A and Announcements exist in DB
        $this->assertTrue(Broadcast::where('course_id', $course->id)->exists());
        $this->assertTrue(ChatMessage::query()->where('body', 'like', '%Can I study this course offline?%')->exists());

        // Student opens published course in Udemy-style Classroom and sees all modules & seeded tabs
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id]);
        $this->actingAs($student);

        Livewire::test(CoursePlayer::class, ['course' => $course])
            ->assertSee('Module 1: Foundations of Prompt Design')
            ->assertSee('4. Module Mastery Quiz')
            ->assertSee('Welcome to Practical AI & Workplace Automation!')
            ->assertSee('Can I study this course offline?');
    }

    public function test_step_three_smart_quiz_import_auto_detects_target_module_and_quiz_title(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);

        // 1. Multi-module CSV with `module` & `quiz_title` columns (no manual Target Module or Quiz Title input needed)
        $csvContent = implode("\n", [
            'module,quiz_title,type,question,option_a,option_b,option_c,option_d,answer,sample_answer,explanation',
            'Module 1: Getting Started,Week 1 Mastery Quiz,mcq,Which protocol tracks Experience API statements?,FTP,xAPI,SMTP,IMAP,B,,xAPI records Actor-Verb-Object statements.',
            'Module 2: Cloud Security,Security Audit Quiz,tf,Multi-factor authentication reduces account takeover risk.,True,False,,,A,,MFA adds a second verification factor.',
        ]);

        $uploadedCsv = UploadedFile::fake()->createWithContent('course-quizzes.csv', $csvContent);

        $component = Livewire::test(ScormCourseCreator::class)
            ->set('activeStep', 3)
            ->assertSee('CSV Template')
            ->assertSee('Excel (.xlsx) Template')
            ->assertSee('JSON Template')
            ->assertSee('Import Quiz')
            ->assertDontSee('Quiz Title (Optional)')
            ->set('topQuizImportFile', $uploadedCsv)
            ->assertSee('Detected from file:')
            ->assertSee('Week 1 Mastery Quiz')
            ->assertSee('Module 2: Cloud Security')
            ->call('importNewQuizFromFile')
            ->assertSee('Week 1 Mastery Quiz')
            ->assertSee('Security Audit Quiz')
            ->assertSee('Import Questions');

        $modules = $component->get('modules');
        $this->assertCount(2, $modules);
        $this->assertSame('Module 1: Getting Started', $modules[0]['title']);
        $this->assertSame('Module 2: Cloud Security', $modules[1]['title']);

        $mod1Quizzes = array_values(array_filter($modules[0]['items'], fn (array $item) => ($item['type'] ?? '') === 'quiz'));
        $mod2Quizzes = array_values(array_filter($modules[1]['items'], fn (array $item) => ($item['type'] ?? '') === 'quiz'));

        $this->assertCount(1, $mod1Quizzes);
        $this->assertSame('Week 1 Mastery Quiz', $mod1Quizzes[0]['title']);
        $this->assertSame(1, $mod1Quizzes[0]['questions'][0]['correct_index']);

        $this->assertCount(1, $mod2Quizzes);
        $this->assertSame('Security Audit Quiz', $mod2Quizzes[0]['title']);
        $this->assertSame('tf', $mod2Quizzes[0]['questions'][0]['type']);

        // 2. Filename-only fallback (when file has no module/quiz_title columns: "Module 2 - Zero Trust Check.json")
        $legacyJson = json_encode([
            [
                'type' => 'short',
                'question' => 'Name the principle of granting minimum required permissions.',
                'sample_answer' => 'Least privilege',
            ],
        ]);
        $filenameUpload = UploadedFile::fake()->createWithContent('Module 2 - Zero Trust Check.json', (string) $legacyJson);

        $component->set('topQuizImportFile', $filenameUpload)
            ->call('importNewQuizFromFile')
            ->assertSee('Zero Trust Check');

        $updatedModules = $component->get('modules');
        $mod2QuizzesAfter = array_values(array_filter($updatedModules[1]['items'], fn (array $item) => ($item['type'] ?? '') === 'quiz'));
        $this->assertCount(2, $mod2QuizzesAfter);
        $this->assertSame('Zero Trust Check', $mod2QuizzesAfter[1]['title']);
    }
}
