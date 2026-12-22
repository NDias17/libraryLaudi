<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ebook_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('page');
            $table->date('day');
            $table->timestamps();

            $table->unique(['user_id', 'ebook_id', 'page', 'day']);
            $table->index(['user_id', 'day']);
            $table->index(['ebook_id', 'page']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_reads');
    }
};
