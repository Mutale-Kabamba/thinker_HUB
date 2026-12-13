<?php

use App\Models\HubPost;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Turn free-text slugs (spaces, commas, trailing dots) into URL-safe ones.
     * Old URLs keep working: the hub.show route 301-redirects them to the clean slug.
     */
    public function up(): void
    {
        DB::table('hub_posts')->select(['id', 'slug', 'title'])->orderBy('id')->each(function ($row): void {
            $slug = (string) $row->slug;

            if ($slug !== '' && $slug === Str::slug($slug)) {
                return;
            }

            DB::table('hub_posts')->where('id', $row->id)->update([
                'slug' => HubPost::generateUniqueSlug($slug !== '' ? $slug : (string) $row->title, (int) $row->id),
            ]);
        });
    }

    public function down(): void
    {
        // Irreversible data clean-up; old URLs are redirected instead.
    }
};
