<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('web_banners', function (Blueprint $table) {
            $table->id();
            $table->string('icon', 80)->default('bi-info-circle');
            $table->string('title', 150);
            $table->string('message', 500);
            $table->string('url', 500)->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('web_banners');
    }
};
