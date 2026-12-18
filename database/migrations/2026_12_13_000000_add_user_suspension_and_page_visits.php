<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_suspended')->default(false)->after('role');
            $table->timestamp('suspended_at')->nullable()->after('is_suspended');
            $table->string('suspension_reason', 500)->nullable()->after('suspended_at');
            $table->index(['is_suspended', 'created_at']);
        });

        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('blog_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path', 500);
            $table->string('route_name')->nullable();
            $table->char('session_hash', 64);
            $table->timestamp('visited_at')->index();
            $table->index(['user_id', 'visited_at']);
            $table->index(['blog_id', 'visited_at']);
            $table->index(['path', 'visited_at']);
            $table->index(['session_hash', 'visited_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('page_visits');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_suspended', 'created_at']);
            $table->dropColumn(['is_suspended', 'suspended_at', 'suspension_reason']);
        });
    }
};
