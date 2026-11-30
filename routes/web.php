<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Reader\EbookPageController;
use App\Http\Controllers\Spike\PdfSpikeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth'])->name('dashboard');

// Sem middleware auth: a degustação também serve visitantes.
Route::get('/leitor/{ebook}/paginas/{number}', [EbookPageController::class, 'show'])
    ->middleware('throttle:leitor-pagina')
    ->whereNumber('number')
    ->name('leitor.pagina');
if (app()->environment(['local', 'testing'])) {
    Route::get('/spike/pdf/{ebook}/{page}', [PdfSpikeController::class, 'show'])
        ->whereNumber('page')
        ->name('spike.pdf');
}

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
