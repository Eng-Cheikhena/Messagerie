<?php

namespace Dcs\Messenger\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Dcs\Messenger\Models\Conversation;
use Dcs\Messenger\Models\MsgMessage;
use Dcs\Messenger\Events\NewMessageEvent;
use Dcs\Messenger\Models\MsgFilesType;
use Dcs\Messenger\Models\MsgMessagesFile;
use Dcs\Messenger\Events\MessageDeliveredEvent;
use Dcs\Messenger\Events\MessageSeenEvent;
use Dcs\Messenger\Events\MessageUnseen;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;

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


    public function getPendingMessages($conversationId)
    {
        $user = Auth::user();
        try {
            $conversationId = Crypt::decryptString($conversationId);

            $messages = MsgMessage::where('conversation_id', $conversationId)
                ->where('receiver_id', $user)
                ->whereNull('delivered_at')
                ->get();

            return response()->json($messages);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }



    public function storeMessage(Request $request)
    {
        $user = Auth::user();

        $selectedType = $request->input('selected_type');

        // إذا لم يتم تحديد نوع، نحاول تعيين نوع افتراضي إذا كانت الرسالة نصية فقط
        if (!$selectedType) {
            if ($request->has('message') && !$request->hasFile('files')) {
                $selectedType = 'document'; // افتراضي للنصوص
            } else {
                return response()->json(['error' => 'نوع الملف مطلوب.'], 422);
            }
        }

        $type = MsgFilesType::where('Libelle', $selectedType)->first();
        if (!$type) {
            return response()->json(['error' => 'نوع الملف غير صالح.'], 422);
        }

        // الميمات المسموحة لهذا النوع فقط
        $allowedMimes = collect(explode(',', $type->mimes))
            ->map(fn($mime) => trim($mime))
            ->unique()
            ->values()
            ->all();

        $data = $request->validate([
            'msg_conversation_id' => 'required|integer',
            'message' => 'nullable|string|max:1000',
            'selected_type' => 'required|string|in:image,document,audio',
            'files.*' => [
                'nullable',
                'file',
                'mimetypes:' . implode(',', $allowedMimes),
                'max:' . $type->max_size,
            ],
        ]);

        $conversation = Conversation::findOrFail($data['msg_conversation_id']);

        if (
            $user->id !== $conversation->sender_sys_user_id &&
            $user->id !== $conversation->receiver_sys_user_id
        ) {
            return response()->json(['error' => 'غير مصرح لك بإرسال هذه الرسالة.'], 403);
        }

        if (empty($data['message']) && !$request->hasFile('files')) {
            return response()->json(['error' => 'يجب كتابة رسالة أو إرفاق ملف.'], 422);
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

                $fileType = MsgFilesType::where('mimes', 'LIKE', "%$mime%")->first();
                $path = $file->store('msg_uploads', 'public');

                MsgMessagesFile::create([
                    'msg_message_id' => $message->id,
                    'file_name' => $originalName,
                    'file_location' => $path,
                    'file_size' => $size,
                    'file_extension' => $extension,
                    'msg_files_type_id' => $fileType?->id,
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
        event(new MessageUnseen($conversation->id, $message->to, $message));

        return response()->json([
            'id' => $message->id,
            'message' => $message->message,
            'created_at' => $message->created_at->toDateTimeString(),
            'from' => $message->from,
            'to' => $message->to,
            'files' => $filesData,
            'seen' => (bool)$message->seen,
            'delivered_at' => $message->delivered_at?->toDateTimeString(),
        ]);
    }
}
