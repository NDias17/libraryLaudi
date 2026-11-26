<?php

use App\Enums\EbookStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ebooks', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->unsignedInteger('price_kz')->default(0);
            $table->unsignedInteger('page_count')->default(0);
            $table->unsignedInteger('preview_pages')->default(0);
            $table->string('status', 20)->default(EbookStatus::Rascunho->value)->index();
            $table->timestamp('published_at')->nullable();
            $table->string('original_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ebooks');
    }
};
