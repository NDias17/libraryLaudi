<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ebooks', function (Blueprint $table) {
            $table->timestamp('first_published_at')->nullable()->after('published_at');
        });

        // Ebooks já publicados antes da M6 não podem receber cupões
        // retroactivos. O instante antigo fica registado para que uma
        // republicação futura também não dispare emissão.
        DB::table('ebooks')
            ->whereNotNull('published_at')
            ->update(['first_published_at' => DB::raw('published_at')]);
    }

    public function down(): void
    {
        Schema::table('ebooks', function (Blueprint $table) {
            $table->dropColumn('first_published_at');
        });
    }
};
