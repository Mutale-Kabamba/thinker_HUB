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
}
