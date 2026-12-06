<?php

use App\Enums\NoteColor;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * `clay` era a quinta cor transitória da #77. A M4 fixou quatro cores;
     * notas antigas passam a areia para continuarem legíveis.
     */
    public function up(): void
    {
        DB::table('notes')
            ->where('color', 'clay')
            ->update(['color' => NoteColor::Sand->value]);
    }

    /**
     * A normalização é intencionalmente irreversível: não é possível
     * distinguir as notas que eram `clay` depois de passarem a `sand`.
     */
    public function down(): void
    {
        //
    }
};
