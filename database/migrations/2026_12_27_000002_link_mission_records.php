<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mission_links', function (Blueprint $table) {
            $table->foreignId('mission_id')->constrained();
            $table->foreignId('record_id')->constrained();
            $table->primary(['mission_id', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mission_links');
    }
};
