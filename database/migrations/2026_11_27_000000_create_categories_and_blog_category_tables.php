<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up()
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('blog_category', function (Blueprint $table) {
            $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['blog_id', 'category_id']);
        });

        $blogs = DB::table('blogs')->select('id', 'category')->whereNotNull('category')->get();
        foreach ($blogs as $blog) {
            $name = trim($blog->category);
            if ($name === '') {
                continue;
            }

            $categoryId = DB::table('categories')->where('name', $name)->value('id');
            if (! $categoryId) {
                $baseSlug = Str::slug($name) ?: 'kategori';
                $slug = $baseSlug;
                $suffix = 2;
                while (DB::table('categories')->where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$suffix++;
                }

                $categoryId = DB::table('categories')->insertGetId([
                    'name' => $name,
                    'slug' => $slug,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('blog_category')->insertOrIgnore([
                'blog_id' => $blog->id,
                'category_id' => $categoryId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('blogs', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }

    public function down()
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->string('category')->nullable();
        });

        foreach (DB::table('blog_category')->join('categories', 'categories.id', '=', 'blog_category.category_id')
            ->select('blog_category.blog_id', 'categories.name')
            ->orderBy('categories.id')
            ->get() as $assignment) {
            DB::table('blogs')->where('id', $assignment->blog_id)->whereNull('category')
                ->update(['category' => $assignment->name]);
        }

        Schema::dropIfExists('blog_category');
        Schema::dropIfExists('categories');
    }
};
