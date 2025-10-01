<?php

use Illuminate\Support\Facades\Broadcast;
use Dcs\Messenger\Models\Conversation;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Presence channel for chat
Broadcast::channel('chat.{conversationId}', function ($user, $conversationId) {
    $conversation = Conversation::where('id', $conversationId)
        ->where(function ($query) use ($user) {
            $query->where('sender_sys_user_id', $user->id)
                ->orWhere('receiver_sys_user_id', $user->id);
        })
        ->exists();

    return $conversation ? ['id' => $user->id, 'name' => $user->name] : false;
});


Broadcast::channel('user.sender.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});


Broadcast::channel('user.receiver.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
