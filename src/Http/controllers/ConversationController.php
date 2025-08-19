<?php

namespace Dcs\Messenger\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Dcs\Messenger\Models\Conversation;
use Dcs\Messenger\Models\MsgFilesType;
use Dcs\Messenger\Models\MsgMessage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;
use \Dcs\Admin\Models\SysUser;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;


class ConversationController extends Controller
{
    protected $user;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();

            if (!$this->user) {
                abort(403, 'Unauthorized');
            }

            return $next($request);
        });
    }

    public function get($crypted_id)
    {
        $id = Crypt::decrypt($crypted_id);
        $conversation = Conversation::findOrFail($id);

        // التأكد أن المستخدم جزء من المحادثة
        if (
            $this->user->id !== $conversation->sender_sys_user_id &&
            $this->user->id !== $conversation->receiver_sys_user_id
        ) {
            return response()->json(['error' => 'You are not part of this conversation.'], 403);
        }

        $messageId = request()->query('message_id');
        if ($messageId) {
            try {
                $messageId = Crypt::decrypt($messageId);
            } catch (\Exception $e) {
                $messageId = null;
            }
        }

        // الرسائل الغير مقروءة (من الطرف الآخر)
        $unreadMessages = $conversation->messages()
            ->where('from', '!=', $this->user->id)
            ->where(function ($query) {
                $query->whereNull('delivered_at')
                    ->orWhere('seen', false);
            })
            ->pluck('id')
            ->toArray();

        // تحديث الرسائل عند فتح المحادثة
        if (!empty($unreadMessages)) {
            if (config('dcs.messenger.use_seen') == 1) {
                $conversation->messages()
                    ->whereIn('id', $unreadMessages)
                    ->update([
                        'seen' => true,
                        'delivered_at' => now()
                    ]);
            } else {
                $conversation->messages()
                    ->whereIn('id', $unreadMessages)
                    ->update([
                        'delivered_at' => now()
                    ]);
            }
        }

        // جلب آخر 30 رسالة
        $messages = $conversation->messages()
            ->with('files')
            ->orderBy('created_at', 'desc')
            ->take(30)
            ->get()
            ->reverse()
            ->values();

        $gapCount = 0;

        // إذا كانت الرسالة المحددة غير موجودة في الـ 30 الأخيرة
        if ($messageId && !$messages->contains('id', $messageId)) {
            $specificMessage = $conversation->messages()
                ->with('files')
                ->where('id', $messageId)
                ->first();

            if ($specificMessage) {
                $messages->prepend($specificMessage);
                $oldestMessageIn30 = $messages->last();

                $gapCount = $conversation->messages()
                    ->where('created_at', '>', $specificMessage->created_at)
                    ->where('created_at', '<', $oldestMessageIn30->created_at)
                    ->count();
            }
        }

        // إعداد أيقونات الحالة
        $messages->map(function ($message) {
            if ($message->from === $this->user->id) {
                if ($message->seen) {
                    $message->status_icon = 'la-check-double';
                    $message->status_color = config('dcs.messenger.use_seen') == 1 ? 'text-primary' : 'text-secondary';
                } elseif ($message->delivered_at) {
                    $message->status_icon = 'la-check-double';
                    $message->status_color = 'text-secondary';
                } else {
                    $message->status_icon = 'la-check';
                    $message->status_color = 'text-muted';
                }
            } else {
                $message->status_icon = null;
                $message->status_color = null;
            }
            return $message;
        });

        $MimesFromDB = MsgFilesType::select('id', 'icon', 'mimes', 'Libelle')->get();
        $oldestMessageDate = optional($messages->first())->created_at;

        return view('messenger::conversations.get', [
            'conversation' => $conversation,
            'user' => $this->user,
            'messages' => $messages,
            'MimesFromDB' => $MimesFromDB,
            'gapCount' => $gapCount,
            'oldestMessageDate' => $oldestMessageDate,
            'messageId' => $messageId,
            'unreadMessageIds' => $unreadMessages // نرسلها للواجهة
        ]);
    }


    public function loadMore(Request $request, $conversationId)
    {
        $conversation = Conversation::findOrFail($conversationId);

        if (
            $this->user->id !== $conversation->sender_sys_user_id &&
            $this->user->id !== $conversation->receiver_sys_user_id
        ) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $beforeId = $request->input('before_id');

        $query = $conversation->messages()->with('files');

        if ($beforeId) {
            $query->where('id', '<', $beforeId); // نجلب رسائل أقدم من الرسالة الحالية
        }

        $messages = $query
            ->orderBy('created_at', 'desc')
            ->take(30)
            ->get()
            ->values();


        return response()->json($messages);
    }

    public function index(Request $request)
    {
        $search = strtolower($request->input('search'));

        $query = Conversation::where(function ($q) {
            $q->where('sender_id', $this->user->id)
                ->orWhere('receiver_id', $this->user->id);
        })
            ->with(['sender', 'receiver', 'messages.files.type'])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at');

        if ($search) {
            $query->where(function ($q2) use ($search) {
                $q2->whereHas('sender', function ($q) use ($search) {
                    $q->whereRaw('LOWER(name) LIKE ?', ["%$search%"])
                        ->orWhereRaw('LOWER(phone) LIKE ?', ["%$search%"]);
                })
                    ->orWhereHas('receiver', function ($q) use ($search) {
                        $q->whereRaw('LOWER(name) LIKE ?', ["%$search%"])
                            ->orWhereRaw('LOWER(phone) LIKE ?', ["%$search%"]);
                    });
            });
        }

        $conversations = $query->take(30)->get()
            ->map(function ($conv) {
                $conv->lastMessage = $conv->messages->sortByDesc('created_at')->first();
                $conv->unseenCount = $conv->messages
                    ->where('to', $this->user->id)
                    ->where('seen', false)
                    ->count();
                $lastMessage = $conv->lastMessage;
                if ($lastMessage && $lastMessage->from === $this->user->id) {
                    if ($lastMessage->seen) {
                        $lastMessage->status_icon = 'la-check-double';
                        $lastMessage->status_color = 'text-primary';
                    } elseif ($lastMessage->delivered_at) {
                        $lastMessage->status_icon = 'la-check-double';
                        $lastMessage->status_color = 'text-secondary';
                    } else {
                        $lastMessage->status_icon = 'la-check';
                        $lastMessage->status_color = 'text-muted';
                    }
                }
                return $conv;
            });

        // إذا الطلب Ajax → رجع JSON
        if (request()->ajax()) {
            return response()->json($conversations);
        }

        return view('messenger::conversations.index', [
            'user' => $this->user,
            'conversations' => $conversations,
        ]);
    }

    public function updateLastMessage(Request $request)
    {
        $conv = Conversation::findOrFail($request->conversationId);
        $conv->last_message_id = $request->lastMessageId;
        $conv->touch();
        $conv->save();
        return response()->json(['success' => true]);
    }


    public function loadMoreConversations(Request $request)
    {
        $lastDate = $request->input('last_created_at');
        $perPage = 30;

        $query = Conversation::where(function ($query) {
            $query->where('sender_id', $this->user->id)
                ->orWhere('receiver_id', $this->user->id);
        })
            ->with(['sender', 'receiver', 'messages.files.type'])
            ->withCount(['messages as last_message_date' => function ($query) {
                $query->select(DB::raw('MAX(created_at)'));
            }])
            ->orderByDesc('last_message_date');

        if ($lastDate) {
            $query->having('last_message_date', '<', Carbon::parse($lastDate)->subSeconds());
        }

        $conversations = $query->take($perPage)->get();

        $conversations->transform(function ($conv) {
            $conv->lastMessage = $conv->messages->sortByDesc('created_at')->first();
            $conv->unseenCount = $conv->messages
                ->where('to', $this->user->id)
                ->where('seen', false)
                ->count();

            return [
                'id' => Crypt::encrypt($conv->id),
                'sender' => [
                    'id' => $conv->sender->id,
                    'name' => $conv->sender->name,
                    'phone' => $conv->sender->phone,
                    'profile_photo' => $conv->sender->profile_photo_path,
                ],
                'receiver' => [
                    'id' => $conv->receiver->id,
                    'name' => $conv->receiver->name,
                    'phone' => $conv->receiver->phone,
                    'profile_photo' => $conv->receiver->profile_photo_path,
                ],
                'last_message' => $conv->lastMessage ? [
                    'id' => $conv->lastMessage->id,
                    'message' => $conv->lastMessage->message,
                    'created_at' => $conv->lastMessage->created_at,
                    'files' => $conv->lastMessage->files->map(function ($file) {
                        return [
                            'id' => $file->id,
                            'file_name' => $file->file_name,
                            'file_path' => $file->file_path,
                            'type' => $file->type ? [
                                'id' => $file->type->id,
                                'libelle' => $file->type->Libelle,
                                'icon' => $file->type->icon,
                            ] : null,
                        ];
                    }),
                ] : null,
                'unseen_count' => $conv->unseenCount,
            ];
        });

        return response()->json([
            'conversations' => $conversations->values()
        ]);
    }


    public function searchMessages(Request $request)
    {
        $query = strtolower($request->input('q'));
        $authId = Auth::id();

        $messages = MsgMessage::with(['sender', 'receiver', 'files', 'conversation'])
            ->where(function ($q2) use ($query) {
                $q2->whereRaw('LOWER(message) LIKE ?', ["%$query%"])
                    ->orWhereHas('files', function ($q3) use ($query) {
                        $q3->whereRaw('LOWER(file_name) LIKE ?', ["%$query%"]);
                    });
            })
            ->where(function ($q2) use ($authId) {
                $q2->where('from', $authId)
                    ->orWhere('to', $authId);
            })
            ->orderBy('created_at', 'desc')
            ->take(100)
            ->get();

        $messages->transform(function ($msg) use ($authId) {
            $msg->from_user = $msg->sender->name ?? '—';
            $msg->to_user = $msg->receiver->name ?? '—';

            // المستخدم الآخر
            $msg->other_user = $msg->from == $authId
                ? $msg->receiver
                : $msg->sender;

            // تشفير معرف الرسالة
            $msg->encrypted_id = Crypt::encrypt($msg->id);

            // تشفير معرف المحادثة
            $msg->encrypted_conversation_id = Crypt::encrypt($msg->msg_conversation_id);

            return $msg;
        });

        return response()->json($messages);
    }


    public function loadMoreUsers(Request $request)
    {
        $currentUserId = $this->user->id;
        $lastId = $request->input('last_id');
        $search = $request->input('search'); // النص الذي نبحث عنه
        $perPage = 30;

        $query = SysUser::where('id', '!=', $currentUserId)
            ->select('id', 'name', 'phone', 'profile_photo_path')
            ->orderByDesc('id');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($lastId && !$search) {
            $query->where('id', '<', $lastId);
        }

        $users = $query->take($perPage)->get();

        $hasMore = false;
        if (!$search) {
            $hasMore = SysUser::where('id', '!=', $currentUserId)
                ->where('id', '<', optional($users->last())->id)
                ->exists();
        }

        $users = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'profile_photo' => $user->profile_photo_path,
            ];
        });

        return response()->json([
            'users' => $users->values(),
            'has_more' => $hasMore,
        ]);
    }

    public function startConversation($userId)
    {
        $authUser = $this->user;

        // التحقق هل توجد محادثة بالفعل بين المستخدمين (في كلا الاتجاهين)
        $conversation = Conversation::where(function ($query) use ($authUser, $userId) {
            $query->where('sender_id', $authUser->id)
                ->where('receiver_id', $userId);
        })->orWhere(function ($query) use ($authUser, $userId) {
            $query->where('sender_id', $userId)
                ->where('receiver_id', $authUser->id);
        })->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'sender_id' => $authUser->id,
                'receiver_id' => $userId,
                'sender_sys_user_id' => $authUser->id, // أو القيمة الصحيحة حسب نظامك
                'receiver_sys_user_id' => $userId,     // أو القيمة الصحيحة حسب نظامك
            ]);
        }

        return redirect()->route('msg.conversation.get', Crypt::encrypt($conversation->id));
    }

    public function delete($cryptedId)
    {
        try {
            $id = Crypt::decrypt($cryptedId);
            $conversation = Conversation::findOrFail($id);

            foreach ($conversation->messages as $message) {
                $message->files()->delete();
                $message->delete();
            }

            $conversation->delete();

            return response()->json([
                'success' => true,
                'message' => __('messenger::text.delete_conversation_success')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function deleteMessage($cryptedId)
    {
        try {
            $id = Crypt::decrypt($cryptedId);
            $message = MsgMessage::findOrFail($id);

            if ($message->from !== $this->user->id) {
                return response()->json([
                    'success' => false,
                    'error' => __('messenger::text.delete_not_allowed')
                ], 403);
            }

            foreach ($message->files as $file) {
                $file->delete();
            }

            $message->delete();

            return response()->json([
                'success' => true,
                'id' => $id,
                'message' => __('messenger::text.delete_message_success')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}
