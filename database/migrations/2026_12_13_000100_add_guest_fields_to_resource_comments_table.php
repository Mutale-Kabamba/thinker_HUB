<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow public (guest) comments on hub posts: user_id becomes optional and
     * guests leave a display name plus a private email.
     */
    public function up(): void
    {
        Schema::table('resource_comments', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
        });

        Schema::table('resource_comments', function (Blueprint $table): void {
            if (! Schema::hasColumn('resource_comments', 'guest_name')) {
                $table->string('guest_name', 80)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('resource_comments', 'guest_email')) {
                $table->string('guest_email', 190)->nullable()->after('guest_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('resource_comments', function (Blueprint $table): void {
            if (Schema::hasColumn('resource_comments', 'guest_email')) {
                $table->dropColumn('guest_email');
            }
            if (Schema::hasColumn('resource_comments', 'guest_name')) {
                $table->dropColumn('guest_name');
            }
        });
    }
};
