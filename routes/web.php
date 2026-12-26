<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Coupons\CouponWalletController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MedalShelfController;
use App\Http\Controllers\Notes\NoteController as NotesController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\Panel\EbookOriginalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Purchases\PaymentProofController;
use App\Http\Controllers\Purchases\PurchaseController;
use App\Http\Controllers\Reader\EbookPageController;
use App\Http\Controllers\Reader\EbookReaderController;
use App\Http\Controllers\Reader\NoteController as ReaderNoteController;
use App\Http\Controllers\Reader\PageReadController;
use App\Http\Controllers\Reader\ReadingProgressController;
use App\Http\Controllers\Reviews\ReviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Spike\PdfSpikeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('/biblioteca', [CatalogController::class, 'index'])
    ->name('biblioteca.index');

Route::get('/biblioteca/medalhas', [MedalShelfController::class, 'index'])
    ->middleware('auth')
    ->name('library.medals');

Route::get('/biblioteca/{ebook:slug}', [CatalogController::class, 'show'])
    ->name('biblioteca.show');

Route::middleware('auth')->group(function () {
    Route::post('/biblioteca/{ebook:slug}/avaliacao', [ReviewController::class, 'store'])
        ->name('reviews.store');
    Route::patch('/avaliacoes/{review}', [ReviewController::class, 'update'])
        ->name('reviews.update');
    Route::delete('/avaliacoes/{review}', [ReviewController::class, 'destroy'])
        ->name('reviews.destroy');
});

Route::get('/termos', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privacidade', [LegalController::class, 'privacy'])->name('legal.privacy');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth'])->name('dashboard');

// Sem middleware auth: a degustação também serve visitantes.
Route::get('/leitor/{ebook}/paginas/{number}', [EbookPageController::class, 'show'])
    ->middleware('throttle:leitor-pagina')
    ->whereNumber('number')
    ->name('leitor.pagina');

// Ecrã do leitor. O conteúdo de cada página continua a ser servido por
// `leitor.pagina`; esta rota só entrega os metadados e o estado inicial.
Route::get('/leitor/{ebook}/{number?}', [EbookReaderController::class, 'show'])
    ->whereNumber('number')
    ->name('leitor.show');

if (app()->environment(['local', 'testing'])) {
    Route::get('/spike/pdf/{ebook}/{page}', [PdfSpikeController::class, 'show'])
        ->whereNumber('page')
        ->name('spike.pdf');
}

Route::middleware('auth')->group(function () {
    Route::post('/onboarding/{key}/dismiss', OnboardingController::class)
        ->name('onboarding.dismiss');

    Route::get('/minha-biblioteca', [LibraryController::class, 'index'])
        ->name('library.index');

    Route::get('/cupoes', CouponWalletController::class)
        ->name('coupons.index');

    Route::post('/favoritos/{ebook:slug}', [FavoriteController::class, 'store'])
        ->name('favorites.store');

    Route::delete('/favoritos/{ebook:slug}', [FavoriteController::class, 'destroy'])
        ->name('favorites.destroy');

    Route::post('/leitor/{ebook:slug}/progresso', [ReadingProgressController::class, 'store'])
        ->middleware('throttle:leitor-progresso')
        ->name('leitor.progresso');

    Route::post('/leitor/{ebook:slug}/paginas/{number}/visivel', [PageReadController::class, 'visible'])
        ->middleware('throttle:leitor-pagina')
        ->whereNumber('number')
        ->name('leitor.paginas.visivel');

    Route::post('/leitor/{ebook:slug}/paginas/{number}/lida', [PageReadController::class, 'store'])
        ->middleware('throttle:leitor-pagina')
        ->whereNumber('number')
        ->name('leitor.paginas.lida');

    Route::get('/painel/ebooks/{ebook}/original.pdf', [EbookOriginalController::class, 'show'])
        ->name('panel.ebooks.original');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/compras/{purchase}/comprovativos/{proof}', [PaymentProofController::class, 'show'])
        ->whereNumber('purchase')
        ->whereNumber('proof')
        ->name('purchases.proof');

    Route::post('/compras/{ebook:slug}', [PurchaseController::class, 'store'])
        ->name('purchases.store');

    Route::get('/compras/{purchase}', [PurchaseController::class, 'show'])
        ->whereNumber('purchase')
        ->name('purchases.show');

    Route::post('/compras/{purchase}/comprovativo', [PurchaseController::class, 'storeProof'])
        ->whereNumber('purchase')
        ->name('purchases.proofs.store');

    Route::post('/compras/{purchase}/cancelar', [PurchaseController::class, 'cancel'])
        ->whereNumber('purchase')
        ->name('purchases.cancel');

    Route::post('/leitor/{ebook}/notas', [ReaderNoteController::class, 'store'])
        ->name('leitor.notas.store');

    Route::patch('/leitor/{ebook}/notas/{note}', [ReaderNoteController::class, 'update'])
        ->whereNumber('note')
        ->name('leitor.notas.update');

    Route::delete('/leitor/{ebook}/notas/{note}', [ReaderNoteController::class, 'destroy'])
        ->whereNumber('note')
        ->name('leitor.notas.destroy');

    Route::get('/notas', [NotesController::class, 'index'])->name('notes.index');
    Route::post('/notas', [NotesController::class, 'store'])->name('notes.store');
    Route::patch('/notas/{note}', [NotesController::class, 'update'])
        ->whereNumber('note')
        ->name('notes.update');
    Route::delete('/notas/{note}', [NotesController::class, 'destroy'])
        ->whereNumber('note')
        ->name('notes.destroy');
});

require __DIR__.'/auth.php';
