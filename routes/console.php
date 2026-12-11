<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Uma compra que não recebe comprovativo dentro do prazo é cancelada e o
// cupão reservado volta a ficar disponível (ou expirado, se já passou).
Schedule::command('purchases:expire')->everyMinute()->withoutOverlapping();

Schedule::command('backup:create')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->onFailure(fn () => report(new RuntimeException('A tarefa agendada de backup falhou.')));
