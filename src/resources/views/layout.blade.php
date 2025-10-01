@extends (config('dcs.messenger.layout'))

@section('module-css')
    {{-- <link href="{{URl::assets(vendor/dcs/messenger/assets/css/my_style.css}}" rel="stylesheet"> --}}
    <link href="{{ URL::asset('vendor/dcs/messenger/css/my_style.css') }}" rel="stylesheet">
    {{-- <link href="{{ URL::asset('app-assets/pages/app-chat.css') }}" --}}
@endsection


@section('module-js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.15.0/dist/echo.iife.js"></script>
    {{-- <script src="/vendor/dcs/messenger/js/app.js"></script> --}}
    <script src="{{ URL::asset('vendor/dcs/messenger/js/app.js') }}" rel="stylesheet"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment/locale/ar.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment/locale/fr.js"></script>
    <script>
        const userLocale = {!! json_encode(app()->getLocale()) !!};
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">


    <script>
        //code of format date
        function formatDateTime(dateString) {
            const date = new Date(dateString);
            const options = {
                day: '2-digit',
                month: 'short',
                hour: '2-digit',
                minute: '2-digit',
                hour12: true,
            };

            return date.toLocaleString('en-US', options).replace(',', '');
        }
    </script>
    <script>
        //code of moment js
        document.addEventListener('DOMContentLoaded', function() {
            const localeToUse = (userLocale === 'ar' || userLocale === 'fr') ? userLocale : 'en';

            moment.locale(localeToUse);

            function updateTimes() {
                document.querySelectorAll('.dynamic-time').forEach(el => {
                    const timestamp = el.dataset.timestamp;
                    if (timestamp) {
                        el.textContent = moment(timestamp).fromNow();
                    } else {
                        el.textContent = '...';
                    }
                });
            }

            updateTimes();

            setInterval(updateTimes, 60000);
        });
    </script>

    @push('scripts')
        <script>
            window.translations = {
                between_messages_alert: @json(__('messenger::text.between_messages_alert')),
                view_messages: @json(__('messenger::text.view_messages')),
                noResults: "{{ trans('messenger::text.no_matching_messages') }}",
                searchError: "{{ trans('messenger::text.search_error') }}"
            };
            window.crypt_messageId = {{ $messageId ?? 'null' }};
            window.messageGapCount = {{ $gapCount ?? 0 }};

            const storageUrl = "{{ asset('storage') }}/";
            const defaultUserPhoto = "{{ asset('assets/images/dcs.jfif') }}";

            const searchInput = document.getElementById('conversationSearchInput');
            const clearBtn = document.getElementById('clearConversationSearch');
            const messageSearchResults = document.getElementById('messageSearchResults');
            const messageResultsList = document.getElementById('messageResultsList');

            let debounceTimeout = null;

            // ✅ دالة التمرير للرسالة مع gapCount
            function scrollToMessage(messageId, gapCount = 0) {
                console.log('Attempting to scroll to message:', messageId, 'with gapCount:', gapCount);

                const messageElement = document.getElementById(`msg-${messageId}`);

                if (messageElement) {
                    messageElement.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                    messageElement.classList.add('bg-warning', 'rounded');

                    // ✅ إزالة التنبيه القديم
                    const oldAlert = document.getElementById('loadBetweenMessagesAlert');
                    if (oldAlert) {
                        oldAlert.remove();
                    }

                    // ✅ إضافة تنبيه gapCount إذا كان أكبر من 0
                    if (gapCount > 0) {
                        const alertDiv = document.createElement('div');
                        alertDiv.id = 'loadBetweenMessagesAlert';
                        alertDiv.className = 'alert alert-info text-center my-2';
                        alertDiv.style.cursor = 'pointer';
                        alertDiv.innerHTML = window.translations.between_messages_alert.replace(':count',
                            `<strong>${gapCount}</strong>`);
                        messageElement.insertAdjacentElement('afterend', alertDiv);

                        console.log('Gap count alert added:', gapCount);
                    }

                    setTimeout(() => {
                        messageElement.classList.remove('bg-warning');
                    }, 3000);

                    console.log('Successfully scrolled to message');
                } else {
                    console.warn(`Message element #msg-${messageId} not found in DOM`);
                }
            }

            // ✅ عند تحميل الصفحة لأول مرة
            document.addEventListener('DOMContentLoaded', function() {
                const msgId = window.crypt_messageId || null;
                const gapCount = window.messageGapCount || 0;

                console.log('DOMContentLoaded - messageId:', msgId, 'gapCount:', gapCount);

                if (msgId) {
                    setTimeout(() => {
                        scrollToMessage(msgId, gapCount);
                    }, 200);
                }
            });

            // ✅ فلترة المحادثات محلياً
            function filterLocalConversations(query) {
                let found = false;
                document.querySelectorAll('.conversation-item').forEach(item => {
                    const name = (item.dataset.name || '').toLowerCase();
                    const phone = (item.dataset.phone || '').toLowerCase();
                    const message = (item.dataset.message || '').toLowerCase();
                    const file = (item.dataset.file || '').toLowerCase();

                    const matches = name.includes(query) || phone.includes(query) || message.includes(query) || file
                        .includes(query);
                    item.style.display = matches ? 'block' : 'none';
                    if (matches) found = true;
                });
                return found;
            }

            // ✅ عرض نتائج البحث
            function renderResults(data, isMessageSearch = false) {
                messageResultsList.innerHTML = '';
                if (data.length > 0) {
                    data.forEach(item => {
                        const otherUser = isMessageSearch ? item.other_user : (item.sender.id === {{ $user->id }} ?
                            item.receiver : item.sender);
                        const photoUrl = otherUser.profile_photo_path ?
                            (otherUser.profile_photo_path.startsWith('http') ? otherUser.profile_photo_path :
                                storageUrl + otherUser.profile_photo_path) :
                            defaultUserPhoto;

                        let info = '';
                        if (isMessageSearch) {
                            const createdAt = new Date(item.created_at);
                            const formattedDate = createdAt.toLocaleDateString('en-GB');
                            info = item.files.length > 0 ?
                                `<br><small class="text-muted">${item.files.map(f => f.file_name).join(', ')}</small>` :
                                `<br><small class="text-muted">${item.message}</small>`;
                            info += `<div><small class="text-muted">${formattedDate}</small></div>`;
                        } else {
                            info = item.lastMessage?.files?.length > 0 ?
                                `<br><small class="text-muted">${item.lastMessage.files.map(f => f.file_name).join(', ')}</small>` :
                                `<br><small class="text-muted">${item.lastMessage?.message || ''}</small>`;
                        }

                        const html = `
<a href="javascript:void(0)"
   class="list-group-item list-group-item-action open-chat"
   data-conversation="${isMessageSearch ? item.encrypted_conversation_id : item.encrypted_id}"
   ${isMessageSearch ? `data-message="${item.encrypted_id}"` : ''}>
   <div class="d-flex align-items-center">
       <img src="${photoUrl}" alt="${otherUser.name}" class="rounded-circle me-3" style="width:40px; height:40px; object-fit:cover;">
       <div>
           <strong>${otherUser.name}</strong>
           ${info}
       </div>
   </div>
</a>`;

                        messageResultsList.innerHTML += html;
                    });
                } else {
                    messageResultsList.innerHTML = `<p class="text-muted p-2">${window.translations.noResults}</p>`;
                }
                messageSearchResults.classList.remove('d-none');
            }

            // ✅ معالج واحد فقط للنقر على نتائج البحث (إزالة التكرار)
            document.addEventListener('click', function(e) {
                const target = e.target.closest('.open-chat');
                if (target) {
                    e.preventDefault();

                    const convId = target.dataset.conversation;
                    const msgId = target.dataset.message || null;

                    console.log('Opening conversation:', convId, 'with message:', msgId);

                    let url = `/msg/chat/${convId}`;
                    if (msgId) url += `?message_id=${msgId}`;

                    fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(res => res.text())
                        .then(html => {
                            document.getElementById('chatBox').innerHTML = html;
                            messageSearchResults.classList.add('d-none');
                            messageResultsList.innerHTML = '';

                            // ✅ استخراج البيانات من HTML
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = html;

                            const scripts = tempDiv.querySelectorAll('script');
                            let extractedMessageId = null;
                            let extractedGapCount = 0;

                            scripts.forEach(script => {
                                const scriptContent = script.textContent;

                                // استخراج messageId
                                const messageIdMatch = scriptContent.match(
                                    /window\.crypt_messageId\s*=\s*(\d+|null)/);
                                if (messageIdMatch && messageIdMatch[1] !== 'null') {
                                    extractedMessageId = parseInt(messageIdMatch[1]);
                                }

                                // استخراج gapCount
                                const gapCountMatch = scriptContent.match(
                                    /window\.messageGapCount\s*=\s*(\d+)/);
                                if (gapCountMatch) {
                                    extractedGapCount = parseInt(gapCountMatch[1]);
                                }
                            });

                            console.log('Extracted - messageId:', extractedMessageId, 'gapCount:',
                                extractedGapCount);

                            // ✅ تحديث المتغيرات العامة
                            if (extractedMessageId !== null) {
                                window.crypt_messageId = extractedMessageId;
                            }
                            if (extractedGapCount !== undefined) {
                                window.messageGapCount = extractedGapCount;
                            }

                            // ✅ إعادة تنفيذ السكربتات
                            const chatBoxScripts = document.getElementById('chatBox').querySelectorAll('script');
                            chatBoxScripts.forEach(oldScript => {
                                const newScript = document.createElement('script');
                                if (oldScript.src) {
                                    newScript.src = oldScript.src;
                                    newScript.async = false;
                                } else {
                                    newScript.textContent = oldScript.textContent;
                                }
                                document.body.appendChild(newScript);
                                oldScript.remove();
                            });

                            // ✅ الانتظار ثم التمرير
                            setTimeout(() => {
                                if (extractedMessageId) {
                                    scrollToMessage(extractedMessageId, extractedGapCount);
                                }
                            }, 300);
                        })
                        .catch(err => console.error('Error loading conversation:', err));
                }
            });

            // ✅ البحث في المحادثات
            function searchInConversations(query) {
                fetch(`/msg/chat?search=${encodeURIComponent(query)}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(conversations => {
                        if (conversations.length > 0) {
                            renderResults(conversations, false);
                        } else {
                            searchInMessages(query);
                        }
                    })
                    .catch(() => {
                        messageResultsList.innerHTML = `<p class="text-danger p-2">${window.translations.searchError}</p>`;
                        messageSearchResults.classList.remove('d-none');
                    });
            }

            // ✅ البحث في الرسائل
            function searchInMessages(query) {
                fetch(`/msg/messages/search?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(messages => renderResults(messages, true))
                    .catch(() => {
                        messageResultsList.innerHTML = `<p class="text-danger p-2">${window.translations.searchError}</p>`;
                        messageSearchResults.classList.remove('d-none');
                    });
            }

            // ✅ مسح البحث
            function clearSearch() {
                searchInput.value = '';
                filterLocalConversations('');
                messageResultsList.innerHTML = '';
                messageSearchResults.classList.add('d-none');
                clearBtn.classList.add('d-none');
            }

            // ✅ مراقبة حقل البحث
            searchInput.addEventListener('input', () => {
                const query = searchInput.value.trim().toLowerCase();
                const foundLocal = filterLocalConversations(query);

                if (query.length > 0) {
                    clearBtn.classList.remove('d-none');
                } else {
                    clearBtn.classList.add('d-none');
                    messageSearchResults.classList.add('d-none');
                    messageResultsList.innerHTML = '';
                    return;
                }

                if (debounceTimeout) clearTimeout(debounceTimeout);
                debounceTimeout = setTimeout(() => {
                    if (query.length > 2 && !foundLocal) {
                        searchInConversations(query);
                    }
                }, 300);
            });

            clearBtn.addEventListener('click', clearSearch);
        </script>
    @endpush


    @stack('pdf_preview')

    @once
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.pdfPreviews && Array.isArray(window.pdfPreviews)) {
                    window.pdfPreviews.forEach(function(file) {
                        const loadingTask = pdfjsLib.getDocument(file.url);
                        loadingTask.promise.then(function(pdf) {
                            pdf.getPage(1).then(function(page) {
                                const scale = 0.9;
                                const viewport = page.getViewport({
                                    scale
                                });
                                const canvas = document.getElementById(file.id);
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
                            const canvas = document.getElementById(file.id);
                            if (canvas) canvas.style.display = 'none';
                        });
                    });
                }
            });
        </script>
    @endonce
    @stack('scripts')
@endsection
