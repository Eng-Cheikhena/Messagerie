@extends('messenger::layout')

@section('page-title', __('messenger::text.mesconversations'))

@section('page-content')
    <button id="toggle-dark-mode">🌙/☀️</button>
    <div class="container mt-4">
        <h3 class="mb-4">{{ trans('messenger::text.mesconversations') }}</h3>

        <div class="position-relative mb-3">
            <input type="text" class="form-control pe-5" id="conversationSearchInput"
                placeholder="{{ trans('messenger::text.placeholder_search_conversations') }}">
            <button id="clearConversationSearch"
                class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-2 border-0 bg-transparent text-muted"
                style="z-index: 1;" title=" {{ trans('messenger::text.delete_button') }}" type="button">
                <i class="la la-times-circle fs-5"></i>
            </button>
        </div>

        <!-- زر دائري لإظهار قائمة المستخدمين -->
        <button class="btn btn-success rounded-circle position-fixed" id="openUserModal"
            title="{{ __('messenger::text.open_user_modal') }}"
            style="bottom: 30px; right: 30px; width: 60px; height: 60px; z-index: 1050; font-size: 24px;">
            +
        </button>


        <!-- Modal لعرض المستخدمين -->
        <div class="modal fade" id="usersModal" tabindex="-1" aria-labelledby="usersModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="usersModalLabel"> {{ trans('messenger::text.available_users') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>
                    <div class="modal-body">
                        <input type="text" class="form-control mb-3" id="userSearchInput"
                            placeholder="{{ trans('messenger::text.placeholder_search_users') }}">
                        <div id="usersList">
                            <p>{{ trans('messenger::text.load_users') }}</p>
                        </div>
                        <div id="loadMoreUsersWrapper" class="text-center mt-3 d-none">
                            <button id="loadMoreUsers" class="btn btn-outline-primary">
                                {{ trans('messenger::text.load_more_users') }}
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        @if ($conversations->isEmpty())
            <div class="alert alert-info">
                {{ __('messenger::text.no_conversations') }}
            </div>
        @else
            <div class="list-group" id="conversationList">
                @foreach ($conversations as $conv)
                    @php
                        $otherUser = $conv->sender->id === $user->id ? $conv->receiver : $conv->sender;
                        $lastMessage = $conv->lastMessage;

                        $messageText = '';
                        if ($lastMessage && !empty($lastMessage->message)) {
                            $messageText = strtolower($lastMessage->message);
                        }

                        $fileNames = '';
                        if ($lastMessage && $lastMessage->files->isNotEmpty()) {
                            $fileNames = strtolower($lastMessage->files->pluck('file_name')->implode(' '));
                        }

                        $messagePreview = $messageText ? \Illuminate\Support\Str::limit($messageText, 10, '...') : '';

                        $messageIcon = '';
                        if (!$messagePreview && $lastMessage?->files->isNotEmpty()) {
                            $file = $lastMessage->files->first();
                            $type = $file->type;
                            $colorClass = $lastMessage->status_color ?? 'text-secondary';
                            $messageIcon = $type
                                ? '<i class="' .
                                    e($type->icon) .
                                    ' ' .
                                    $colorClass .
                                    '" title="' .
                                    e($type->Libelle) .
                                    '"></i>'
                                : '<i class="fa fa-file ' .
                                    $colorClass .
                                    '" title="' .
                                    e(trans('messenger::text.unknown_file')) .
                                    '"></i>';
                        }

                        $photo = $otherUser->profile_photo_path;
                        $isExternal = Str::startsWith($photo, ['http://', 'https://']);
                        $photoUrl = $photo
                            ? ($isExternal
                                ? $photo
                                : asset('storage/' . $photo))
                            : asset('assets/images/dcs.jfif');
                        $crypted_conv_id = \Crypt::encrypt($conv->id);
                    @endphp

                    <a href="{{ route('msg.conversation.get', $crypted_conv_id) }}"
                        class="list-group-item list-group-item-action conversation-item" data-id="{{ $crypted_conv_id }}"
                        data-real-id="{{ $conv->id }}" data-last-message-id="{{ optional($lastMessage)->id ?? 0 }}"
                        data-last-message-date="{{ optional($lastMessage)->created_at }}"
                        data-name="{{ strtolower($otherUser->name ?? '') }}"
                        data-phone="{{ strtolower($otherUser->phone ?? '') }}" data-message="{{ $messageText }}"
                        data-file="{{ $fileNames }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center" style="margin-inline-end:8px;">
                                <img src="{{ $photoUrl }}" alt="صورة {{ $otherUser->name }}"
                                    class="rounded-circle me-3" style="width: 50px; height: 50px; object-fit: cover;">
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong>{{ $otherUser->name }}</strong>
                                    <small class="text-muted dynamic-time"
                                        data-timestamp="{{ optional($lastMessage?->created_at)->toIso8601String() }}"
                                        title="{{ optional($lastMessage?->created_at)->toDateTimeString() }}">
                                        ...
                                    </small>
                                </div>

                                <div class="text-muted small text-truncate" style="max-width: 100%;">
                                    @if ($lastMessage)
                                        @if ($lastMessage->status_icon)
                                            <i
                                                class="las {{ $lastMessage->status_icon }} {{ $lastMessage->status_color }}"></i>
                                        @endif

                                        @if ($messagePreview)
                                            {{ $messagePreview }}
                                        @elseif ($messageIcon)
                                            {!! $messageIcon !!}
                                        @else
                                            <em>{{ __('messenger::text.no_message') }}</em>
                                        @endif
                                    @else
                                        <em>{{ __('messenger::text.no_message') }}</em>
                                    @endif
                                </div>
                            </div>
                            @if ($conv->unseenCount > 0)
                                <span class="badge bg-success rounded-pill align-self-center"
                                    aria-label="{{ trans('messenger::text.unread_messages', ['count' => $conv->unseenCount]) }}"
                                    title="{{ trans('messenger::text.unread_messages', ['count' => $conv->unseenCount]) }}">
                                    {{ $conv->unseenCount }}
                                </span>
                                <audio id="notificationSound" preload="auto">
                                    <source src="{{ asset('storage/sounds/my-notification.wav') }}" type="audio/wav">
                                </audio>
                            @endif
                            <form method="POST" class="delete-conversation-form" data-id="{{ $crypted_conv_id }}"
                                style="margin-left: 10px;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0"
                                    title="{{ __('messenger::text.delete_conversation_success') }}"
                                    aria-label="{{ __('messenger::text.delete_conversation_success') }}">
                                    <i class="las la-trash-alt la-lg"></i>
                                </button>
                            </form>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

    </div>
    <div class="text-center mt-3">
        <button id="loadMoreConversationsBtn" class="btn btn-sm btn-outline-primary">
            {{ trans('messenger::text.load_more_conversations') }}
        </button>
    </div>

    <div id="messageSearchResults" class="mt-4 d-none">
        <h5> {{ trans('messenger::text.messages_results') }}</h5>
        <div class="list-group" id="messageResultsList"></div>
    </div>



    <script>
        /*code of loadmore conversations*/

        document.addEventListener('DOMContentLoaded', function() {
            const loadmoreConvbtn = document.getElementById('loadMoreConversationsBtn');
            const conversationList = document.getElementById('conversationList');
            const noMessageText = {!! json_encode(trans('messenger::text.no_message')) !!};


            loadmoreConvbtn.addEventListener('click', function() {
                const lastConversation = conversationList.querySelector('.conversation-item:last-child');
                const lastMessageDate = lastConversation ? lastConversation.getAttribute(
                        'data-last-message-date') :
                    null;

                if (!lastMessageDate) {
                    console.warn('lastMessageDate is null or undefined!');
                    return;
                }


                fetch(`/msg/conversations/load-more-conversation?last_created_at=${lastMessageDate}`)
                    .then(response => response.json())
                    .then(data => {
                        const conversations = data.conversations;

                        if (conversations.length === 0) {
                            // إخفاء الزر إذا لم يعد هناك محادثات
                            loadmoreConvbtn.style.display = 'none';
                            return;
                        }

                        conversations.forEach(conv => {
                            const otherUser = conv.sender.id === {{ $user->id }} ? conv
                                .receiver : conv.sender;
                            const messageText = conv.last_message?.message?.toLowerCase() ?? '';
                            const fileNames = conv.last_message?.files?.map(f => f.file_name)
                                .join(' ') ?? '';
                            const messagePreview = messageText ? messageText.substring(0, 10) +
                                '...' : '';
                            let messageIcon = '';

                            if (!messagePreview && conv.last_message?.files?.length > 0) {
                                const firstFile = conv.last_message.files[0];
                                const iconClass = firstFile.type?.icon || 'la la-file';
                                const title = firstFile.type?.libelle || 'ملف';
                                messageIcon = `<i class="${iconClass}" title="${title}"></i>`;
                            }

                            const photo = otherUser.profile_photo;
                            const isExternal = photo?.startsWith('http://') || photo
                                ?.startsWith('https://');
                            const photoUrl = photo ?
                                (isExternal ? photo : `/storage/${photo}`) :
                                `/assets/images/dcs.jfif`;

                            const createdAt = conv.last_message?.created_at ?? '';
                            const badge = conv.unseen_count > 0 ?
                                `<span class="badge bg-danger rounded-pill align-self-center" title="${conv.unseen_count} رسالة غير مقروءة">${conv.unseen_count}</span>` :
                                '';

                            const messageContent = messagePreview || messageIcon ||
                                `<em>${noMessageText}</em>`;

                            const html = `
                        <a href="/msg/conversation/${conv.id}"
                            class="list-group-item list-group-item-action conversation-item"
                            data-id="${conv.id}"
                            data-last-message-date="${createdAt}"
                            data-name="${otherUser.name.toLowerCase()}"
                            data-phone="${otherUser.phone.toLowerCase()}"
                            data-message="${messageText}"
                            data-file="${fileNames}">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center me-3">
                                    <img src="${photoUrl}" alt="صورة ${otherUser.name}"
                                         class="rounded-circle me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong>${otherUser.name}</strong>
                                        <small
    class="text-muted dynamic-time"
    data-timestamp="${createdAt}"
    title="${moment(createdAt).locale('ar').format('LLLL')}">
    ${moment(createdAt).fromNow()}
</small>

                                    </div>
                                    <div class="text-muted small text-truncate" style="max-width: 100%;">
                                        ${messageContent}
                                    </div>
                                </div>
                                ${badge}
                            </div>
                        </a>
                    `;

                            conversationList.insertAdjacentHTML('beforeend', html);
                        });
                    })
                    .catch(error => {
                        console.error('خطأ في تحميل المحادثات:', error);
                    });
            });
        });
    </script>

    <script>
        function updateConversationUI({
            conversationId,
            message,
            isIncoming = true
        }) {
            const convElement = document.querySelector(`a[data-real-id="${conversationId}"]`);
            if (!convElement) return;

            const previewElem = convElement.querySelector('.text-muted.small');
            if (previewElem) {
                if (message.message) {
                    previewElem.textContent = message.message.length > 10 ?
                        message.message.substring(0, 10) + '...' :
                        message.message;
                } else if (message.files?.length) {
                    const file = message.files[0];
                    previewElem.innerHTML = `<i class="${file.type}" title="${file.libelle}"></i>`;
                } else {
                    previewElem.innerHTML = `<em>{{ __('messenger::text.no_message') }}</em>`;
                }
            }

            const timeElem = convElement.querySelector('small.text-muted.dynamic-time');
            if (timeElem) {
                const now = new Date().toISOString();
                timeElem.textContent = '{{ __('messenger::text.just_now') }}';
                timeElem.setAttribute('data-timestamp', now);
                timeElem.setAttribute('title', now);
            }

            convElement.dataset.lastMessageDate = new Date().toISOString();
            convElement.dataset.lastMessageId = message.id || Date.now();

            if (isIncoming) {
                const badge = convElement.querySelector('.badge');
                if (badge) {
                    badge.textContent = (parseInt(badge.textContent) || 0) + 1;
                } else {
                    const span = document.createElement('span');
                    span.className = 'badge bg-success rounded-pill align-self-center';
                    span.textContent = '1';
                    convElement.querySelector('.d-flex.justify-content-between')?.appendChild(span);
                }
            }

            LatestConversations();
        }

        function moveConversationToTop(conversationId) {
            const list = document.getElementById('conversationList');
            if (!list) return;

            const convItem = list.querySelector(`.conversation-item[data-real-id="${conversationId}"]`);
            if (convItem) {
                list.prepend(convItem); // تحريك المحادثة لأول القائمة
            }
        }


        function LatestConversations() {
            const container = document.getElementById('conversationList');
            if (!container) return;

            const items = Array.from(container.children);

            items.sort((a, b) => {
                const idA = parseInt(a.dataset.lastMessageId || 0);
                const idB = parseInt(b.dataset.lastMessageId || 0);
                return idB - idA;
            });

            items.forEach(item => container.appendChild(item));
        }

        document.addEventListener('DOMContentLoaded', () => {
            LatestConversations();

            const userId = {{ auth()->id() }};
            const audio = document.getElementById('notificationSound');

            window.Echo.channel('user.receiver' + userId)
                .listen('.unseen.message', (e) => {
                    if (!e.conversationId) return;
                    updateConversationUI({
                        conversationId: e.conversationId,
                        message: e.message,
                        isIncoming: true
                    });
                    if (audio) {
                        audio.currentTime = 0;
                        audio.play().catch(err => console.warn(err));
                    }
                });

            // ✅ تحديث الصفحة تلقائياً عند الرجوع إليها
            window.addEventListener('pageshow', function(event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });

            // ✅ أو إعادة تحميل عند رجوع المستخدم للتاب بعد فتح محادثة
            document.addEventListener("visibilitychange", function() {
                if (document.visibilityState === "visible") {
                    window.location.reload();
                }
            });
        });
    </script>




@endsection
