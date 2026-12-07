<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            if (! Schema::hasColumn('enrollments', 'status')) {
                $table->string('status', 30)->default('active')->after('completed_by_user_id');
            }
            if (! Schema::hasColumn('enrollments', 'dropped_at')) {
                $table->timestamp('dropped_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('enrollments', 'dropped_by_user_id')) {
                $table->foreignId('dropped_by_user_id')->nullable()->after('dropped_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('enrollments', 'drop_reason')) {
                $table->text('drop_reason')->nullable()->after('dropped_by_user_id');
            }
            if (! Schema::hasColumn('enrollments', 'instructor_narrative')) {
                $table->text('instructor_narrative')->nullable()->after('drop_reason');
            }
        });

        DB::table('enrollments')
            ->whereNotNull('completed_at')
            ->where('status', 'active')
            ->update(['status' => 'completed']);
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            if (Schema::hasColumn('enrollments', 'dropped_by_user_id')) {
                $table->dropForeign(['dropped_by_user_id']);
            }
            $dropColumns = array_values(array_filter([
                Schema::hasColumn('enrollments', 'status') ? 'status' : null,
                Schema::hasColumn('enrollments', 'dropped_at') ? 'dropped_at' : null,
                Schema::hasColumn('enrollments', 'dropped_by_user_id') ? 'dropped_by_user_id' : null,
                Schema::hasColumn('enrollments', 'drop_reason') ? 'drop_reason' : null,
                Schema::hasColumn('enrollments', 'instructor_narrative') ? 'instructor_narrative' : null,
            ]));

            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
