@extends('messenger::layout')
@section('page-title')
    Conversation {{ isset($conversation->id) ? \Illuminate\Support\Facades\Crypt::encrypt($conversation->id) : 'N/A' }}
@endsection

@section('page-content')
    <div class="modal fade" id="usersModal" tabindex="-1" aria-labelledby="usersModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="usersModalLabel">{{ trans('messenger::text.available_users') }}</h5>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="la la-times"></i>
                    </button>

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
    <div class="modal fade" id="userProfileModal" tabindex="-1" aria-labelledby="userProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-slideInLeft">
            <div class="modal-content fade-in-up">
                <div class="chat-profile-header text-center">
                    <span class="chat-profile-close" onclick="closeChatProfileModal()">
                        <i class="ft-x"></i>
                    </span>
                    <div class="my-2 text-center">
                        @php
                            use Illuminate\Support\Str;

                            $photo = $user->profile_photo_path;
                            $isExternal = $photo && Str::startsWith($photo, ['http://', 'https://']);

                            if ($photo) {
                                $userPhotoUrl = $isExternal ? $photo : asset('storage/' . $photo);
                                $initials = null;
                            } else {
                                $userPhotoUrl = null;
                                $initials = strtoupper(Str::substr($user->name, 0, 2));

                                $colors = ['#FF5733', '#33C3FF', '#8E44AD', '#FFC300', '#28B463', '#FF33A8'];
                                $bgColor = $colors[$user->id % count($colors)];
                            }
                        @endphp

                        @if ($userPhotoUrl)
                            <img src="{{ $userPhotoUrl }}" class="profile-image rounded-circle mb-1"
                                alt="{{ $user->name }}" height="100" width="100" />
                        @else
                            <div class="rounded-circle d-flex justify-content-center align-items-center mb-1"
                                style="width:100px; height:100px; font-weight:bold; font-size:36px; color:white; background-color: {{ $bgColor }};">
                                {{ $initials }}
                            </div>
                        @endif

                        <h5 class="app-chat-user-name mb-0 text-white">{{ $user->name }}</h5>
                    </div>
                </div>
                <div class="chat-profile-content">
                    <div class="info-section mb-4">
                        <h6 class="mt-2 text-center">{{ trans('messenger::text.About') }}</h6>
                        <div class="info-item">
                            <p class="mb-0">
                                {{ $user->about ?? trans('messenger::text.No_information') }}
                            </p>
                        </div>
                    </div>

                    <div class="info-section">
                        <h6 class="mt-2 text-center">{{ trans('messenger::text.PERSONAL_INFORMATION') }}</h6>
                        <div class="info-item">
                            <i class="ft-mail mr-2"></i>
                            <span>{{ $user->email }}</span>
                        </div>
                        @if ($user->phone)
                            <div class="info-item">
                                <i class="ft-phone mr-2"></i>
                                <span>{{ $user->phone }}</span>
                            </div>
                        @endif
                        <div class="info-item">
                            <i data-feather="map-pin" class="me-2"></i>
                            <span> Nouakchott Mauritanie</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="chat-wrapper d-flex">
        <div class="chat-sidebar bg-white border-end" style="width: 320px;">
            <div class="chat-sidebar-search">
                <div class="d-flex align-items-center">
                    <div class="chat-sidebar-profile-toggle">
                        <div class="avatar">
                            @if ($userPhotoUrl)
                                <img src="{{ $userPhotoUrl }}" class="cursor-pointer" alt="user_avatar" height="36"
                                    width="36" data-bs-toggle="modal" data-bs-target="#userProfileModal">
                            @else
                                <div class="cursor-pointer" alt="user_avatar" height="36" width="36"
                                    data-bs-toggle="modal" data-bs-target="#userProfileModal"
                                    style="width:36px; height:36px; font-weight:bold; font-size:16px; color:white; background-color: {{ $bgColor }};">
                                    {{ $initials }}
                                </div>
                            @endif

                        </div>
                    </div>
                    <fieldset class="form-group position-relative has-icon-left mx-75 mb-0">
                        <input type="text" class="form-control pe-5" id="conversationSearchInput"
                            placeholder="{{ trans('messenger::text.placeholder_search_conversations') }}">
                        <button id="clearConversationSearch"
                            class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-2 border-0 bg-transparent text-muted"
                            style="z-index: 1;" title="{{ trans('messenger::text.delete_button') }}" type="button">
                            <i class="la la-times-circle fs-5"></i>
                        </button>
                        <div class="form-control-position"></div>
                    </fieldset>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center px-3 py-2">
                <h6 class="mb-0">{{ trans('messenger::text.Contacts') }}</h6>
                <button id="openUserModal" class="btn p-0 border-0 bg-transparent text-secondary fs-4 fw-bold"
                    title="{{ __('messenger::text.open_user_modal') }}" style="font-size:20px">
                    +
                </button>
            </div>

            <div class="chat-sidebar-list-wrapper pt-2" id="conversationList">
                <h6 class="px-3 mb-2">{{ trans('messenger::text.mesconversations') }}</h6>
                <ul class="chat-sidebar-list" id="conversationItems">
                    @foreach ($conversations as $conv)
                        @php
                            $otherUser = $conv->sender_id == $user->id ? $conv->receiver : $conv->sender;
                            $lastMessage = $conv->lastMessage;

                            $messageText =
                                $lastMessage && !empty($lastMessage->message) ? strtolower($lastMessage->message) : '';

                            $fileNames =
                                $lastMessage && $lastMessage->files->isNotEmpty()
                                    ? strtolower($lastMessage->files->pluck('file_name')->implode(' '))
                                    : '';

                            $messagePreview = $messageText
                                ? \Illuminate\Support\Str::limit($messageText, 10, '...')
                                : '';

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
                            $isExternal = $photo && Str::startsWith($photo, ['http://', 'https://']);
                            if ($photo) {
                                $photoUrl = $isExternal ? $photo : asset('storage/' . $photo);
                                $initials = null;
                            } else {
                                $photoUrl = null;
                                $initials = strtoupper(Str::substr($otherUser->name, 0, 2));
                                $colors = ['#FF5733', '#33C3FF', '#8E44AD', '#FFC300', '#28B463', '#FF33A8'];
                                $bgColor = $colors[$otherUser->id % count($colors)];
                            }

                            $crypted_conv_id = \Crypt::encrypt($conv->id);
                        @endphp

                        <a href="{{ route('msg.myConversations', $crypted_conv_id) }}"
                            class="conversation-item {{ request()->route('id') == $crypted_conv_id ? 'active' : '' }}"
                            data-id="{{ $crypted_conv_id }}" data-real-id="{{ $conv->id }}"
                            data-last-message-id="{{ optional($lastMessage)->id ?? 0 }}"
                            data-last-message-date="{{ optional($lastMessage)->created_at }}"
                            data-name="{{ strtolower($otherUser->name ?? '') }}"
                            data-phone="{{ strtolower($otherUser->phone ?? '') }}" data-message="{{ $messageText }}"
                            data-file="{{ $fileNames }}">

                            <div class="d-flex justify-content-between align-items-center w-100">
                                <!-- صورة المستخدم -->
                                <div class="d-flex align-items-center" style="margin-inline-end:8px;">
                                    <div class="d-flex align-items-center" style="margin-inline-end:8px;">
                                        @if ($photoUrl)
                                            <img src="{{ $photoUrl }}" alt="صورة {{ $otherUser->name }}"
                                                class="rounded-circle me-3"
                                                style="width: 30px; height: 30px; object-fit: cover; margin-right:12px; margin-left:12px;" />
                                        @else
                                            <div class="rounded-circle d-flex justify-content-center align-items-center mb-1"
                                                style="width:30px; height:30px; font-weight:bold; font-size:16px; color:white; background-color: {{ $bgColor }}; margin-right:12px; margin-left:12px;">
                                                {{ $initials }}
                                            </div>
                                        @endif
                                    </div>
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

                                <!-- شارة عدد الرسائل غير المقروءة -->
                                @if ($conv->unseenCount > 0)
                                    <span class="badge bg-success rounded-pill align-self-center"
                                        aria-label="{{ trans('messenger::text.unread_messages', ['count' => $conv->unseenCount]) }}"
                                        title="{{ trans('messenger::text.unread_messages', ['count' => $conv->unseenCount]) }}">
                                        {{ $conv->unseenCount }}
                                    </span>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </ul>
            </div>
            @if ($hasMoreConversations)
                <div class="text-center mt-3">
                    <button id="loadMoreConversationsBtn" class="btn btn-sm btn-outline-primary">
                        {{ trans('messenger::text.load_more_conversations') }}
                    </button>
                </div>
            @endif

            <div id="messageSearchResults" class="mt-4 d-none">
                <h5>{{ trans('messenger::text.messages_results') }}</h5>
                <div class="list-group" id="messageResultsList"></div>
            </div>
        </div>

        <div class="chat-content flex-grow-1 bg-light">
            <section class="chat-window-wrapper h-100 d-flex flex-column" id="chatBox"
                style="height:100%; overflow-y:auto;">
                <div class="chat-start text-center mt-5">
                    <span class="ft-message-square font-large-3 p-3 mb-2 d-block"></span>
                    <h4 class="text-bold-500">{{ trans('messenger::text.choisir_conversation') }}</h4>
                </div>
            </section>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('conversationSearchInput');
            const clearBtn = document.getElementById('clearConversationSearch');

            // نخفي الزر أول ما تفتح الصفحة
            clearBtn.style.display = 'none';

            // متابعة الكتابة في مربع البحث
            searchInput.addEventListener('input', function() {
                if (this.value.trim() !== "") {
                    clearBtn.style.display = 'block'; // إظهار الزر
                } else {
                    clearBtn.style.display = 'none'; // إخفاء الزر
                }
            });

            // لما يضغط على زر الحذف
            clearBtn.addEventListener('click', function() {
                searchInput.value = ""; // يمسح النص
                clearBtn.style.display = 'none'; // يخفي الزر مباشرة
                searchInput.focus(); // يرجع الفوكس لحقل البحث
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // ✅ Close modal function using Bootstrap API
            function closeChatProfileModal() {
                const modalEl = document.getElementById('userProfileModal');

                if (!modalEl) return;

                // Try to get the existing Bootstrap Modal instance
                let modalInstance = bootstrap.Modal.getInstance(modalEl);

                // If there’s no instance (first time), create one
                if (!modalInstance) {
                    modalInstance = new bootstrap.Modal(modalEl);
                }

                modalInstance.hide();
            }

            document.addEventListener('click', function(e) {
                // if user clicks on the close icon or any element with class .chat-profile-close
                if (e.target.closest('.chat-profile-close')) {
                    e.preventDefault();
                    closeChatProfileModal();
                }
            });
        });
    </script>
    <script>
        //code listen to new message received
        function updateConversationUI({
            conversationId, // ✅ هنا أصبح الاسم متوافق مع data-real-id
            message,
            isIncoming = true
        }) {
            const list = document.getElementById('conversationItems');
            if (!list) return;
            let convElement = list.querySelector(`a.conversation-item[data-real-id="${conversationId}"]`);

            if (!convElement) {
                fetch(`/msg/conv/${conversationId}`)
                    .then(res => res.json())
                    .then(conv => {
                        if (!conv) return;
                        const newItem = buildConversationItem(conv, message, isIncoming);
                        list.prepend(newItem);
                        console.log("Conversation item added:", conv);
                    })
                    .catch(err => console.error("Error loading conversation:", err));
                return;
            }

            // -------- تحديث نص المعاينة أو أيقونة الملف --------
            const previewElem = convElement.querySelector('.text-muted.small.text-truncate');
            if (previewElem) {
                if (message.message) {
                    const preview = message.message.length > 10 ?
                        message.message.substring(0, 10) + '...' :
                        message.message;
                    previewElem.innerHTML = preview;
                } else if (message.files?.length) {
                    const file = message.files[0];
                    previewElem.innerHTML =
                        `<i class="${file.type?.icon || 'fa fa-file'} text-secondary" title="${file.libelle || ''}"></i>`;
                } else {
                    previewElem.innerHTML = `<em>${window.translations.no_message || 'No message'}</em>`;
                }
            }

            // -------- تحديث الوقت --------
            const timeElem = convElement.querySelector('small.text-muted.dynamic-time');
            if (timeElem) {
                const now = new Date().toISOString();
                timeElem.textContent = window.translations.just_now || 'Just now';
                timeElem.dataset.timestamp = now;
                timeElem.title = now;
            }

            // -------- تحديث أيقونة حالة الرسالة --------
            const statusIcon = convElement.querySelector('.las');
            if (statusIcon && message.status_icon) {
                statusIcon.className = `las ${message.status_icon} ${message.status_color || 'text-secondary'}`;
            }

            // -------- تحديث خصائص البيانات --------
            convElement.dataset.lastMessageDate = new Date().toISOString();
            convElement.dataset.lastMessageId = message.id || Date.now();

            // -------- تحديث شارة الرسائل غير المقروءة --------
            if (isIncoming) {
                let badge = convElement.querySelector('.badge');
                if (badge) {
                    badge.textContent = (parseInt(badge.textContent) || 0) + 1;
                } else {
                    badge = document.createElement('span');
                    badge.className = 'badge bg-success rounded-pill align-self-center';
                    badge.textContent = '1';
                    convElement.querySelector('.d-flex.justify-content-between')?.appendChild(badge);
                }
            }

            // -------- تحريك المحادثة إلى أعلى القائمة --------
            moveConversationToTop(conversationId);
        }

        function buildConversationItem(conv, message, isIncoming) {
            const a = document.createElement('a');
            const lastMsg = conv.lastMessage || {};
            const otherUser = conv.otherUser || {};

            const cryptedId = conv.cryptedId || conv.id;

            a.href = `/msg/chat/${cryptedId}`;
            a.className = 'conversation-item';
            a.dataset.realId = conv.id;
            a.dataset.cryptedId = cryptedId;
            a.dataset.lastMessageId = lastMsg.id || 0;
            a.dataset.lastMessageDate = lastMsg.created_at || '';
            a.dataset.name = (otherUser.name || '').toLowerCase();
            a.dataset.phone = (otherUser.phone || '').toLowerCase();

            // صورة أو الأحرف الأولى
            let avatarHtml = '';
            if (otherUser.profile_photo_url) {
                avatarHtml = `<img src="${otherUser.profile_photo_url}" alt="صورة ${otherUser.name || ''}"
            class="rounded-circle me-3"
            style="width:30px;height:30px;object-fit:cover;margin-right:12px;margin-left:12px;">`;
            } else {
                avatarHtml = `<div class="rounded-circle d-flex justify-content-center align-items-center mb-1"
            style="width:30px;height:30px;font-weight:bold;font-size:16px;color:white;
                   background-color:${otherUser.bgColor || '#999'};margin-right:12px;margin-left:12px;">
            ${otherUser.initials || '??'}
        </div>`;
            }

            // معاينة الرسالة
            let preview = '';
            if (conv.messagePreview) {
                preview = conv.messagePreview;
            } else if (conv.messageIcon) {
                preview = conv.messageIcon; // HTML icon جاهز
            } else {
                preview = `<em>${window.translations.no_message || 'No message'}</em>`;
            }

            const statusIcon = lastMsg.status_icon ?
                `<i class="las ${lastMsg.status_icon} ${lastMsg.status_color || 'text-secondary'}"></i>` :
                '';

            a.innerHTML = `
        <div class="d-flex justify-content-between align-items-center w-100">
            <div class="d-flex align-items-center" style="margin-inline-end:8px;">
                ${avatarHtml}
            </div>

            <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-center">
                    <strong>${otherUser.name || 'Unknown'}</strong>
                    <small class="text-muted dynamic-time"
                           data-timestamp="${lastMsg.created_at || new Date().toISOString()}"
                           title="${lastMsg.created_at || new Date().toLocaleString()}">
                        ${window.translations.just_now || '...'}
                    </small>
                </div>

                <div class="text-muted small text-truncate" style="max-width: 100%;">
                    ${statusIcon} ${preview}
                </div>
            </div>

            ${isIncoming ? `<span class="badge bg-success rounded-pill align-self-center">${conv.unseenCount || 1}</span>` : ''}
        </div>
    `;
            return a;
        }

        function moveConversationToTop(conversationId) {
            const list = document.getElementById('conversationItems');
            if (!list) return;

            const convItem = list.querySelector(`.conversation-item[data-real-id="${conversationId}"]`);
            if (convItem) {
                const wrapper = convItem.closest('li') || convItem;
                list.prepend(wrapper);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const userId = {{ auth()->id() }};
            window.Echo.channel('user.receiver' + userId)
                .listen('.unseen.message', (e) => {
                    if (!e.conversationId) return;
                    updateConversationUI({
                        conversationId: e.conversationId,
                        message: e.message,
                        isIncoming: true
                    });
                });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            /* ------------------ دالة عامة لتشغيل السكربتات ------------------ */
            function executeScripts(container) {
                if (!container) return;
                const scripts = container.querySelectorAll('script');
                scripts.forEach(oldScript => {
                    if (oldScript.src) {
                        const newScript = document.createElement('script');
                        newScript.src = oldScript.src;
                        document.body.appendChild(newScript);
                        document.body.removeChild(newScript);
                    } else if (oldScript.textContent.trim()) {
                        try {
                            new Function(oldScript.textContent)();
                        } catch (err) {
                            console.error("خطأ في تنفيذ سكربت:", err);
                        }
                    }
                });
            }

            /* ------------------ متغيرات عامة ------------------ */
            const chatBox = document.getElementById('chatBox');
            const loadmoreConvbtn = document.getElementById('loadMoreConversationsBtn');
            const conversationList = document.getElementById('conversationList');
            const currentUserId = document.querySelector('meta[name="user-id"]')?.content;
            const noMessageText = document.querySelector('meta[name="no-message-text"]')?.content || 'No message';
            const baseUrl = document.querySelector('meta[name="app-url"]')?.content || '';
            const conversationsRoute = document.querySelector('meta[name="conversations-route"]')?.content ||
                '/msg/chat';

            window.translations = window.translations || {};
            window.translations.loading_conversations = window.translations.loading_conversations || 'Loading...';
            window.translations.loading_conversation = window.translations.loading_conversation || 'Loading...';

            /* ------------------ avatar helper ------------------ */
            function getAvatarHtml(user) {
                const name = user.name || "U";
                const initials = name.substring(0, 2).toUpperCase();
                const colors = ["#FF5733", "#33C3FF", "#8E44AD", "#FFC300", "#28B463", "#FF33A8"];
                const bgColor = colors[user.id % colors.length];
                return `
            <div class="rounded-circle d-flex justify-content-center align-items-center mb-1"
                 style="width:30px; height:30px; font-weight:bold; font-size:16px;
                        color:white; background-color:${bgColor};
                        margin-right:12px; margin-left:12px;">
                ${initials}
            </div>
        `;
            }

            /* ------------------ فتح المحادثة من القائمة ------------------ */
            document.addEventListener('click', function(e) {
                const target = e.target.closest('.conversation-item');
                if (!target) return;

                e.preventDefault();
                const url = target.getAttribute('href');
                const conversationId = target.dataset.id; // المشفر

                chatBox.innerHTML = '<div class="p-3 text-center">' + window.translations
                    .loading_conversation + '</div>';

                fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.text())
                    .then(html => {
                        chatBox.innerHTML = html;

                        // تحديث حالة الرسائل في الباك
                        fetch(`${baseUrl}/msg/conversation/mark-seen/${conversationId}`, {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]').content
                                }
                            })
                            .then(res => res.json())
                            .then(data => {
                                // --- هنا تحديث الـ UI مباشرة ---
                                if (data.success) {
                                    // إزالة شارة الرسائل الغير مقروءة من القائمة
                                    const unreadBadge = target.querySelector('.badge');
                                    if (unreadBadge) unreadBadge.remove();

                                    // تحديث أي أيقونات حالة الرسائل داخل الـ chatBox
                                    const messages = chatBox.querySelectorAll('.message');
                                    messages.forEach(msg => {
                                        // إذا الرسالة كانت مرسلة لك فقط
                                        if (msg.dataset.to == currentUserId) {
                                            msg.classList.add(
                                            'seen'); // أو أي كلاس لتغيير الحالة
                                            // أو تحديث أيقونة status
                                            const statusIcon = msg.querySelector(
                                                '.status-icon');
                                            if (statusIcon) {
                                                statusIcon.className =
                                                    'las la-eye text-success'; // مثال أيقونة تم رؤيتها
                                            }
                                        }
                                    });
                                }
                            })
                            .catch(err => console.error('Failed to update seen status:', err));

                        executeScripts(chatBox); // تشغيل أي سكربت داخلي في المحادثة
                    })
                    .catch(err => {
                        console.error(err);
                        chatBox.innerHTML =
                            '<div class="p-3 text-danger text-center">خطأ أثناء تحميل المحادثة</div>';
                    });
            });
            
            /* ------------------ تحميل المزيد من المحادثات ------------------ */
            if (loadmoreConvbtn && conversationList) {
                loadmoreConvbtn.addEventListener('click', function() {
                    loadmoreConvbtn.disabled = true;
                    loadmoreConvbtn.textContent = window.translations.loading_conversations;

                    const lastConversation = conversationList.querySelector(
                        '.conversation-item:last-child');
                    const lastMessageDate = lastConversation ? lastConversation.getAttribute(
                        'data-last-message-date') : null;

                    if (!lastMessageDate) {
                        loadmoreConvbtn.disabled = false;
                        loadmoreConvbtn.textContent = 'Load More';
                        return;
                    }

                    fetch(
                            `${baseUrl}/msg/conversations/load-more-conversation?last_created_at=${encodeURIComponent(lastMessageDate)}`
                            )
                        .then(response => {
                            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                            return response.json();
                        })
                        .then(data => {
                            const conversations = data.conversations || [];
                            if (conversations.length === 0) {
                                loadmoreConvbtn.style.display = 'none';
                                return;
                            }

                            conversations.forEach(conv => {
                                const otherUser = conv.sender.id == currentUserId ? conv
                                    .receiver : conv.sender;
                                const lastMessage = conv.last_message;

                                const messageText = lastMessage?.message?.toLowerCase() || '';
                                const fileNames = lastMessage?.files?.map(f => f.file_name
                                    .toLowerCase()).join(' ') || '';
                                const messagePreview = messageText ? (messageText.length > 10 ?
                                    messageText.substring(0, 10) + '...' : messageText) : '';

                                let messageIcon = '';
                                if (!messagePreview && lastMessage?.files?.length) {
                                    const firstFile = lastMessage.files[0];
                                    const iconClass = firstFile.type?.icon || 'fa fa-file';
                                    const title = firstFile.type?.libelle || 'File';
                                    const colorClass = lastMessage.status_color ||
                                        'text-secondary';
                                    messageIcon =
                                        `<i class="${iconClass} ${colorClass}" title="${title}"></i>`;
                                }

                                const photo = otherUser.profile_photo_path || otherUser
                                    .profile_photo;
                                const isExternal = photo && (photo.startsWith('http://') ||
                                    photo.startsWith('https://'));
                                const photoUrl = photo ? (isExternal ? photo :
                                    `${baseUrl}/storage/${photo}`) : null;
                                const cryptedId = conv.encrypted_id || conv.id;

                                const timestamp = lastMessage?.created_at || '';
                                const isoTime = timestamp ? new Date(timestamp).toISOString() :
                                    '';
                                const readable = timestamp ? new Date(timestamp)
                                    .toLocaleString() : '';

                                let messageContent;
                                if (lastMessage) {
                                    let statusIcon = '';
                                    if (lastMessage.status_icon) {
                                        statusIcon =
                                            `<i class="las ${lastMessage.status_icon} ${lastMessage.status_color || ''}"></i>`;
                                    }
                                    messageContent = messagePreview ? statusIcon +
                                        messagePreview :
                                        messageIcon ? statusIcon + messageIcon :
                                        `<em>${noMessageText}</em>`;
                                } else {
                                    messageContent = `<em>${noMessageText}</em>`;
                                }

                                const unseenCount = conv.unseen_count || conv.unseenCount || 0;
                                const unreadBadge = unseenCount > 0 ?
                                    `<span class="badge bg-success rounded-pill align-self-center"
                                    title="${unseenCount} unread messages">${unseenCount}</span>` : '';

                                const userPhotoHtml = photoUrl ?
                                    `<img src="${photoUrl}" alt="صورة ${otherUser.name || 'User'}"
                                  class="rounded-circle me-3"
                                  style="width:30px; height:30px; object-fit:cover; margin-right:12px; margin-left:12px;">` :
                                    getAvatarHtml(otherUser);

                                const html = `
                            <a href="${conversationsRoute}/${cryptedId}"
                               class="conversation-item"
                               data-id="${cryptedId}"
                               data-real-id="${conv.id}"
                               data-last-message-id="${lastMessage?.id || 0}"
                               data-last-message-date="${timestamp}"
                               data-name="${(otherUser.name || '').toLowerCase()}"
                               data-phone="${(otherUser.phone || '').toLowerCase()}"
                               data-message="${messageText}"
                               data-file="${fileNames}">
                                <div class="d-flex justify-content-between align-items-center w-100">
                                    ${userPhotoHtml}
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <strong>${otherUser.name || 'Unknown'}</strong>
                                            <small class="text-muted dynamic-time"
                                                   data-timestamp="${isoTime}"
                                                   title="${readable}">...</small>
                                        </div>
                                        <div class="text-muted small text-truncate" style="max-width:100%;">
                                            ${messageContent}
                                        </div>
                                    </div>
                                    ${unreadBadge}
                                </div>
                            </a>
                        `;

                                const ulElement = conversationList.querySelector(
                                    'ul.chat-sidebar-list');
                                if (ulElement) {
                                    ulElement.insertAdjacentHTML('beforeend', html);
                                } else {
                                    conversationList.insertAdjacentHTML('beforeend', html);
                                }
                            });

                            loadmoreConvbtn.disabled = false;
                            loadmoreConvbtn.textContent = 'Load More';

                            if (typeof initializeDynamicTimes === 'function') {
                                initializeDynamicTimes();
                            }
                        })
                        .catch(error => {
                            console.error('Error loading conversations:', error);
                            loadmoreConvbtn.disabled = false;
                            loadmoreConvbtn.textContent = 'Load More';
                        });
                });
            }

            /* ------------------ مودال المستخدمين + بدء محادثة ------------------ */
            const storageUrl = "{{ asset('storage') }}/";
            let lastUserId = null;
            let hasMoreUsers = true;
            let loadedUsers = [];

            const usersList = document.getElementById('usersList');
            const loadMoreButton = document.getElementById('loadMoreUsers');
            const loadMoreWrapper = document.getElementById('loadMoreUsersWrapper');
            const searchInput = document.getElementById('userSearchInput');

            const translations = {
                loading_users: @json(__('messenger::text.loading_users')),
                failed_users: @json(__('messenger::text.failed_users')),
                no_users_found: @json(__('messenger::text.no_users_found')),
                load_more_users: @json(__('messenger::text.load_more_users')),
                loading_conversation: @json(__('messenger::text.loading_conversation')),
            };

            function renderUser(user) {
                let userPhotoHtml;
                if (user.profile_photo) {
                    const photoUrl = storageUrl + user.profile_photo;
                    userPhotoHtml =
                        `<img src="${photoUrl}" alt="صورة ${user.name}" class="rounded-circle me-3"
                              style="width:30px; height:30px; object-fit:cover; margin-right:12px; margin-left:12px;">`;
                } else {
                    userPhotoHtml = getAvatarHtml(user);
                }
                return `
            <a href="#" class="d-flex align-items-center start-conversation p-2 text-decoration-none" data-user-id="${user.id}">
                ${userPhotoHtml}
                <div>
                    <div style="margin-left:12px; margin-right:12px;"><strong>${user.name}</strong></div>
                    <div style="margin-left:12px; margin-right:12px;"><strong>${user.email}</strong></div>
                    <div class="text-muted small" style="margin-left:12px; margin-right:12px;">${user.phone ?? ''}</div>
                </div>
            </a>`;
            }

            function renderUserList(users) {
                usersList.innerHTML = '';
                if (users.length === 0) {
                    usersList.innerHTML = `<p class="text-muted">${translations.no_users_found}</p>`;
                    return;
                }
                users.forEach(user => {
                    usersList.innerHTML += renderUser(user);
                });
            }

            function loadUsers(initial = false, search = '') {
                if (!hasMoreUsers && !search) return;
                if (initial) {
                    lastUserId = null;
                    loadedUsers = [];
                    usersList.innerHTML = `<p>${translations.loading_users}</p>`;
                }
                loadMoreButton.disabled = true;
                loadMoreButton.textContent = translations.loading_users;

                const params = new URLSearchParams();
                if (lastUserId && !search) params.append('last_id', lastUserId);
                if (search) params.append('search', search);

                fetch(`/msg/load-more-users?${params.toString()}`)
                    .then(res => res.json())
                    .then(data => {
                        if (initial) usersList.innerHTML = '';
                        if (search) {
                            renderUserList(data.users);
                            loadMoreWrapper.classList.add('d-none');
                        } else {
                            data.users.forEach(user => {
                                loadedUsers.push(user);
                                usersList.innerHTML += renderUser(user);
                            });
                            if (data.users.length > 0) lastUserId = data.users[data.users.length - 1].id;
                            hasMoreUsers = data.has_more;
                            loadMoreWrapper.classList.toggle('d-none', !hasMoreUsers);
                        }
                    })
                    .catch(error => {
                        usersList.innerHTML = `<p class="text-danger">${translations.failed_users}</p>`;
                        console.error('خطأ:', error);
                    })
                    .finally(() => {
                        loadMoreButton.disabled = false;
                        loadMoreButton.textContent = translations.load_more_users;
                    });
            }

            /* ------------------ بدء محادثة مع مستخدم من المودال ------------------ */
            document.addEventListener('click', function(e) {
                const target = e.target.closest('.start-conversation');
                if (!target) return;

                e.preventDefault();
                const userId = target.dataset.userId;
                chatBox.innerHTML = '<div class="p-3 text-center">' + translations.loading_conversation +
                    '</div>';

                fetch(`/msg/conversation/start/${userId}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => {
                        if (!response.ok) throw new Error("خطأ في جلب المحادثة");
                        return response.text();
                    })
                    .then(html => {
                        chatBox.innerHTML = html;
                        executeScripts(chatBox);
                        if (typeof initChatEvents === "function") initChatEvents();

                        const modalEl = document.getElementById('usersModal');
                        const modalInstance = bootstrap.Modal.getInstance(modalEl);
                        if (modalInstance) modalInstance.hide();
                    })
                    .catch(err => {
                        console.error(err);
                        chatBox.innerHTML =
                            '<div class="p-3 text-danger text-center">فشل فتح المحادثة</div>';
                    });
            });

            /* ------------------ فتح مودال المستخدمين ------------------ */
            document.addEventListener('click', function(e) {
                if (e.target && e.target.id === 'openUserModal') {
                    const modalEl = document.getElementById('usersModal');
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                    searchInput.value = '';
                    hasMoreUsers = true;
                    loadUsers(true);
                }
            });

            /* ------------------ تحميل المزيد من المستخدمين ------------------ */
            loadMoreButton.addEventListener('click', function() {
                loadUsers();
            });

            /* ------------------ البحث في المستخدمين ------------------ */
            searchInput.addEventListener('input', function() {
                const query = this.value.trim().toLowerCase();
                if (query === '') {
                    renderUserList(loadedUsers);
                    loadMoreWrapper.classList.toggle('d-none', !hasMoreUsers);
                } else {
                    loadUsers(true, query);
                }
            });

        });
    </script>
@endsection
