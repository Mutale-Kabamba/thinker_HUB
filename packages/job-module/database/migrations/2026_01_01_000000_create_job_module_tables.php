<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $t = config('job-module.tables');

        Schema::create($t['listings'], function (Blueprint $table): void {
            $table->id();
            $table->nullableMorphs('owner');
            $table->string('title');
            $table->string('slug', 180)->unique();
            $table->string('summary', 500)->nullable();
            $table->longText('description')->nullable();
            $table->string('opportunity_type', 40)->default('job');
            $table->string('organization')->nullable();
            $table->string('work_mode', 20)->nullable();
            $table->string('location')->nullable();
            $table->string('compensation')->nullable();
            $table->date('deadline')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->string('application_mode', 20)->default('platform_form');
            $table->string('application_email', 190)->nullable();
            $table->string('application_email_subject')->nullable();
            $table->json('required_documents_checklist')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->text('application_instructions')->nullable();
            $table->string('notification_email', 190)->nullable();
            $table->json('form_fields')->nullable();
            $table->json('document_requests')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create($t['applications'], function (Blueprint $table) use ($t): void {
            $table->id();
            $table->foreignId('job_listing_id')->constrained($t['listings'])->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('reference_code', 32)->unique();
            $table->string('applicant_name', 160);
            $table->string('applicant_email', 190)->index();
            $table->string('applicant_phone', 60)->nullable();
            $table->json('answers')->nullable();
            $table->string('status', 20)->default('submitted')->index();
            $table->text('reviewer_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create($t['documents'], function (Blueprint $table) use ($t): void {
            $table->id();
            $table->foreignId('job_application_id')->constrained($t['applications'])->cascadeOnDelete();
            $table->string('key', 120);
            $table->string('label');
            $table->string('disk', 60);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });

        Schema::create($t['interview_rounds'], function (Blueprint $table) use ($t): void {
            $table->id();
            $table->foreignId('job_application_id')->constrained($t['applications'])->cascadeOnDelete();
            $table->unsignedTinyInteger('round_number');
            $table->unsignedTinyInteger('rounds_total');
            $table->string('title')->nullable();
            $table->string('interview_type', 40)->nullable();
            $table->string('format', 20)->nullable();
            $table->date('date')->nullable();
            $table->string('time_slot', 20)->nullable();
            $table->string('end_time_slot', 20)->nullable();
            $table->string('timezone', 10)->nullable();
            $table->string('location')->nullable();
            $table->string('map_url', 500)->nullable();
            $table->string('platform', 40)->nullable();
            $table->string('meeting_link', 500)->nullable();
            $table->string('contact')->nullable();
            $table->string('contact_details')->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        Schema::create($t['status_events'], function (Blueprint $table) use ($t): void {
            $table->id();
            $table->foreignId('job_application_id')->constrained($t['applications'])->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->boolean('notified')->default(false);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        $t = config('job-module.tables');

        Schema::dropIfExists($t['status_events']);
        Schema::dropIfExists($t['interview_rounds']);
        Schema::dropIfExists($t['documents']);
        Schema::dropIfExists($t['applications']);
        Schema::dropIfExists($t['listings']);
    }
};
