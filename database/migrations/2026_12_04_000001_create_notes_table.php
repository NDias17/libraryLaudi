<?php

use App\Enums\NoteColor;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ebook_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('page');
            $table->string('color', 20)->default(NoteColor::default()->value)->index();
            $table->text('selected_text')->nullable();
            $table->json('position')->nullable();
            $table->text('body')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'ebook_id', 'page']);
            $table->index(['ebook_id', 'page']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
