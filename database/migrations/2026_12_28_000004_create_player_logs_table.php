<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('player_logs')) {
            return;
        }

        Schema::create('player_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('report_id', 32)->unique();
            $table->string('source', 32)->default('combined');
            $table->string('instance_slug', 120)->nullable()->index();
            $table->string('launcher_version', 64)->nullable();
            $table->string('mc_version', 64)->nullable();
            $table->string('loader', 64)->nullable();
            $table->string('os', 64)->nullable();
            $table->longText('content');
            $table->unsignedInteger('size_bytes')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_logs');
    }
};
