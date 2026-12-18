<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('blog_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('blog_comments')->nullOnDelete();
            $table->text('body');
            $table->string('status', 20)->default('visible');
            $table->timestamps();
            $table->index(['blog_id', 'status', 'parent_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('blog_comment_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_comment_id')->constrained('blog_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reaction', 12);
            $table->string('emoji', 16)->nullable();
            $table->timestamps();
            $table->unique(['blog_comment_id', 'user_id']);
        });

        Schema::create('blog_comment_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_comment_id')->constrained('blog_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 30);
            $table->text('details')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();
            $table->unique(['blog_comment_id', 'user_id']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('blog_comment_reports');
        Schema::dropIfExists('blog_comment_reactions');
        Schema::dropIfExists('blog_comments');
    }
};
