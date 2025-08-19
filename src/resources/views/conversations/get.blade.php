@extends('messenger::layout')
@section('page-title')
    Conversation {{ isset($conversation->id) ? \Illuminate\Support\Facades\Crypt::encrypt($conversation->id) : 'N/A' }}
@endsection

@section('page-content')
    <button id="toggle-dark-mode">🌙/☀️</button>
    <div class="container">
        @php
            $otherUser = Auth::id() === $conversation->sender_id ? $conversation->receiver : $conversation->sender;
            $photo = $otherUser->profile_photo_path ?? null;
            $isExternal = $photo && Str::startsWith($photo, ['http://', 'https://']);
            $photoUrl = $photo ? ($isExternal ? $photo : asset('storage/' . $photo)) : asset('assets/images/dcs.jfif');
        @endphp

        <h3 class="mb-4 text-secondary pe-5">
            {{ trans('messenger::text.conversation_with', ['name' => $otherUser->name]) }}
        </h3>

        @php $authUser = auth()->user(); @endphp

        <!-- Chat Box -->
        <div class="card shadow-sm mb-3">
            <div class="card-body chat-container overflow-auto" id="chatBox" style="max-height: 500px;">
                <div id="messagesContainer">
                    <div id="loadMoreWrapper" class="text-center my-2">
                        <button id="loadMoreBtn"
                            class="btn btn-secondary btn-sm">{{ trans('messenger::text.loadmore') }}</button>
                    </div>
                    @foreach ($messages as $msg)
                        @php $isMine = $authUser->id === $msg->from; @endphp
                        <div class="d-flex {{ $isMine ? 'justify-content-end' : 'justify-content-start' }} mb-3"
                            id="msg-{{ $msg->id }}">
                            <div class="{{ $isMine ? 'text-end' : 'text-start' }}">
                                {{-- User Avatar (for receiver messages) --}}

                                @if (!$isMine)
                                    <div class="mb-1">
                                        <img src="{{ $photoUrl }}" alt="{{ $otherUser->name }}"
                                            class="rounded-circle me-2"
                                            style="width: 40px; height: 40px; object-fit: cover;">
                                    </div>
                                @endif

                                {{-- Message Text Bubble --}}
                                @if ($msg->message)
                                    <div class="message-bubble {{ $isMine ? 'message-sender' : 'message-receiver' }}">
                                        {{ $msg->message }}
                                    </div>
                                @endif

                                {{-- Attached Files --}}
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
                                    {{-- Check if it's an audio file: show in separate voice message container --}}

                                    @if (Str::startsWith($mime, 'audio/') || Str::startsWith($mime, 'video/'))
                                        <div class="text-center mb-2">
                                            <audio controls class="custom-audio {{ $audioClass }}" preload="metadata">
                                                <source src="{{ $fileUrl }}" type="{{ $mime }}">
                                                Your browser does not support the audio element.
                                            </audio>
                                            <div class="small text-truncate" style="visibility: hidden;">
                                                {{ basename($fileUrl) }}</div>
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
                                        <div
                                            class="message-bubble {{ $isMine ? 'message-sender' : 'message-receiver' }} mt-2">
                                            @if (Str::startsWith($mime, 'image/'))
                                                <a href="{{ $fileUrl }}" target="_blank">
                                                    <img src="{{ $fileUrl }}" alt="{{ $file->file_name }}"
                                                        class="img-fluid rounded"
                                                        style="max-width: 200px; max-height: 200px;">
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

                                {{-- Message Time and Status Icon --}}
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

                                    @if ($isMine)
                                        <form class="delete-message-form d-inline ms-2"
                                            data-id="{{ Crypt::encrypt($msg->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0"
                                                title="{{ __('messenger::text.delete_message') }}">
                                                <i class="las la-trash-alt la-lg"></i>
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

            </div>
        </div>

        <!-- Message Form -->
        @if (in_array($authUser->id, [$conversation->sender_sys_user_id, $conversation->receiver_sys_user_id]))
            <form id="replyForm" enctype="multipart/form-data">
                <input type="hidden" name="msg_conversation_id" value="{{ $conversation->id }}">
                <div id="filePreview" class="mt-3" d-flex flex-wrap gap-3></div>
                <div class="input-group mb-3 align-items-center">
                    <input type="text" name="message" id="messageInput" class="form-control"
                        placeholder="{{ trans('messenger::text.include_message') }}">

                    <!-- File Attach Button -->
                    <button type="button" class="btn btn-success position-relative" id="triggerFilePopup"
                        title="{{ trans('messenger::text.Files') }}">
                        <i class="la la-paperclip"></i>
                    </button>

                    <!-- Hidden File Input + Selected Type -->
                    <input type="file" id="fileInput" name="files[]" class="d-none" multiple>
                    <input type="hidden" name="selected_type" id="selectedType" value="">

                    <!-- File Type Popup -->
                    <div id="fileTypePopup" class="popup d-none file-popup-green">
                        <div class="d-flex flex-column">
                            @foreach ($MimesFromDB as $fileType)
                                <div class="d-flex align-items-center mb-2 gap-3">
                                    <i class="{{ $fileType->icon }} file-icon" data-mimes="{{ $fileType->mimes }}"
                                        title="{{ strtolower($fileType->Libelle) }}"></i>
                                    <span class="small">{{ $fileType->Libelle }}</span>
                                </div>
                            @endforeach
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
        const conversationId = {{ $conversation->id }};
        const receiverId =
            {{ auth()->id() === $conversation->sender_sys_user_id ? $conversation->receiver_sys_user_id : $conversation->sender_sys_user_id }};
        let authUserId = {{ auth()->id() }};
        let offset = {{ $messages->count() }};
        // let isLoading = false;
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
            $chatBox.scrollTop($chatBox[0].scrollHeight);
        }

        function renderMessage(msg, prepend = false) {
            // Prevent re-rendering an existing message unless explicitly prepending
            if ($(`#msg-${msg.id}`).length && !prepend) {
                const $status = $(`#msg-${msg.id} .message-status i`);

                if (msg.seen && {{ config('dcs.messenger.use_seen') == 1 ? 'true' : 'false' }}) {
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
            const textAlignClass = isMine ? 'text-end' : 'text-start';
            const bubbleClass = isMine ? 'message-bubble message-sender' : 'message-bubble message-receiver';
            const audioClass = isMine ? 'custom-audio audio-sender' : 'custom-audio audio-receiver';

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
                const isPDF = mime === 'application/pdf' || ext === 'pdf';
                const isAudio = mime.startsWith('audio/') || ['mp3', 'wav', 'ogg', 'webm', 'm4a'].includes(ext);
                let fileItemHtml = '';

                if (isImage) {
                    fileItemHtml = `
            <div class="${bubbleClass}">
                <a href="${fileUrl}" target="_blank">
                    <img src="${fileUrl}" alt="${fileName}" class="img-fluid rounded" style="max-width: 200px; max-height: 200px;">
                </a>
            </div>`;
                } else if (isAudio) {
                    fileItemHtml = `
            <div class="text-center mb-2">
        <audio controls class="custom-audio ${audioClass}" preload="metadata">
            <source src="${fileUrl}" type="${mime}">
            Your browser does not support the audio element.
        </audio>
        <div class="small text-truncate" style="visibility: hidden;">
            ${basename(fileUrl)}
        </div>
    </div>
`;
                } else if (isPDF) {
                    const canvasId = `pdf-canvas-${Date.now()}-${Math.floor(Math.random() * 1000)}`; // ID فريد
                    fileItemHtml = `
    <div class="${bubbleClass}" style="max-width: 220px;">
        <canvas id="${canvasId}" style="width: 100%; height: auto; max-height: 160px; border: 1px solid #ccc; border-radius: 10px;"></canvas>
        <div class="mt-2">
            <div style="word-break: break-word;">
                <strong><a href="${fileUrl}" target="_blank" class="text-decoration-none" style="color: inherit;">${fileName}</a></strong>
            </div>
            <div class="d-flex justify-content-between text-muted" style="font-size: 0.75rem;">
                <span>${displaySize}</span>
                <span>${ext.toUpperCase()}</span>
            </div>
        </div>
    </div>`;

                    setTimeout(() => {
                        const loadingTask = pdfjsLib.getDocument(fileUrl);
                        loadingTask.promise.then(function(pdf) {
                            pdf.getPage(1).then(function(page) {
                                const scale = 0.9;
                                const viewport = page.getViewport({
                                    scale
                                });

                                const canvas = document.getElementById(canvasId);
                                if (!canvas) return;

                                const context = canvas.getContext('2d');
                                canvas.height = viewport.height;
                                canvas.width = viewport.width;

                                const renderContext = {
                                    canvasContext: context,
                                    viewport: viewport
                                };
                                page.render(renderContext);
                            });
                        }).catch(function(error) {
                            console.error("PDF.js error:", error);
                            const canvas = document.getElementById(canvasId);
                            if (canvas) canvas.style.display = 'none';
                        });
                    }, 100);


                } else {
                    fileItemHtml = `
    <div class="${bubbleClass}">
        <a href="${fileUrl}" target="_blank" class="d-flex align-items-center gap-2 text-decoration-none">
            <i class="la la-file text-primary" style="font-size: 24px;"></i>
            <div class="text-start">
                <div><strong>${fileName}</strong></div>
                <small>${displaySize} • ${ext.toUpperCase()}</small>
            </div>
        </a>
    </div>`;
                }


                filesHtml += `<div class="file-attachment mt-2 ${textAlignClass}">${fileItemHtml}</div>`;
            });

            const useSeen = {{ config('dcs.messenger.use_seen') == 1 ? 'true' : 'false' }};
            let statusIconHtml = '';
            if (isMine) {
                let titleText;
                let iconClass = 'la-check';
                let colorClass = 'text-muted';

                if (msg.seen) {
                    iconClass = 'la-check-double';
                    colorClass = useSeen ? 'text-primary' : 'text-secondary';
                    titleText = '{{ __('messenger::text.status_message.seen') }}';
                } else if (msg.delivered_at) {
                    iconClass = 'la-check-double';
                    colorClass = 'text-secondary';
                    titleText = '{{ __('messenger::text.status_message.received') }}';
                } else {
                    titleText = '{{ __('messenger::text.status_message.sent') }}';
                }

                statusIconHtml = `<div class="message-status ms-2" data-id="${msg.id}">
        <i class="la ${iconClass} ${colorClass}" title="${titleText}"></i>
    </div>`;
            }


            const html = `
        <div class="d-flex ${justifyClass} mb-3" id="msg-${msg.id}">
            <div class="${textAlignClass}">
                ${!isMine ? `<div class="mb-1">
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <img src="/assets/images/dcs.jfif" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    </div>` : ''}

                ${msg.message ? `<div class="${bubbleClass}">${msg.message}</div>` : ''}
                ${filesHtml}
                <div class="message-time mt-1 d-flex align-items-center ${isMine ? 'justify-content-end' : 'justify-content-start'}">
                    <span>${formatDateTime(msg.created_at)}</span>

                    ${statusIconHtml}
                </div>
            </div>
        </div>`;

            if (prepend) {
                $messagesContainer.prepend(html);
            } else {
                $messagesContainer.append(html);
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


        $('.file-icon').on('click', function() {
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
                            `<audio controls class="w-100 mb-1"><source src="${e.target.result}" type="${fileType}"></audio>`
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

                        // تحديث قائمة المحادثات مباشرة - مع تمرير البيانات الصحيحة
                        if (typeof updateConversationUI === 'function') {
                            updateConversationUI({
                                conversationId: data.conversation_id,
                                message: data.message,
                                isIncoming: false
                            });
                            saveConversationOrder();
                        }
                        // إضافة استدعاء مباشر لإعادة الترتيب كضمان إضافي
                        setTimeout(() => {
                            LatestConversations();
                        }, 200);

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
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('.delete-message-form');

            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();

                    if (!confirm("{{ __('messenger::text.delete_message') }}")) return;

                    const messageId = form.dataset.id;
                    const url = "{{ url('msg/message/delete') }}/" + messageId;

                    fetch(url, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]')
                                    .value,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                const msgElement = document.getElementById("msg-" + data.id);
                                if (msgElement) {
                                    msgElement.style.transition = "opacity 0.3s ease";
                                    msgElement.style.opacity = 0;
                                    setTimeout(() => msgElement.remove(), 300);
                                }

                                alert(data.message);
                            } else {
                                alert(data.error || 'حدث خطأ أثناء حذف الرسالة');
                            }
                        })
                        .catch(err => console.error(err));
                });
            });
        });
    </script>



@endsection
