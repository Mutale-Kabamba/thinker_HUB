<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hub_opportunity_applications', function (Blueprint $table) {
            $table->json('interview_details')->nullable()->after('reviewer_notes');
        });
    }

    public function down(): void
    {
        Schema::table('hub_opportunity_applications', function (Blueprint $table) {
            $table->dropColumn('interview_details');
        });
    }
};
