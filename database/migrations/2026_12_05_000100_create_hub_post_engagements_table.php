<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hub_posts', 'shares_count')) {
            Schema::table('hub_posts', function (Blueprint $table): void {
                $table->unsignedInteger('shares_count')->default(0)->after('is_published');
            });
        }

        if (! Schema::hasTable('hub_post_reactions')) {
            Schema::create('hub_post_reactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('hub_post_id')->constrained('hub_posts')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->string('visitor_key', 80);
                $table->string('reaction', 24);
                $table->timestamps();

                $table->unique(['hub_post_id', 'visitor_key'], 'hub_post_reactions_post_visitor_unique');
                $table->index(['hub_post_id', 'reaction'], 'hub_post_reactions_post_type_index');
            });
        }

        if (! Schema::hasTable('hub_post_ratings')) {
            Schema::create('hub_post_ratings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('hub_post_id')->constrained('hub_posts')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->string('visitor_key', 80);
                $table->unsignedTinyInteger('rating');
                $table->timestamps();

                $table->unique(['hub_post_id', 'visitor_key'], 'hub_post_ratings_post_visitor_unique');
                $table->index(['hub_post_id', 'rating'], 'hub_post_ratings_post_score_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_post_ratings');
        Schema::dropIfExists('hub_post_reactions');

        if (Schema::hasColumn('hub_posts', 'shares_count')) {
            Schema::table('hub_posts', function (Blueprint $table): void {
                $table->dropColumn('shares_count');
            });
        }
    }
};
