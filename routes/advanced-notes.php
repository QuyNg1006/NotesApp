<?php

use App\Http\Controllers\AdvancedNoteController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'throttle:30,1'])->prefix('advanced-notes')->group(function () {
    Route::view('/workspace', 'advanced-notes')->name('advanced.workspace');
    Route::get('/', [AdvancedNoteController::class, 'index']);
    Route::post('/', [AdvancedNoteController::class, 'store']);
    Route::get('/shared', [AdvancedNoteController::class, 'shared']);
    Route::get('/{note}', [AdvancedNoteController::class, 'show']);
    Route::patch('/{note}', [AdvancedNoteController::class, 'update']);
    Route::delete('/{note}', [AdvancedNoteController::class, 'destroy']);
    Route::put('/{note}/password', [AdvancedNoteController::class, 'setPassword']);
    Route::delete('/{note}/password', [AdvancedNoteController::class, 'removePassword']);
    Route::get('/{note}/shares', [AdvancedNoteController::class, 'shares']);
    Route::put('/{note}/shares', [AdvancedNoteController::class, 'share']);
    Route::delete('/{note}/shares/{recipient}', [AdvancedNoteController::class, 'revoke']);
});
