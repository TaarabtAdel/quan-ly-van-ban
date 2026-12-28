<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('missions', function (Blueprint $t) {
            $t->string('sector')->default('Điều hành');
            $t->string('origin')->default('Xã');
            $t->dateTime('registered')->nullable();
        });
        Schema::table('indicators', fn (Blueprint $t) => $t->string('frequency')->default('month'));
        Schema::create('committee_units', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
        });
        foreach (DB::table('users')->distinct()->pluck('department') as $name) {
            if ($name) {
                DB::table('committee_units')->insert(['name' => $name]);
            }
        }
        Schema::create('committee_reports', function (Blueprint $t) {
            $t->string('month', 7)->primary();
            $t->string('state')->default('draft');
            $t->json('fields')->nullable();
            $t->json('snapshot')->nullable();
            $t->json('history')->nullable();
            $t->unsignedBigInteger('author')->nullable();
            $t->integer('version')->default(0);
        });
        Schema::create('committee_settings', function (Blueprint $t) {
            $t->id();
            $t->json('settings');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_settings');
        Schema::dropIfExists('committee_reports');
        Schema::dropIfExists('committee_units');
        Schema::table('missions', fn (Blueprint $t) => $t->dropColumn(['sector', 'origin', 'registered']));
        Schema::table('indicators', fn (Blueprint $t) => $t->dropColumn('frequency'));
    }
};
