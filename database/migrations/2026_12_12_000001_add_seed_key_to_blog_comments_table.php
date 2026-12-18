<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('blog_comments', function (Blueprint $table) {
            $table->string('seed_key', 80)->nullable()->unique()->after('status');
        });
    }

    public function down()
    {
        Schema::table('blog_comments', function (Blueprint $table) {
            $table->dropUnique(['seed_key']);
            $table->dropColumn('seed_key');
        });
    }
};
