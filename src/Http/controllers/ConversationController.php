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
            ->take(10)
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

    public function chat(Request $request)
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

        $totalCount = $query->count();

        $conversations = $query->take(20)->get()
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

        if ($request->ajax()) {
            return response()->json([
                'conversations' => $conversations,
                'has_more' => $totalCount > 20,
            ]);
        }

        return view('messenger::conversations.chat', [
            'user' => $this->user,
            'conversations' => $conversations,
            'hasMoreConversations' => $totalCount > 20,
        ]);
    }

    public function conv($crypted_id)
    {
        $id = Crypt::decrypt($crypted_id);
        $conversation = Conversation::findOrFail($id);

        if (
            $this->user->id !== $conversation->sender_sys_user_id &&
            $this->user->id !== $conversation->receiver_sys_user_id
        ) {
            return response()->json(['error' => 'You are not part of this conversation.'], 403);
        }

        $messageId = request()->query('message_id');
        $decryptedMessageId = null;

        if ($messageId) {
            try {
                $decryptedMessageId = Crypt::decrypt($messageId);
            } catch (\Exception $e) {
                $decryptedMessageId = null;
            }
        }

        // ✅ جلب آخر 30 رسالة
        $messages = $conversation->messages()
            ->with('files')
            ->orderBy('created_at', 'desc')
            ->take(30)
            ->get()
            ->reverse()
            ->values();

        $gapCount = 0;

        // ✅ التحقق من وجود الرسالة المطلوبة
        if ($decryptedMessageId) {
            $messageExists = $messages->contains('id', $decryptedMessageId);

            if (!$messageExists) {
                // ✅ الرسالة ليست في آخر 30 رسالة - نجلبها ونضيفها
                $specificMessage = $conversation->messages()
                    ->with('files')
                    ->where('id', $decryptedMessageId)
                    ->first();

                if ($specificMessage) {
                    // ✅ إضافة الرسالة في بداية المجموعة
                    $messages->prepend($specificMessage);

                    // ✅ أول رسالة من الـ30 الأصلية (الآن في الموقع 1 بعد prepend)
                    $oldestMessageIn30 = $messages->get(1);

                    if ($oldestMessageIn30) {
                        // ✅ حساب الرسائل بين الرسالة المبحوث عنها وأقدم رسالة من الـ30
                        $gapCount = $conversation->messages()
                            ->where('created_at', '>', $specificMessage->created_at)
                            ->where('created_at', '<', $oldestMessageIn30->created_at)
                            ->count();
                    }
                }
            }
            // ✅ إذا كانت الرسالة موجودة في الـ30، gapCount يبقى 0
        }

        // ✅ إضافة حالة الرسائل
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

        $oldestMessageDate = optional($messages->first())->created_at;

        return view('messenger::conversations.chat_window', [
            'conversation' => $conversation,
            'user' => $this->user,
            'messages' => $messages,
            'MimesFromDB' => MsgFilesType::select('id', 'icon', 'mimes', 'Libelle')->get(),
            'oldestMessageDate' => $oldestMessageDate,
            'messageId' => $decryptedMessageId,
            'gapCount' => $gapCount
        ]);
    }

    public function loadMoreConversations(Request $request)
    {
        $lastDate = $request->input('last_created_at');
        $perPage = 10;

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
            $msg->real_id = $msg->id;
            $msg->encrypted_id = Crypt::encrypt($msg->id);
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
            ->select('id', 'name', 'email', 'phone', 'profile_photo_path')
            ->orderByDesc('id');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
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
                'email' => $user->email,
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

        $conversation = Conversation::where(function ($query) use ($authUser, $userId) {
            $query->where('sender_id', $authUser->id)
                ->where('receiver_id', $userId);
        })->orWhere(function ($query) use ($authUser, $userId) {
            $query->where('sender_id', $userId)
                ->where('receiver_id', $authUser->id);
        })->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'sender_id'          => $authUser->id,
                'receiver_id'        => $userId,
                'sender_sys_user_id' => $authUser->id,
                'receiver_sys_user_id' => $userId,
            ]);
        }

        $messages = $conversation->messages()
            ->with('files')
            ->orderBy('created_at', 'desc')
            ->take(30)
            ->get()
            ->reverse()
            ->values();

        if (request()->ajax()) {
            return view('messenger::conversations.chat_window', [
                'conversation' => $conversation,
                'user'         => $authUser,
                'messages'     => $messages,
                'MimesFromDB'  => MsgFilesType::select('id', 'icon', 'mimes', 'Libelle')->get(),
            ]);
        }

        // ✅ إذا مش Ajax → اعمل redirect إلى conv() مع الـ id مشفر
        return redirect()->route('msg.myConversations', [
            'crypted_id' => Crypt::encrypt($conversation->id),
        ]);
    }

    public function getConversation($conversationId)
    {
        try {
            $conv = Conversation::with(['sender', 'receiver', 'messages.files.type'])
                ->findOrFail($conversationId);

            if ($conv->sender_id !== $this->user->id && $conv->receiver_id !== $this->user->id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $otherUser = $conv->sender_id == $this->user->id ? $conv->receiver : $conv->sender;

            // آخر رسالة
            $conv->lastMessage = $conv->messages->sortByDesc('created_at')->first();

            // عدد الغير مقروءة
            $conv->unseenCount = $conv->messages
                ->where('to', $this->user->id)
                ->where('seen', false)
                ->count();

            $conv->cryptedId = Crypt::encrypt($conv->id);

            // تجهيز بيانات المستخدم الآخر
            $photo = $otherUser->profile_photo_path;
            $isExternal = $photo && Str::startsWith($photo, ['http://', 'https://']);
            $photoUrl = $photo ? ($isExternal ? $photo : asset('storage/' . $photo)) : null;

            $initials = null;
            $bgColor = null;
            if (!$photoUrl) {
                $initials = strtoupper(Str::substr($otherUser->name, 0, 2));
                $colors = ['#FF5733', '#33C3FF', '#8E44AD', '#FFC300', '#28B463', '#FF33A8'];
                $bgColor = $colors[$otherUser->id % count($colors)];
            }

            $conv->otherUser = [
                'id' => $otherUser->id,
                'name' => $otherUser->name,
                'phone' => $otherUser->phone,
                'profile_photo_url' => $photoUrl,
                'initials' => $initials,
                'bgColor' => $bgColor,
            ];

            // معاينة الرسالة
            $messagePreview = '';
            $messageIcon = '';
            $lastMessage = $conv->lastMessage;

            if ($lastMessage) {
                $msgText = $lastMessage->message ? strtolower($lastMessage->message) : '';
                $messagePreview = $msgText ? Str::limit($msgText, 10, '...') : '';

                if (!$messagePreview && $lastMessage->files->isNotEmpty()) {
                    $file = $lastMessage->files->first();
                    $type = $file->type;
                    $colorClass = $lastMessage->status_color ?? 'text-secondary';
                    $messageIcon = $type
                        ? '<i class="' . e($type->icon) . ' ' . $colorClass . '" title="' . e($type->Libelle) . '"></i>'
                        : '<i class="fa fa-file ' . $colorClass . '" title="File"></i>';
                }
            }

            $conv->messagePreview = $messagePreview;
            $conv->messageIcon = $messageIcon;

            return response()->json($conv);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function markMessagesSeen($conversationId)
    {
        try {
            if (!is_numeric($conversationId)) {
                $conversationId = Crypt::decrypt($conversationId);
            }

            $conversation = Conversation::with('messages')
                ->findOrFail($conversationId);

            if ($conversation->sender_id !== $this->user->id && $conversation->receiver_id !== $this->user->id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $conversation->messages()
                ->where('to', $this->user->id)
                ->where('seen', false)
                ->update([
                    'delivered_at' => now(),
                    'seen' => 1,
                ]);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
