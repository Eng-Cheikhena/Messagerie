<?php

namespace Packages\Messenger\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Packages\Messenger\Models\Conversation;
use Packages\Messenger\Models\MsgMessage;
use Packages\Messenger\Events\NewMessageEvent;
use Packages\Messenger\Models\MsgFilesType;
use Packages\Messenger\Models\MsgMessagesFile;
use Packages\Messenger\Events\MessageDeliveredEvent;
use Packages\Messenger\Events\MessageSeenEvent;
use Illuminate\Support\Facades\Log;

class MessageController extends Controller
{

    public function markDelivered(Request $request)
    {
        $message = MsgMessage::findOrFail($request->input('message_id'));

        if ($message->delivered_at === null) {
            $message->update(['delivered_at' => now()]);
            broadcast(new MessageDeliveredEvent($message));
            logger('📡 message.delivered broadcasted for msg: ' . $message->id);
        }

        return response()->json(['status' => 'delivered']);
    }

    public function markSeen(Request $request)
    {
        $message = MsgMessage::findOrFail($request->input('message_id'));

        if ($message->senn === null) {
            $message->update(['seen' => true]);
            broadcast(new MessageSeenEvent($message));
            logger('📡 message.delivered broadcasted for msg: ' . $message->id);
        }

        return response()->json(['status' => 'seen']);
    }

    public function storeMessage(Request $request)
    {
        $user = Auth::user();

        $allowedMimes = MsgFilesType::pluck('mimes')
            ->flatMap(function ($mimes) {
                return explode(',', $mimes);
            })
            ->map(function ($mime) {
                return trim($mime);
            })
            ->unique()
            ->values()
            ->all();

        $data = $request->validate([
            'msg_conversation_id' => 'required|integer',
            'message' => 'nullable|string|max:1000',
            'files.*' => 'nullable|file|mimetypes:' . implode(',', $allowedMimes) . '|max:10240',
        ]);

        $conversation = Conversation::findOrFail($data['msg_conversation_id']);

        if (
            $user->id !== $conversation->sender_sys_user_id &&
            $user->id !== $conversation->receiver_sys_user_id
        ) {
            return response()->json(['error' => 'Unauthorized sender.'], 403);
        }

        if (empty($data['message']) && !$request->hasFile('files')) {
            return response()->json(['error' => 'You must send a message or upload at least one file.'], 422);
        }

        $data['from'] = $user->id;
        $data['to'] = ($user->id === $conversation->sender_sys_user_id)
            ? $conversation->receiver_sys_user_id
            : $conversation->sender_sys_user_id;

        $message = MsgMessage::create($data);

        $filesData = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $originalName = $file->getClientOriginalName();
                $extension = $file->getClientOriginalExtension();
                $size = $file->getSize();
                $mime = $file->getMimeType();

                $type = MsgFilesType::where('mimes', 'LIKE', "%$mime%")->first();
                $path = $file->store('msg_uploads', 'public');

                MsgMessagesFile::create([
                    'msg_message_id' => $message->id,
                    'file_name' => $originalName,
                    'file_location' => $path,
                    'file_size' => $size,
                    'file_extension' => $extension,
                    'msg_files_type_id' => $type ? $type->id : null,
                    'file_mime' => $mime,
                ]);

                $filesData[] = [
                    'file_name' => $originalName,
                    'file_location' => $path,
                    'mime' => $mime,
                    'file_url' => asset('storage/' . $path),
                    'type' => $mime,
                ];
            }
        }

        $message->load('files');

        broadcast(new NewMessageEvent($message));

        return response()->json([
            'id' => $message->id,
            'message' => $message->message,
            'created_at' => $message->created_at->toDateTimeString(),
            'from' => $message->from,
            'to' => $message->to,
            'files' => $filesData,
            'seen' => (bool)$message->seen,
            'delivered_at' => $message->delivered_at ? $message->delivered_at->toDateTimeString() : null,
        ]);
    }

    public function markAsSeen(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'msg_conversation_id' => 'required|integer',
        ]);

        $conversationId = $request->msg_conversation_id;

        $messages = MsgMessage::where('msg_conversation_id', $conversationId)
            ->where('to', $user->id)
            ->whereNull('seen')
            ->get();

        foreach ($messages as $message) {
            $message->seen = true;
            $message->save();

            broadcast(new MessageSeenEvent($message));
        }

        return response()->json(['status' => 'seen updated']);
    }
}
