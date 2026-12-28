<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('missions', function (Blueprint $t) {
            $t->foreignId('head')->nullable()->constrained('users');
            $t->unsignedTinyInteger('progress')->default(0);
            $t->string('stage')->default('active');
            $t->dateTime('completed_at')->nullable();
            $t->json('events')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('missions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('head');
            $t->dropColumn(['progress', 'stage', 'completed_at', 'events']);
        });
    }
};
