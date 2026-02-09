<?php

use Illuminate\Support\Facades\Route;
use OpenAI\Laravel\Facades\OpenAI;
use App\Http\Controllers\FaceRecognitionController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/ai/test', function () {
    try {
        $result = OpenAI::chat()->create([
            'model' => 'gpt-4-turbo-preview',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a helpful Laravel assistant.'],
                ['role' => 'user', 'content' => 'Explain Laravel in exactly 3 sentences. Be encouraging!'],
            ],
        ]);

        $response = $result->choices[0]->message->content;

        return response()->json([
            'success' => true,
            'response' => $response,
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
        ], 500);
    }
});


Route::get('/face-recognition', [FaceRecognitionController::class, 'index'])->name('face.index');
Route::post('/face-recognition/register', [FaceRecognitionController::class, 'register'])->name('face.register');
Route::post('/face-recognition/verify', [FaceRecognitionController::class, 'verify'])->name('face.verify');

// AI Avatar Routes
Route::get('/avatar', [App\Http\Controllers\AvatarController::class, 'index'])->name('avatar.index');
Route::post('/avatar/generate', [App\Http\Controllers\AvatarController::class, 'generate'])->name('avatar.generate');
