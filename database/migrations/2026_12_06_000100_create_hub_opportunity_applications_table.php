<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_opportunity_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hub_post_id')->constrained('hub_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference_code', 32)->unique();
            $table->string('applicant_name', 160);
            $table->string('applicant_email', 190);
            $table->string('applicant_phone', 60)->nullable();
            $table->json('answers')->nullable();
            $table->json('documents')->nullable();
            $table->string('status', 32)->default('submitted');
            $table->text('reviewer_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['hub_post_id', 'status'], 'hub_opp_apps_post_status_idx');
            $table->index(['hub_post_id', 'applicant_email'], 'hub_opp_apps_post_email_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_opportunity_applications');
    }
};
