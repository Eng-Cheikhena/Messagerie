<?php

use Illuminate\Support\Facades\Route;
use Packages\Messenger\Http\Controllers\ConversationController;
use Packages\Messenger\Http\Controllers\MessageController;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/msg/conversation/{id}', [ConversationController::class, 'get']);
    Route::post('/msg/send', [MessageController::class, 'storeMessage']);
    Route::get('/msg/load-more/{conversationId}', [ConversationController::class, 'loadMore']);
    Route::post('/msg/mark-seen', [MessageController::class, 'markSeen'])->name('msg.markSeen');
    Route::post('/msg/mark-delivered', [MessageController::class, 'markDelivered'])->name('msg.markDelivered');

});
