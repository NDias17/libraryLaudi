<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('type', 20)->index();
            $table->unsignedInteger('threshold')->nullable();
            $table->string('icon', 40);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medals');
    }
};
