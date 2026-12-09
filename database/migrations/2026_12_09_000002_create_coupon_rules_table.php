<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('minimum_medal_id')->constrained('medals')->restrictOnDelete();
            $table->unsignedTinyInteger('percentage');
            $table->unsignedInteger('valid_days');
            $table->boolean('active')->default(false);
            $table->timestamps();

            $table->index(['active', 'minimum_medal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_rules');
    }
};
