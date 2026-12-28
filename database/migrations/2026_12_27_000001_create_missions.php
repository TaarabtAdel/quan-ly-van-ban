<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('missions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->nullable()->constrained();
            $t->string('title')->unique();
            $t->foreignId('owner')->nullable()->constrained('users');
            $t->foreignId('reviewer')->nullable()->constrained('users');
            $t->string('unit')->nullable();
            $t->string('product')->nullable();
            $t->date('due')->nullable();
        });
        Schema::create('indicators', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mission_id')->constrained();
            $t->string('name')->unique();
            $t->string('source');
            $t->string('measure');
            $t->string('start', 7);
        });
        Schema::create('report_months', function (Blueprint $t) {
            $t->string('month', 7)->primary();
            $t->boolean('closed')->default(false);
            $t->json('log')->nullable();
        });
        Schema::create('indicator_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('indicator_id')->constrained();
            $t->string('month', 7);
            $t->unique(['indicator_id', 'month']);
            $t->string('state');
            $t->json('data');
            $t->json('history');
        });
    }

    public function down(): void
    {
        foreach (['indicator_results', 'report_months', 'indicators', 'missions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
