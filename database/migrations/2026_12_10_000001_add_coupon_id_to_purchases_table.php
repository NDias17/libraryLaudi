<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            // A compra guarda o cupão usado como parte do seu snapshot. A
            // reserva activa continua a viver em `coupons.purchase_id`.
            $table->foreignId('coupon_id')
                ->nullable()
                ->after('final_price_kz')
                ->constrained('coupons')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
        });
    }
};
