<?php

use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\ShortRedirectController;
use App\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/servicios', [PublicPortalController::class, 'servicesIndex'])->name('services.index');
Route::get('/servicios/{slug}', [PublicPortalController::class, 'service'])->name('services.show');
Route::get('/capacitaciones', [PublicPortalController::class, 'trainingsIndex'])->name('training.index');
Route::get('/capacitaciones/{slug}', [PublicPortalController::class, 'training'])->name('training.show');
Route::get('/noticias', [PublicPortalController::class, 'newsIndex'])->name('news.index');
Route::get('/noticias/{slug}', [PublicPortalController::class, 'newsItem'])->name('news.show');
Route::get('/campanas', [PublicPortalController::class, 'campaignsIndex'])->name('campaigns.index');
Route::get('/campanas/{slug}', [PublicPortalController::class, 'campaign'])->name('campaigns.show');
Route::get('/galeria', [PublicPortalController::class, 'galleryIndex'])->name('gallery.index');
Route::get('/transparencia', [PublicPortalController::class, 'transparency'])->name('transparency.index');
Route::get('/preguntas-frecuentes', [PublicPortalController::class, 'faqIndex'])->name('faq.index');
Route::get('/nosotros', [PublicPortalController::class, 'about'])->name('about.show');
Route::get('/alarmas-comunitarias', [PublicPortalController::class, 'community'])->name('community.page');
Route::get('/alerta-global', [PublicPortalController::class, 'alertaGlobal'])->name('app.page');
Route::get('/pagina/{slug}', [PublicPortalController::class, 'page'])->name('pages.show');
Route::get('/contacto', [PublicPortalController::class, 'contact'])->name('contact.show');
Route::get('/soporte', [SupportController::class, 'show'])->name('support.show');
Route::post('/soporte', [SupportController::class, 'store'])->middleware('throttle:20,1')->name('support.store');
Route::get('/preregistro', [PublicPortalController::class, 'preregistration'])->name('preregistration');
Route::get('/sitemap.xml', [PublicPortalController::class, 'sitemap'])->name('sitemap');
Route::get('/r/{slug}', ShortRedirectController::class)->where('slug', '[A-Za-z0-9_-]+')->name('short-redirect');

require __DIR__.'/auth.php';
