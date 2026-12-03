<?php
use App\Http\Controllers\NoteController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\NoteImageController;
use Illuminate\Support\Facades\Route;
Route::middleware(['auth',\App\Http\Middleware\EnsureNotesUser::class,'throttle:120,1'])->prefix('api')->group(function () {
    Route::get('session', fn (\Illuminate\Http\Request $request) => response()->json(['user_id'=>$request->user()->id,'csrf'=>csrf_token()])->header('Cache-Control','no-store'));
    Route::get('notes',[NoteController::class,'index']);
    Route::post('notes',[NoteController::class,'store']);
    Route::get('notes/{note}',[NoteController::class,'show']);
    Route::patch('notes/{note}',[NoteController::class,'update']);
    Route::delete('notes/{note}',[NoteController::class,'destroy']);
    Route::patch('notes/{note}/pin',[NoteController::class,'pin']);
    Route::get('tags',[TagController::class,'index']);
    Route::post('tags',[TagController::class,'store']);
    Route::patch('tags/{tag}',[TagController::class,'update']);
    Route::delete('tags/{tag}',[TagController::class,'destroy']);
    Route::put('notes/{note}/tags',[TagController::class,'sync']);
    Route::post('notes/{note}/images',[NoteImageController::class,'store']);
    Route::get('notes/{note}/images/{image}',[NoteImageController::class,'show']);
    Route::delete('notes/{note}/images/{image}',[NoteImageController::class,'destroy']);
});
