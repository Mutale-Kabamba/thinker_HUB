<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('resource_comment_likes')) {
            return;
        }

        Schema::create('resource_comment_likes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resource_comment_id')->constrained('resource_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            // "u:{id}" for members, "g:{token}" for guests (same scheme as hub post reactions).
            $table->string('visitor_key', 80);
            $table->timestamps();

            $table->unique(['resource_comment_id', 'visitor_key'], 'rc_likes_comment_visitor_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_comment_likes');
    }
};
