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
            $table->timestamp('coupons_issued_at')->nullable()->after('first_published_at');
            $table->json('coupon_snapshot')->nullable()->after('coupons_issued_at');
        });

        // `published_at` é limpo ao despublicar, por isso não distingue um
        // rascunho nunca publicado de um Ebook anteriormente publicado. Sem
        // histórico persistido, a opção segura é marcar todos os Ebooks que já
        // existiam como processados e usar `created_at` como referência de
        // primeira publicação para os rascunhos antigos. Nenhum recebe cupões
        // retroactivos.
        DB::table('ebooks')->update([
            'first_published_at' => DB::raw('COALESCE(first_published_at, published_at, created_at, CURRENT_TIMESTAMP)'),
            'coupons_issued_at' => DB::raw('CURRENT_TIMESTAMP'),
        ]);
    }

    public function down(): void
    {
        Schema::table('ebooks', function (Blueprint $table) {
            $table->dropColumn(['coupons_issued_at', 'coupon_snapshot']);
        });
    }
};
