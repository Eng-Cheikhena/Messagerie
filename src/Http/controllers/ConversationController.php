<?php

namespace Packages\Messenger\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Packages\Messenger\Models\Conversation;
use Packages\Messenger\Models\MsgFilesType;
use Packages\Messenger\Models\MsgMessage;
use Illuminate\Support\Str;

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

    public function get($id)
    {
        $conversation = Conversation::findOrFail($id);

        if (
            $this->user->id !== $conversation->sender_sys_user_id &&
            $this->user->id !== $conversation->receiver_sys_user_id
        ) {
            return response()->json(['error' => 'You are not part of this conversation.'], 403);
        }

        $messages = $conversation->messages()
            ->with('files')
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get()
            ->reverse()
            ->values();

        $messages->map(function ($message) {
            if ($message->from === $this->user->id) {
                if ($message->seen) {
                    $message->status_icon = 'fa-check-double';
                    $message->status_color = config('dcs.messenger.use_seen') == 1 ? 'text-primary' : 'text-secondary';
                } elseif ($message->delivered_at) {
                    $message->status_icon = 'fa-check-double';
                    $message->status_color = 'text-secondary';
                } else {
                    $message->status_icon = 'fa-check';
                    $message->status_color = 'text-muted';
                }
            } else {
                $message->status_icon = null;
                $message->status_color = null;
            }
            return $message;
        });

        $MimesFromDB = MsgFilesType::select('id', 'icon', 'mimes', 'Libelle')->get();
        return view('messenger::conversations.get', [
            'conversation' => $conversation,
            'user' => $this->user,
            'messages' => $messages,
            'MimesFromDB' => $MimesFromDB,
        ]);
    }


    public function loadMore(Request $request, $conversationId)
    {
        $offset = $request->input('offset', 0);
        $conversation = Conversation::findOrFail($conversationId);

        if (
            $this->user->id !== $conversation->sender_sys_user_id &&
            $this->user->id !== $conversation->receiver_sys_user_id
        ) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $messages = $conversation->messages()
            ->with('files')
            ->orderBy('created_at', 'desc')
            ->skip($offset)
            ->take(100)
            ->get()
            ->reverse()
            ->values();

        $messages->map(function ($message) {
            if ($message->from === $this->user->id) {
                if ($message->seen) {
                    $message->status_icon = 'fa-check-double';
                    $message->status_color = config('dcs.messenger.use_seen') == 1 ? 'text-primary' : 'text-secondary';
                } elseif ($message->delivered_at) {
                    $message->status_icon = 'fa-check-double';
                    $message->status_color = 'text-secondary';
                } else {
                    $message->status_icon = 'fa-check';
                    $message->status_color = 'text-muted';
                }
            } else {
                $message->status_icon = null;
                $message->status_color = null;
            }
            return $message;
        });

        return response()->json($messages);
    }
}
