<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('pages_per_day')->default(5);
            $table->unsignedSmallInteger('seconds_per_page')->default(5);
            $table->boolean('weekly_grace_enabled')->default(true);
            $table->boolean('show_grace')->default(true);
            $table->unsignedSmallInteger('pending_pages_per_day')->nullable();
            $table->boolean('pending_weekly_grace_enabled')->nullable();
            $table->date('pending_apply_from')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_settings');
    }
};
