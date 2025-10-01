<div class="chat-window-wrapper h-100 d-flex flex-column" id="chatBox">
    @php
        // تحديد المستخدم الآخر في المحادثة
        $otherUser = auth()->id() === $conversation->sender_id ? $conversation->receiver : $conversation->sender;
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
    @endphp

    <div class="chat-header">
        <header class="d-flex justify-content-between align-items-center px-1 py-75">
            <div class="d-flex align-items-center">
                <div class="chat-sidebar-toggle d-block d-lg-none mr-1">
                    <i class="ft-align-justify font-large-1 cursor-pointer"></i>
                </div>
                @if ($photoUrl)
                    <div class="avatar clickable m-0 mr-1 cursor-pointer" onclick="openChatProfileModal()">
                        <img src="{{ $photoUrl }}" class="rounded-circle" alt="{{ $otherUser->name }}" height="36"
                            width="36" />
                    </div>
                @else
                    <div class="avatar clickable m-0 mr-1 cursor-pointer"
                        style="width:36px; height:36px; font-weight:bold; font-size:16px; color:white; background-color: {{ $bgColor }};"
                        onclick="openChatProfileModal()">
                        {{ $initials }}
                    </div>
                @endif

                <h6 class="mb-0">{{ $otherUser->name }}</h6>
            </div>

            <!-- أيقونات المحادثة -->
            <div class="chat-header-icons">
                <span class="chat-icon-favorite">
                    <i class="ft-star font-medium-5 cursor-pointer"></i>
                </span>
                <span class="dropdown">
                    <i class="ft-more-vertical font-medium-4 ml-25 cursor-pointer dropdown-toggle nav-hide-arrow"
                        id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></i>
                    <span class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuButton">
                        <a class="dropdown-item" href="javascript:void(0);">
                            <i class="ft-tag mr-25"></i> Pin to top
                        </a>
                        <a class="dropdown-item" href="javascript:void(0);">
                            <i class="ft-trash-2 mr-25"></i> Delete chat
                        </a>
                        <a class="dropdown-item" href="javascript:void(0);">
                            <i class="ft-x-circle mr-25"></i> Block
                        </a>
                    </span>
                </span>
            </div>
        </header>
    </div>

    <div id="messagesContainer" class="flex-grow-1 overflow-auto">
        <div id="loadMoreWrapper" class="text-center my-2">
            <button id="loadMoreBtn" class="btn btn-secondary btn-sm">
                {{ trans('messenger::text.loadmore') }}
            </button>
        </div>

        @php $authUser = auth()->user(); @endphp

        <div class="chat-content">
            @foreach ($messages as $msg)
                @php
                    $isMine = $authUser->id === $msg->from;
                    $otherUser =
                        Auth::id() === $conversation->sender_id ? $conversation->receiver : $conversation->sender;

                    $myphoto = $authUser->profile_photo_path;
                    $myExternal = $myphoto && Str::startsWith($myphoto, ['http://', 'https://']);

                    if ($myphoto) {
                        $myphotoUrl = $myExternal ? $myphoto : asset('storage/' . $myphoto);
                        $myinitials = null;
                        $mybgColor = null;
                    } else {
                        $myphotoUrl = null;
                        $myinitials = strtoupper(Str::substr($authUser->name, 0, 2));
                        $mycolors = ['#FF5733', '#33C3FF', '#8E44AD', '#FFC300', '#28B463', '#FF33A8'];
                        $mybgColor = $mycolors[$authUser->id % count($mycolors)];
                    }

                    $photo = $otherUser->profile_photo_path;
                    $isExternal = $photo && Str::startsWith($photo, ['http://', 'https://']);

                    if ($photo) {
                        $photoUrl = $isExternal ? $photo : asset('storage/' . $photo);
                        $initials = null;
                        $bgColor = null;
                    } else {
                        $photoUrl = null;
                        $initials = strtoupper(Str::substr($otherUser->name, 0, 2));
                        $colors = ['#FF5733', '#33C3FF', '#8E44AD', '#FFC300', '#28B463', '#FF33A8'];
                        $bgColor = $colors[$otherUser->id % count($colors)];
                    }
                @endphp

                <div class="d-flex {{ $isMine ? 'justify-content-end' : 'justify-content-start' }} mb-3"
                    id="msg-{{ $msg->id }}">

                    @if (!$isMine)
                        @if ($photoUrl)
                            <img src="{{ $photoUrl }}" alt="{{ $otherUser->name }}"
                                class="rounded-circle chat-avatar"
                                style="width: 36px; height: 36px; object-fit: cover; margin-left:12px; margin-right:12px;">
                        @else
                            <div class="rounded-circle d-flex justify-content-center align-items-center mb-1"
                                style="width:36px; height:36px; font-weight:bold; font-size:16px; color:white; background-color: {{ $bgColor }}; margin-left:12px; margin-right:12px;">
                                {{ $initials }}
                            </div>
                        @endif
                    @endif

                    <div class="chat-bubble-wrapper {{ $isMine ? 'text-end' : 'text-start' }}">
                        @if ($msg->message)
                            <div class="message-bubble {{ $isMine ? 'message-sender' : 'message-receiver' }}">
                                <p class="mb-0">{{ $msg->message }}</p>
                            </div>
                        @endif

                        @foreach ($msg->files as $file)
                            @php
                                $mime =
                                    $file->file_mime ??
                                    (file_exists(storage_path('app/public/' . $file->file_location))
                                        ? File::mimeType(storage_path('app/public/' . $file->file_location))
                                        : 'application/octet-stream');
                                $fileUrl = asset('storage/' . $file->file_location);
                                $fileName = $file->file_name;
                                $fileSize = $file->file_size;
                                $displaySize =
                                    $fileSize >= 1024 * 1024
                                        ? number_format($fileSize / (1024 * 1024), 2) . ' MB'
                                        : number_format($fileSize / 1024, 2) . ' KB';
                                $ext = strtoupper(pathinfo($fileName, PATHINFO_EXTENSION));
                                $audioClass = $isMine ? 'audio-sender' : 'audio-receiver';
                            @endphp

                            @if (Str::startsWith($mime, 'audio/') || Str::startsWith($mime, 'video/'))
                                <div class="text-center mb-2">
                                    <audio controls class="custom-audio {{ $audioClass }}" preload="metadata">
                                        <source src="{{ $fileUrl }}" type="{{ $mime }}">
                                        Your browser does not support the audio element.
                                    </audio>
                                    <div class="small text-truncate" style="visibility: hidden;">
                                        {{ basename($fileUrl) }}
                                    </div>
                                </div>
                            @elseif ($mime === 'application/pdf')
                                <div class="pdf-bubble {{ $isMine ? 'pdf-sender' : 'pdf-receiver' }}">
                                    <a href="{{ $fileUrl }}" target="_blank">
                                        <canvas id="pdf-canvas-{{ $file->id }}"></canvas>
                                    </a>
                                    <div class="mt-2">
                                        <div style="word-break: break-word;">
                                            <strong>
                                                <a href="{{ $fileUrl }}" target="_blank"
                                                    class="text-decoration-none" style="color: inherit;">
                                                    {{ $fileName }}
                                                </a>
                                            </strong>
                                        </div>
                                        <div class="d-flex justify-content-between text-muted"
                                            style="font-size: 0.75rem;">
                                            <span>{{ $displaySize }}</span>
                                            <span>{{ $ext }}</span>
                                        </div>
                                    </div>
                                </div>

                                @push('pdf_preview')
                                    <script>
                                        window.pdfPreviews = window.pdfPreviews || [];
                                        window.pdfPreviews.push({
                                            id: "pdf-canvas-{{ $file->id }}",
                                            url: "{{ $fileUrl }}"
                                        });
                                    </script>
                                @endpush
                            @else
                                <div class="message-bubble {{ $isMine ? 'message-sender' : 'message-receiver' }} mt-2">
                                    @if (Str::startsWith($mime, 'image/'))
                                        <a href="{{ $fileUrl }}" target="_blank">
                                            <img src="{{ $fileUrl }}" alt="{{ $file->file_name }}"
                                                class="img-fluid rounded" style="max-width: 200px; max-height: 200px;">
                                        </a>
                                    @else
                                        <div class="d-flex align-items-center gap-2 text-start">
                                            <i class="la la-file text-primary" style="font-size: 24px;"></i>
                                            <div>
                                                <div><strong><a href="{{ $fileUrl }}"
                                                            target="_blank">{{ $fileName }}</a></strong></div>
                                                <small>{{ $displaySize }} • {{ $ext }}</small>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endforeach

                        <div
                            class="message-time mt-1 d-flex align-items-center {{ $isMine ? 'justify-content-end' : 'justify-content-start' }}">
                            <span>{{ $msg->created_at->format('d M, h:i A') }}</span>
                            {{-- Status Icon for sent messages --}}
                            @if ($isMine && $msg->status_icon)
                                @php
                                    $titleText = '';
                                    if ($msg->status_icon === 'fa-check-double') {
                                        $titleText =
                                            $msg->seen && config('dcs.messenger.use_seen')
                                                ? trans('messenger::text.status_message.seen')
                                                : trans('messenger::text.status_message.delivered');
                                    } else {
                                        $titleText = trans('messenger::text.status_message.sent');
                                    }
                                @endphp
                                <div class="message-status ms-2" data-id="{{ $msg->id }}">
                                    <i class="fa {{ $msg->status_icon }} {{ $msg->status_color }}"
                                        title="{{ $titleText }}"></i>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($isMine)
                        @if ($myphotoUrl)
                            <img src="{{ $myphotoUrl }}" alt="{{ $authUser->name }}"
                                class="rounded-circle chat-avatar"
                                style="width: 36px; height: 36px; object-fit: cover; margin-right:12px; margin-left:12px;">
                        @else
                            <div class="rounded-circle d-flex justify-content-center align-items-center mb-1"
                                style="width:36px; height:36px; font-weight:bold; font-size:16px; color:white; background-color: {{ $mybgColor }}; margin-right:12px; margin-left:12px;">
                                {{ $myinitials }}
                            </div>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    <div class="modal fade" id="chatProfileModal" tabindex="-1" aria-labelledby="chatProfileModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-slideInRight">
            <div class="modal-content fade-in-up">
                <div class="chat-profile-header text-center">
                    <span class="chat-profile-close" onclick="closeChatProfileModal()">
                        <i class="ft-x"></i>
                    </span>

                    @if ($photoUrl)
                        <div class="my-2">
                            <img src="{{ $photoUrl }}" class="profile-image rounded-circle mb-1"
                                alt="{{ $otherUser->name }}" height="100" width="100" />
                            <h5 class="app-chat-user-name mb-0 text-white">{{ $otherUser->name }}</h5>

                        </div>
                    @else
                        <div class="my-2">
                            <div class="avatar clickable m-0 mr-1 cursor-pointer"
                                style="width:100px; height:100px; font-weight:bold; font-size:36px; color:white; background-color: {{ $bgColor }};"
                                onclick="openChatProfileModal()">
                                {{ $initials }}
                            </div>
                            <h5 class="app-chat-user-name mb-0 text-white">{{ $otherUser->name }}</h5>

                        </div>
                    @endif
                </div>

                <div class="chat-profile-content">
                    <div class="info-section mb-4">
                        <h6 class="mt-2 text-center">{{ trans('messenger::text.About') }}</h6>
                        <div class="info-item">
                            <p class="mb-0">{{ $otherUser->about ?? trans('messenger::text.No_information') }}</p>
                        </div>
                    </div>

                    <div class="info-section">
                        <h6 class="mt-2 text-center">{{ trans('messenger::text.PERSONAL_INFORMATION') }}</h6>
                        <div class="info-item">
                            <i class="ft-mail mr-2"></i>
                            <span>{{ $otherUser->email }}</span>
                        </div>
                        @if ($otherUser->phone)
                            <div class="info-item">
                                <i class="ft-phone mr-2"></i>
                                <span>{{ $otherUser->phone }}</span>
                            </div>
                        @endif
                        <div class="info-item">
                            <i data-feather="map-pin" class="me-2"></i>
                            <span> Nouakchott Mauritanie</span>
                        </div>
                    </div>
                    <div class="info-section">
                        <h6 class="mt-2 text-center"> {{ trans('messenger::text.Actions') }}</h6>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary btn-sm flex-fill">
                                <i data-feather="bell-off"
                                    class="me-1"></i>{{ trans('messenger::text.Mute_Notifications') }}
                            </button>
                            <button class="btn btn-outline-danger btn-sm flex-fill">
                                <i data-feather="user-x" class="me-1"></i>{{ trans('messenger::text.Block_User') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (in_array($authUser->id, [$conversation->sender_sys_user_id, $conversation->receiver_sys_user_id]))
        <form id="replyForm" action="{{ route('msg.conversation.send') }}" method="POST"
            enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="msg_conversation_id" value="{{ $conversation->id }}">
            <div id="filePreview" class="mt-3" d-flex flex-wrap gap-3></div>
            <div class="input-group mb-3 align-items-center">
                <input type="text" name="message" id="messageInput" class="form-control"
                    placeholder="{{ trans('messenger::text.include_message') }}">

                <!-- File Attach Button -->
                <!-- File Upload Button with Popup Container -->
                <div class="file-upload-container position-relative">
                    <button type="button" class="btn btn-success position-relative" id="triggerFilePopup"
                        title="{{ trans('messenger::text.Files') }}">
                        <i class="la la-paperclip"></i>
                    </button>

                    <input type="file" id="fileInput" name="files[]" class="d-none" multiple>
                    <input type="hidden" name="selected_type" id="selectedType" value="">

                    <!-- File Type Popup - Positioned above button -->
                    <div id="fileTypePopup" class="popup d-none file-popup-green">
                        <div class="d-flex flex-column">
                            @foreach ($MimesFromDB as $fileType)
                                <div class="d-flex align-items-center mb-2 gap-3 file-option"
                                    data-mimes="{{ $fileType->mimes }}"
                                    title="{{ strtolower($fileType->Libelle) }}">
                                    <i class="{{ $fileType->icon }} file-icon"
                                        style="height:35px; width:35px; margin-left:10px; margin-right:12px"></i>
                                    <span class="small file-libelle">{{ $fileType->Libelle }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Audio Buttons -->
                <button type="button" class="btn btn-success" id="startRecording"
                    title="{{ trans('messenger::text.Audio-recordings') }}">
                    <i class="la la-microphone"></i>
                </button>
                <button type="button" class="btn btn-danger d-none" id="stopRecording"
                    title="{{ trans('messenger::text.Audio-stop') }}">
                    <i class="la la-pause"></i>
                </button>

                <!-- Send Button -->
                <button type="submit" class="btn btn-success" id="sendButton"
                    title="{{ trans('messenger::text.send') }}">
                    <i class="las la-paper-plane"></i>
                </button>

            </div>

            <!-- Audio Preview -->
            <div id="audioPreviewContainer" class="mb-2 d-none">
                <div class="d-flex align-items-center mb-2">
                    <audio id="audioPreview" controls class="flex-grow-1"></audio>
                    <button type="button" class="btn btn-sm btn-danger ms-2" id="deleteRecording">
                        <i class="la la-trash"></i>
                    </button>
                </div>
            </div>

        </form>
    @else
        <div class="alert alert-warning">{{ trans('messenger::text.Unauthorized') }}</div>
    @endif

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    $(document).ready(function() {
        var $chatBox = $('#messagesContainer');
        if ($chatBox.length) {
            $chatBox.scrollTop($chatBox[0].scrollHeight);
        }
    });
</script>
<script>
    // فتح المودال فقط عند النقر على الصورة
    function openChatProfileModal() {
        const modal = new bootstrap.Modal(document.getElementById('chatProfileModal'));
        modal.show();

        // إضافة تأثير بصري للصورة عند النقر
        const avatar = document.querySelector('.avatar');
        avatar.style.transform = 'scale(0.95)';
        setTimeout(() => {
            avatar.style.transform = 'scale(1)';
        }, 150);
    }

    // إغلاق المودال
    function closeChatProfileModal() {
        const modal = bootstrap.Modal.getInstance(document.getElementById('chatProfileModal'));
        if (modal) {
            modal.hide();
        }
    }

    // منع فتح المودال تلقائياً
    document.addEventListener('DOMContentLoaded', function() {
        // التأكد من أن المودال مخفي عند تحميل الصفحة
        const modalElement = document.getElementById('chatProfileModal');
        if (modalElement) {
            modalElement.classList.add('d-none');

            // إزالة الكلاس عند فتح المودال
            modalElement.addEventListener('show.bs.modal', function() {
                this.classList.remove('d-none');
            });

            // إضافة الكلاس عند إغلاق المودال
            modalElement.addEventListener('hidden.bs.modal', function() {
                this.classList.add('d-none');
            });
        }
    });

    // فتح مودال الملف الشخصي للمحادثة
    function openChatProfileModal() {
        const modal = document.getElementById('chatProfileModal');

        // إظهار المودال
        modal.style.display = 'block';

        // إضافة كلاس show مع تأخير بسيط للحصول على الانميشن
        setTimeout(() => {
            modal.classList.add('show');
            document.body.classList.add('modal-open'); // منع التمرير
        }, 10);

        // إضافة مستمع للنقر خارج المودال لإغلاقه
        modal.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeChatProfileModal();
            }
        });

        // إضافة مستمع لمفتاح ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && modal.classList.contains('show')) {
                closeChatProfileModal();
            }
        });
    }

    // إغلاق مودال الملف الشخصي للمحادثة
    function closeChatProfileModal() {
        const modal = document.getElementById('chatProfileModal');

        // إزالة كلاس show
        modal.classList.remove('show');
        document.body.classList.remove('modal-open'); // إعادة تمكين التمرير

        // إخفاء المودال بعد انتهاء الانميشن
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const avatars = document.querySelectorAll('.avatar.clickable');

        avatars.forEach(avatar => {
            avatar.addEventListener('click', function() {
                this.classList.add('clicked');
                setTimeout(() => {
                    this.classList.remove('clicked');
                }, 200);
            });
        });
    });

    // إضافة CSS للـ modal-open class إذا لم يكن موجود
    if (!document.querySelector('style[data-modal-styles]')) {
        const style = document.createElement('style');
        style.setAttribute('data-modal-styles', 'true');
        style.textContent = `
        body.modal-open {
            overflow: hidden;
            padding-right: 0px;
        }
    `;
        document.head.appendChild(style);
    }
</script>
<script>
    const authUser = {
        id: {{ auth()->id() }},
        name: "{{ auth()->user()->name }}",
        profile_photo_path: "{{ auth()->user()->profile_photo_path ?? '' }}"
    };
    const otherUser = {
        id: {{ $conversation->sender_sys_user_id == auth()->id() ? $conversation->receiver_sys_user_id : $conversation->sender_sys_user_id }},
        name: "{{ $conversation->sender_sys_user_id == auth()->id() ? $conversation->receiver->name : $conversation->sender->name }}",
        profile_photo_path: "{{ $conversation->sender_sys_user_id == auth()->id() ? $conversation->receiver->profile_photo_path ?? '' : $conversation->sender->profile_photo_path ?? '' }}"
    };
    const conversationId = {{ $conversation->id }};
    const receiverId = otherUser.id;
    let authUserId = authUser.id;
    let offset = {{ $messages->count() }};
    let selectedFiles = [];
    let mediaRecorder, audioChunks = [];
    const $chatBox = $('#chatBox');
    const $messagesContainer = $('#messagesContainer');
    const $replyForm = $('#replyForm');
    const $messageInput = $('#messageInput');
    const $fileInput = $('#fileInput');

    function basename(path) {
        return path.split('/').pop();
    }

    function scrollToBottom() {
        var $chatBox = $('#messagesContainer');
        if ($chatBox.length) {
            $chatBox.scrollTop($chatBox[0].scrollHeight);
        }
    }

    const config = {
        use_seen: {{ config('dcs.messenger.use_seen') == 1 ? 'true' : 'false' }}
    };

    // Helper: ارجاع الأحرف الأولى من الاسم
    function getInitials(name) {
        return name ? name.substring(0, 2).toUpperCase() : "??";
    }

    // Helper: اختيار لون ثابت بناءً على ID
    function getColorById(id) {
        const colors = ['#FF5733', '#33C3FF', '#8E44AD', '#FFC300', '#28B463', '#FF33A8'];
        return colors[id % colors.length];
    }

    // Helper: تكوين رابط الصورة (داخلي أو خارجي)
    function getPhotoUrl(photoPath) {
        if (!photoPath) return null;
        if (photoPath.startsWith("http://") || photoPath.startsWith("https://")) {
            return photoPath;
        }
        return `/storage/${photoPath}`;
    }

    // Helper: فورمات الوقت
    function formatDateTime(datetime) {
        const d = new Date(datetime);
        return d.toLocaleString();
    }

    function renderMessage(msg, prepend = false) {
        // تحديث الحالة إذا الرسالة موجودة
        if ($(`#msg-${msg.id}`).length && !prepend) {
            const $status = $(`#msg-${msg.id} .message-status i`);
            if (msg.seen && config.use_seen) {
                $status.removeClass().addClass('la la-check-double text-primary').attr('title', 'Seen');
            } else if (msg.delivered_at) {
                $status.removeClass().addClass('la la-check-double text-secondary').attr('title', 'Delivered');
            } else {
                $status.removeClass().addClass('la la-check text-muted').attr('title', 'Sent');
            }
            return;
        }

        const isMine = msg.from === authUserId;
        const justifyClass = isMine ? 'justify-content-end' : 'justify-content-start';
        const bubbleClass = isMine ? 'message-bubble message-sender' : 'message-bubble message-receiver';
        const audioClass = isMine ? 'custom-audio audio-sender' : 'custom-audio audio-receiver';

        // صور البروفايل
        const user = isMine ? authUser : otherUser;
        const photoUrl = getPhotoUrl(user.profile_photo_path);
        const initials = photoUrl ? null : getInitials(user.name);
        const bgColor = photoUrl ? null : getColorById(user.id);

        // الأفاتار
        const avatarHtml = photoUrl ?
            `<img src="${photoUrl}" alt="${user.name}" class="rounded-circle"
             style="width:36px; height:36px; object-fit:cover;">` :
            `<div class="rounded-circle d-flex justify-content-center align-items-center"
             style="width:36px; height:36px; font-weight:bold; font-size:16px; color:white; background-color:${bgColor};">
             ${initials}
        </div>`;

        // الملفات
        let filesHtml = '';
        (msg.files || []).forEach(file => {
            const mime = file.file_mime || file.type || '';
            const fileUrl = file.file_url || (file.file_location ? `/storage/${file.file_location}` : '#');
            const fileName = file.file_name || 'Unnamed File';
            const fileSize = Number(file.file_size);
            const ext = file.extension || fileName.split('.').pop();
            let displaySize = 'Unknown Size';

            if (!isNaN(fileSize) && fileSize > 0) {
                displaySize = fileSize >= 1024 * 1024 ?
                    (fileSize / (1024 * 1024)).toFixed(2) + ' MB' :
                    (fileSize / 1024).toFixed(2) + ' KB';
            }

            const isImage = mime.startsWith('image/') || ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'].includes(
                ext);
            const isAudio = mime.startsWith('audio/') || ['mp3', 'wav', 'ogg', 'webm', 'm4a'].includes(ext);
            const isPDF = mime === 'application/pdf' || ext === 'pdf';

            if (isImage) {
                filesHtml += `<div class="${bubbleClass}">
                <a href="${fileUrl}" target="_blank">
                    <img src="${fileUrl}" alt="${fileName}" class="img-fluid rounded" style="max-width:200px; max-height:200px;">
                </a>
            </div>`;
            } else if (isAudio) {
                filesHtml += `<div class="text-center mb-2">
                <audio controls class="custom-audio ${audioClass}" preload="metadata">
                    <source src="${fileUrl}" type="${mime}">
                </audio>
                <div class="small text-truncate" style="visibility: hidden;">
            ${basename(fileUrl)}
        </div>
            </div>`;
            } else if (isPDF) {
                const canvasId = `pdf-canvas-${Date.now()}-${Math.floor(Math.random() * 1000)}`;
                filesHtml += `
    <a href="${fileUrl}" target="_blank" class="text-decoration-none" style="color: inherit;">
        <div class="${bubbleClass}" style="max-width:220px; cursor:pointer;">
            <canvas id="${canvasId}" style="width:100%; height:auto; max-height:160px; border:1px solid #ccc; border-radius:10px;"></canvas>
            <div class="mt-2">
                <div style="word-break: break-word;">
                    <strong>${fileName}</strong>
                </div>
                <div class="d-flex justify-content-between text-muted" style="font-size:0.75rem;">
                    <span>${displaySize}</span>
                    <span>${ext.toUpperCase()}</span>
                </div>
            </div>
        </div>
    </a>`;
                setTimeout(() => {
                    const loadingTask = pdfjsLib.getDocument(fileUrl);
                    loadingTask.promise.then(pdf => {
                        pdf.getPage(1).then(page => {
                            const scale = 0.9;
                            const viewport = page.getViewport({
                                scale
                            });
                            const canvas = document.getElementById(canvasId);
                            if (!canvas) return;
                            const context = canvas.getContext('2d');
                            canvas.height = viewport.height;
                            canvas.width = viewport.width;
                            page.render({
                                canvasContext: context,
                                viewport
                            });
                        });
                    }).catch(err => {
                        console.error("PDF.js error:", err);
                        const canvas = document.getElementById(canvasId);
                        if (canvas) canvas.style.display = 'none';
                    });
                }, 100);
            } else {
                filesHtml += `
    <a href="${fileUrl}" target="_blank" class="text-decoration-none" style="color: inherit;">
        <div class="${bubbleClass}" style="cursor:pointer;">
            <div class="d-flex align-items-center gap-2">
                <i class="la la-file text-primary" style="font-size:24px;"></i>
                <div>
                    <div><strong>${fileName}</strong></div>
                    <small>${displaySize} • ${ext.toUpperCase()}</small>
                </div>
            </div>
        </div>
    </a>`;
            }

        });

        // أيقونة الحالة
        let statusIconHtml = '';
        if (isMine) {
            let titleText = 'Sent',
                iconClass = 'la-check',
                colorClass = 'text-muted';
            if (msg.seen) {
                iconClass = 'la-check-double';
                colorClass = config.use_seen ? 'text-primary' : 'text-secondary';
                titleText = 'Seen';
            } else if (msg.delivered_at) {
                iconClass = 'la-check-double';
                colorClass = 'text-secondary';
                titleText = 'Delivered';
            }
            statusIconHtml = `<div class="message-status ms-2" data-id="${msg.id}">
            <i class="la ${iconClass} ${colorClass}" title="${titleText}"></i>
        </div>`;
        }

        // HTML النهائي: الأفاتار + الرسالة، الوقت تحت الرسالة
        const html = `
<div class="d-flex ${justifyClass} mb-3 align-items-end" id="msg-${msg.id}">
    ${!isMine ? `<div class="align-self-start" style="margin-left:12px; margin-right:12px;">${avatarHtml}</div>` : ''}
    <div class="d-flex flex-column">
        ${msg.message ? `<div class="${bubbleClass}">${msg.message}</div>` : ''}
        ${filesHtml}
        <div class="message-time mt-1 d-flex align-items-center ${isMine ? 'justify-content-end' : 'justify-content-start'}">
            <span>${formatDateTime(msg.created_at)}</span>
            ${statusIconHtml}
        </div>
    </div>
    ${isMine ? `<div class="align-self-start" style="margin-left:12px; margin-right:12px;">${avatarHtml}</div>` : ''}
</div>`;

        if (prepend) {
            $messagesContainer.prepend(html);
        } else {
            $messagesContainer.append(html);
            scrollToBottom();
        }
    }


    $(document).ready(function() {
        const $messageInput = $('#messageInput');
        const $startRecording = $('#startRecording');
        const $triggerFilePopup = $('#triggerFilePopup');

        // لما المستخدم يكتب نص -> تعطيل أزرار التسجيل والملفات
        $messageInput.on('input', function() {
            if ($(this).val().trim() !== '') {
                $startRecording.prop('disabled', true);
                $triggerFilePopup.prop('disabled', true);
            } else {
                $startRecording.prop('disabled', false);
                $triggerFilePopup.prop('disabled', false);
            }
        });

        // لما يضغط زر التسجيل -> تعطيل الحقل النصي وزر الملفات
        $startRecording.on('click', function() {
            if (!$messageInput.prop('disabled')) {
                $messageInput.prop('disabled', true).val('');
                $triggerFilePopup.prop('disabled', true);
            }
        });

        // لما يضغط زر الملفات -> تعطيل الحقل النصي وزر التسجيل
        $triggerFilePopup.on('click', function() {
            if (!$messageInput.prop('disabled')) {
                $messageInput.prop('disabled', true).val('');
                $startRecording.prop('disabled', true);
            }
        });

        // عند إرسال الرسالة -> إعادة تفعيل كل شيء
        $replyForm.on('submit', function() {
            $messageInput.prop('disabled', false);
            $startRecording.prop('disabled', false);
            $triggerFilePopup.prop('disabled', false);
        });
    });

    $('#triggerFilePopup').on('click', function(e) {
        e.stopPropagation(); // يمنع حدث الكليك من الوصول لحدث إغلاق البوب أب
        $('#fileTypePopup').toggleClass('d-none');
    });

    $('.file-option').on('click', function() {
        const mimes = $(this).data('mimes');
        const type = $(this).attr('title'); // image / document / audio

        // تعيين أنواع الملفات المسموحة
        $fileInput.attr('accept', mimes);

        // تخزين نوع الملف في الحقل المخفي
        $('#selectedType').val(type.toLowerCase());

        // إغلاق النافذة وفتح مستعرض الملفات
        $('#fileTypePopup').addClass('d-none');
        $fileInput.click();
    });

    $(document).on('click', function(e) {
        const $popup = $('#fileTypePopup');
        if (
            !$popup.is(e.target) &&
            !$popup.has(e.target).length &&
            !$('#triggerFilePopup').is(e.target) &&
            $('#triggerFilePopup').has(e.target).length === 0
        ) {
            $popup.addClass('d-none');
        }
    });

    // --- File Input & Preview ---
    $fileInput.on('change', function() {
        selectedFiles = Array.from(this.files);
        updateFilePreview();
    });

    function updateFilePreview() {
        const $preview = $('#filePreview');
        $preview.empty();

        if (!selectedFiles.length) return;

        selectedFiles.forEach((file, index) => {
            const $wrapper = $('<div>').addClass('p-2 border rounded text-center position-relative')
                .css({
                    maxWidth: '150px',
                    wordBreak: 'break-word'
                });

            const $removeBtn = $('<button type="button">&times;</button>')
                .addClass('btn btn-sm btn-danger position-absolute top-0 end-0 m-1')
                .attr('title', '{{ __('messenger::text.cancel') }}')
                .on('click', () => {
                    selectedFiles.splice(index, 1);
                    updateFilePreview();
                });

            $wrapper.append($removeBtn);

            const reader = new FileReader();
            const fileType = file.type;

            reader.onload = e => {
                if (fileType.startsWith('image/')) {
                    $wrapper.append(
                        `<img src="${e.target.result}" class="img-fluid rounded mb-1" style="max-height:100px;">`
                    );
                } else if (fileType.startsWith('audio/')) {
                    $wrapper.append(
                        `<audio controls class="w-100 mb-1">
        <source src="${e.target.result}" type="${fileType}">
    </audio>`
                    );
                } else {
                    $wrapper.append(
                        `<i class="fa-solid fa-file fa-2x text-secondary mb-1"></i>`);
                }
                $wrapper.append(`<div class="small">${file.name}</div>`);
                $preview.append($wrapper);
            };

            reader.readAsDataURL(file);
        });

        // Update the actual file input's files property to reflect removals
        const dt = new DataTransfer();
        selectedFiles.forEach(f => dt.items.add(f));
        $fileInput[0].files = dt.files;
    }

    // --- Audio Recording ---
    $('#startRecording').on('click', () => {
        navigator.mediaDevices.getUserMedia({
                audio: true
            })
            .then(stream => {
                mediaRecorder = new MediaRecorder(stream);
                audioChunks = [];

                mediaRecorder.ondataavailable = e => audioChunks.push(e.data);
                mediaRecorder.onstop = () => {
                    const audioBlob = new Blob(audioChunks, {
                        type: 'audio/webm' // Changed to webm for broader compatibility
                    });
                    const audioFile = new File([audioBlob],
                        'voice_message.webm', { // Changed to webm
                            type: 'audio/webm',
                            lastModified: Date.now()
                        });

                    $('#audioPreview').attr('src', URL.createObjectURL(audioBlob));
                    $('#audioPreviewContainer').removeClass('d-none');
                    $replyForm.data('voiceFile', audioFile);
                };

                mediaRecorder.start();
                $('#startRecording').addClass('d-none');
                $('#stopRecording').removeClass('d-none');
            })
            .catch(() => alert('{{ __('messenger::text.cancel') }} '));
    });

    $('#stopRecording').on('click', () => {
        if (mediaRecorder) {
            mediaRecorder.stop();
            $('#stopRecording').addClass('d-none');
            $('#startRecording').removeClass('d-none');
        }
    });

    $('#deleteRecording').on('click', function() {
        $('#audioPreview').attr('src', '');
        $('#audioPreviewContainer').addClass('d-none');
        voiceFile = null; // إذا كنت تستخدم متغير voiceFile
    });

    // --- Message Sending ---
    $replyForm.on('submit', function(e) {
        e.preventDefault();

        const messageText = $messageInput.val();
        const voiceFile = $replyForm.data('voiceFile');

        if (!messageText.trim() && selectedFiles.length === 0 && !voiceFile) {
            $messageInput.addClass('is-invalid');
            setTimeout(() => {
                $messageInput.removeClass('is-invalid');
            }, 3000);
            alert('{{ __('messenger::text.empty-message') }}');
            return;
        }

        const $sendButton = $('#sendButton');
        const $sendIcon = $sendButton.find('i');

        $sendButton.prop('disabled', true);
        $sendIcon.removeClass('bi-send-fill').addClass('spinner-border spinner-border-sm');

        const formData = new FormData();
        formData.append('msg_conversation_id', conversationId);
        formData.append('message', messageText);
        formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

        // اختيار نوع الملف بناءً على المحتوى
        let selectedType = $('#selectedType').val();

        if (!selectedType) {
            if (voiceFile) {
                selectedType = 'audio';
            } else if (selectedFiles.length > 0) {
                const mime = selectedFiles[0].type;
                if (mime.startsWith('image/')) {
                    selectedType = 'image';
                } else if (mime.startsWith('audio/')) {
                    selectedType = 'audio';
                } else {
                    selectedType = 'document';
                }
            } else if (messageText.trim()) {
                selectedType = 'document';
            }
        }

        formData.append('selected_type', selectedType);

        if (voiceFile) formData.append('files[]', voiceFile);
        selectedFiles.forEach(file => formData.append('files[]', file));

        $.ajax({
            url: '{{ url('/msg/send') }}',
            method: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(data) {
                try {
                    // إعادة تعيين الحقول
                    $replyForm.trigger('reset');
                    $messageInput.val('');
                    $('#filePreview').empty();
                    $('#audioPreviewContainer').addClass('d-none').find('audio').attr('src', '');
                    $replyForm.removeData('voiceFile');
                    $fileInput.val('');
                    selectedFiles = [];

                    // عرض الرسالة في نافذة الدردشة
                    renderMessage(data);
                    offset++;

                    updateConversationUI({
                        conversationId: conversationId,
                        message: data,
                        isIncoming: false
                    });

                } catch (err) {
                    console.error('Error handling sent message:', err);
                }
            },
            complete: function() {
                $sendButton.prop('disabled', false);
                $sendIcon.removeClass('spinner-border spinner-border-sm').addClass('bi-send-fill');
            },
            error: function(xhr) {
                let errorMessage = '{{ __('messenger::text.errorMessage') }}';

                try {
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        errorMessage = '{{ __('messenger::text.data-error') }} ' +
                            Object.values(xhr.responseJSON.errors).flat().join(', ');
                    } else if (xhr.status === 422 && xhr.responseJSON?.error) {
                        errorMessage = xhr.responseJSON.error;
                    } else if (xhr.status === 403) {
                        errorMessage = '{{ __('messenger::text.Unauthorized') }}';
                    } else if (xhr.status === 404) {
                        errorMessage = '{{ __('messenger::text.conversation_not_found') }}';
                    } else if (xhr.status === 500) {
                        errorMessage = '{{ __('messenger::text.server_error') }}';
                    }
                } catch (err) {
                    console.error('Error parsing AJAX error response:', err);
                }

                alert(errorMessage);
            }
        });

    });
</script>
<script>
    // --- Presence Channel for Online Status & Message Events ---
    let isReceiverOnline = false;
    let message_attente = [];

    function handlePendingMessages() {
        message_attente.forEach(msg => {
            if ({{ config('dcs.messenger.use_seen') == 1 ? 'true' : 'false' }}) {
                markMessageAsSeen(msg.id);
                console.log('👁️ Marked as seen:', msg.id);
            } else {
                markMessageAsDelivered(msg.id);
                console.log('✅ Marked as delivered:', msg.id);
            }
        });
        message_attente = [];
    }

    function markMessageAsDelivered(messageId) {
        axios.post('/msg/mark-delivered', {
            message_id: messageId
        });
    }

    function markMessageAsSeen(messageId) {
        axios.post('/msg/mark-seen', {
            message_id: messageId
        });
    }

    // Presence channel
    window.Echo.join('chat.' + conversationId)
        .here((users) => {
            isReceiverOnline = users.some(user => user.id === receiverId);
            console.log('Receiver online:', isReceiverOnline);
        })
        .joining((user) => {
            if (user.id === receiverId) {
                isReceiverOnline = true;
                console.log('👤 Receiver joined');
                handlePendingMessages();
            }
        })
        .leaving((user) => {
            if (user.id === receiverId) {
                isReceiverOnline = false;
                console.log('👤 Receiver left');
            }
        });

    // Private events
    window.Echo.private('chat.' + conversationId)
        .listen('.message.new', (e) => {
            console.log('📩 New message:', e);
            renderMessage(e);
            offset++;
            scrollToBottom();

            if (isReceiverOnline && {{ config('dcs.messenger.use_seen') == 1 ? 'true' : 'false' }}) {
                markMessageAsSeen(e.id);
            } else if (isReceiverOnline) {
                markMessageAsDelivered(e.id);
            } else {
                message_attente.push(e);
                console.log('Receiver offline, added to pending:', e.id);
            }
        })
        .listen('.message.delivered', (e) => {
            console.log('✅ Delivered event:', e.delivered_at);
            renderMessage(e);
        })
        .listen('.message.seen', (e) => {
            console.log('👁️ Seen event:', e.seen);
            renderMessage(e);
        });
</script>
<script>
    //code loadmore messages
    let isLoading = false;
    let lastMessageId = null;

    function handleLoadMore() {
        if (isLoading) return;
        isLoading = true;

        lastMessageId = $('#messagesContainer [id^="msg-"]').first().attr('id')?.replace('msg-', '');

        $('#loadMoreBtn').text('{{ __('messenger::text.loadMessage') }}');

        const chatBox = $('#chatBox');
        const previousScrollTop = chatBox.scrollTop();

        $.ajax({
            url: `/msg/load-more/${conversationId}`,
            method: 'GET',
            data: {
                before_id: lastMessageId,
            },
            success: function(data) {
                if (data.length === 0) {
                    $('#loadMoreWrapper').remove(); // لا مزيد من الرسائل
                    return;
                }

                const frag = $(document.createDocumentFragment());
                data.forEach(msg => {
                    const messageElement = renderMessage(msg, true);
                    frag.append(messageElement);
                });

                // ✅ إخفاء الرسالة المحددة سابقًا وتنبيهها
                if (window.messageId) {
                    const targetMsg = document.getElementById(`msg-${window.messageId}`);
                    if (targetMsg) targetMsg.remove();

                    const alertDiv = document.getElementById('loadBetweenMessagesAlert');
                    if (alertDiv) alertDiv.remove();
                }

                $('#loadMoreWrapper').before(frag);

                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        chatBox.scrollTop(previousScrollTop);
                        isLoading = false;
                        $('#loadMoreBtn').text('{{ __('messenger::text.loadmore') }}');
                        $('#loadMoreWrapper').prependTo('#messagesContainer');
                    });
                });
            },
            error: function() {
                isLoading = false;
                $('#loadMoreBtn').text('{{ __('messenger::text.errorloadmore') }}');
            }
        });
    }

    $(document).on('click', '#loadMoreBtn', handleLoadMore);
</script>
