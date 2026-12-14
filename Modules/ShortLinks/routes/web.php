<?php

use Illuminate\Support\Facades\Route;
use Modules\ShortLinks\Http\Controllers\ChannelController;
use Modules\ShortLinks\Http\Controllers\LinkController;
use Modules\ShortLinks\Http\Controllers\QrController;
use Modules\ShortLinks\Http\Controllers\RedirectController;
use Modules\ShortLinks\Http\Controllers\StatsController;

// Mismo grupo de middleware que el panel (routes/web.php).
Route::middleware(['auth', 'xss', 'Setting', 'verified', '2fa', 'verified_phone', 'Upload'])
    ->prefix('shortlinks')->name('shortlinks.')->group(function () {
        // No "/": la landing {lang?} de routes/web.php atrapa "shortlinks" a secas.
        Route::get('panel', [StatsController::class, 'dashboard'])->name('dashboard');
        Route::get('stats', [StatsController::class, 'index'])->name('stats.index');
        Route::get('stats/{link}', [StatsController::class, 'show'])->name('stats.show');
        Route::get('stats/{link}/export', [StatsController::class, 'export'])->name('stats.export');
        Route::post('stats/{link}/reset', [StatsController::class, 'reset'])->name('stats.reset');
        Route::resource('channels', ChannelController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
        Route::resource('links', LinkController::class)->except(['create', 'show']);
        Route::post('links/{link}/archive', [LinkController::class, 'archive'])->name('links.archive');
        Route::post('qrs/preview', [QrController::class, 'preview'])->name('qrs.preview');
        Route::resource('qrs', QrController::class)->except(['show']);
        Route::get('qrs/{qr}/svg', [QrController::class, 'svg'])->name('qrs.svg');
        Route::get('qrs/{qr}/print', [QrController::class, 'print'])->name('qrs.print');
        Route::post('qrs/{qr}/duplicate', [QrController::class, 'duplicate'])->name('qrs.duplicate');
    });

// Públicas: redirección y desbloqueo con contraseña (limitado contra fuerza bruta).
Route::get('s/{alias}', [RedirectController::class, 'show'])->name('shortlinks.go');
Route::post('s/{alias}', [RedirectController::class, 'unlock'])->middleware(['xss', 'throttle:10,1'])->name('shortlinks.unlock');
