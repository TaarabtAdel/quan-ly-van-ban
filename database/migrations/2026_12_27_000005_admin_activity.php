<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('locked')->default(false);
            $table->unsignedInteger('access_version')->default(0);
        });
        Schema::create('admin_activity', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor');
            $table->string('action', 80);
            $table->string('detail');
            $table->dateTime('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['locked', 'access_version']));
    }
};
