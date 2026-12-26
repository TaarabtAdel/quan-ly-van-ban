<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('Nhân viên');
            $t->string('department')->default('Văn phòng');
        });
        Schema::create('records', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20)->index();
            $t->string('code')->nullable();
            $t->unique(['kind', 'code']);
            $t->string('symbol')->nullable()->index();
            $t->string('title');
            $t->string('status')->index();
            $t->foreignId('author')->constrained('users');
            $t->foreignId('owner')->nullable()->constrained('users');
            $t->foreignId('reviewer')->nullable()->constrained('users');
            $t->foreignId('parent_id')->nullable()->constrained('records');
            $t->foreignId('folder_id')->nullable()->constrained('records');
            $t->boolean('secret')->default(false);
            $t->date('due')->nullable();
            $t->timestamp('finished')->nullable();
            $t->json('details');
            $t->json('people');
            $t->json('reads');
            $t->json('files');
            $t->timestamps();
        });
        Schema::create('steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->constrained();
            $t->foreignId('actor')->constrained('users');
            $t->string('action');
            $t->text('note')->nullable();
            $t->json('snapshot');
            $t->timestamps();
        });
        Schema::create('serials', function (Blueprint $t) {
            $t->string('scope')->primary();
            $t->unsignedInteger('number');
        });
    }

    public function down(): void
    {
        foreach (['serials', 'steps', 'records'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', fn ($t) => $t->dropColumn(['role', 'department']));
    }
};
