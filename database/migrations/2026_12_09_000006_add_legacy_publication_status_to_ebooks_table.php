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
            $table->string('legacy_publication_status', 32)
                ->default('never_published')
                ->after('coupon_snapshot');
        });

        // Ebooks publicados: já existiam e não podem receber cupões
        // retroactivos. Rascunhos antigos: o histórico não distingue um
        // rascunho nunca publicado de um Ebook publicado e depois
        // despublicado. Ficam por classificar; o admin decide no painel antes
        // de publicar.
        DB::table('ebooks')
            ->whereNotNull('published_at')
            ->update([
                'first_published_at' => DB::raw('COALESCE(first_published_at, published_at)'),
                'coupons_issued_at' => DB::raw('CURRENT_TIMESTAMP'),
                'legacy_publication_status' => 'previously_published',
            ]);

        DB::table('ebooks')
            ->whereNull('published_at')
            ->update([
                'first_published_at' => null,
                'coupons_issued_at' => null,
                'coupon_snapshot' => null,
                'legacy_publication_status' => 'unclassified',
            ]);
    }

    public function down(): void
    {
        Schema::table('ebooks', function (Blueprint $table) {
            $table->dropColumn('legacy_publication_status');
        });
    }
};
