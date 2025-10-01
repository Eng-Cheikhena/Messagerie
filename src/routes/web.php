<?php

use Illuminate\Support\Facades\Route;
use Dcs\Messenger\Http\Controllers\ConversationController;
use Dcs\Messenger\Http\Controllers\MessageController;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/msg/conversations', [ConversationController::class, 'index'])->name('msg.conversations.index');
    Route::get('/msg/available-users', [ConversationController::class, 'availableUsers'])
        ->name('msg.conversation.availableUsers');
    Route::get('/msg/messages/search', [ConversationController::class, 'searchMessages'])->name('msg.messages.search');
    Route::get('/msg/conversation/start/{userId}', [ConversationController::class, 'startConversation'])
        ->name('msg.conversation.start');
    Route::get('/msg/conversation/{crypted_id}', [ConversationController::class, 'get'])->name('msg.conversation.get');
    Route::post('/msg/send', [MessageController::class, 'storeMessage'])->name('msg.conversation.send');
    Route::get('/msg/load-more/{conversationId}', [ConversationController::class, 'loadMore']);
    Route::get('/msg/load-between/{conversationId}', [ConversationController::class, 'loadMoreBetween']);
    Route::post('/msg/mark-seen', [MessageController::class, 'markSeen'])->name('msg.markSeen');
    Route::post('/msg/mark-delivered', [MessageController::class, 'markDelivered'])->name('msg.markDelivered');
    Route::get('msg/conversations/load-more-conversation', [ConversationController::class, 'loadMoreConversations'])->name('msg.conversation.loadmore');
    Route::get('msg/load-more-users', [ConversationController::class, 'loadMoreUsers'])->name('msg.load.more.users');
    Route::get('/msg/pending/msg/conversations?search/{conversationId}', [MessageController::class, 'getPendingMessages']);
    Route::get('/msg/search-users', [MessageController::class, 'searchUsers'])->name('msg.search-users');
    Route::delete('/msg/conversation/delete/{id}', [ConversationController::class, 'delete'])->name('msg.conversation.delete');
    Route::delete('msg/message/delete/{id}', [ConversationController::class, 'deleteMessage'])
        ->name('message.delete');
    Route::get('/msg/chat', [ConversationController::class, 'chat'])->name('myConversations');
    Route::get('/msg/chat/{crypted_id}', [ConversationController::class, 'conv'])->name('msg.myConversations');
    Route::get('/msg/conv/{conversationId}', [ConversationController::class, 'getConversation'])
        ->name('msg.getConversation');
    Route::post('/msg/conversation/mark-seen/{conversation}', [ConversationController::class, 'markMessagesSeen'])
    ->name('msg.conversation.markSeen');
});

