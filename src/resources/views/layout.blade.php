@extends (config('dcs.messenger.layout'))

@section('module-css')
    <link href="/vendor/dcs/messenger/assets/css/my_style.css" rel="stylesheet">
@endsection


@section('module-js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.15.0/dist/echo.iife.js"></script>
    <script src="/vendor/dcs/messenger/js/app.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment/locale/ar.js"></script> <!-- إذا كنت تريد اللغة العربية -->
    <script src="https://cdn.jsdelivr.net/npm/moment/locale/fr.js"></script>
    <script>
        const userLocale = {!! json_encode(app()->getLocale()) !!}; // 'ar' أو 'fr' أو 'en' مثلاً
    </script>


    <script>
        Pusher.logToConsole = true;

        window.Echo.connector.pusher.connection.bind('state_change', function(states) {
            console.log('🔄 Pusher connection state changed from', states.previous, 'to', states.current);
        });

        window.Echo.connector.pusher.connection.bind('error', function(err) {
            console.error('❌ Pusher connection error:', err);
        });

        window.Echo.connector.pusher.connection.bind('connected', function() {
            console.log('✅ Pusher connected successfully!');
        });

        window.Echo.connector.pusher.connection.bind('disconnected', function() {
            console.log('🔌 Pusher disconnected');
        });

        console.log('📊 Echo loaded:', typeof window.Echo !== 'undefined');
        console.log('📊 Pusher loaded:', typeof window.Pusher !== 'undefined');
    </script>
    <script>
        let isReceiverOnline = false;
        let message_attente = [];

        function handlePendingMessages() {

            message_attente.forEach(msg => {
                console.log('Handling pending message:');
                if ({{ config('dcs.messenger.use_seen') == 1 ? 'true' : 'false' }}) {
                    markMessageAsSeen(msg.id);
                    console.log('Marked message as seen:', msg.id);
                } else {
                    markMessageAsDelivered(msg.id);
                    console.log('Marked message as delivered:', msg.id);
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


        window.Echo.join('chat.' + conversationId)
            .here((users) => {
                isReceiverOnline = users.some(user => user.id === receiverId);
                console.log('Receiver online:', isReceiverOnline);

            })
            .joining((user) => {
                if (user.id === receiverId) {
                    isReceiverOnline = true;
                    console.log('Receiver joined');
                    handlePendingMessages()

                }
            })
            .leaving((user) => {
                if (user.id === receiverId) {
                    isReceiverOnline = false;
                    console.log('Receiver left');
                }
            });

        window.Echo.private('chat.' + conversationId)
            .listen('.message.new', (e) => {
                console.log('📩 New message :');
                renderMessage(e);
                offset++;
                scrollToBottom();

                const msg = e;

                if (isReceiverOnline && {{ config('dcs.messenger.use_seen') == 1 ? 'true' : 'false' }}) {
                    markMessageAsSeen(msg.id);
                } else if (isReceiverOnline) {
                    markMessageAsDelivered(msg.id);
                } else {
                    message_attente.push(msg);
                    console.log('Receiver offline, message added to pending:', msg.id);
                }
            });


        window.Echo.private('chat.' + conversationId)
            .listen('.message.delivered', (e) => {
                console.log('✅ Delivered message event received:', e.delivered_at);
                renderMessage(e);
                offset++;
                scrollToBottom();
            });

        window.Echo.private('chat.' + conversationId)
            .listen('.message.seen', (e) => {
                console.log('👁️ Message seen event received:', e.seen);

                renderMessage(e);
                offset++;
                scrollToBottom();
            });
    </script>
    <script>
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
        //code loadmore messages
        let isLoading = false;
        let lastMessageId = null;

        function handleLoadMore() {
            if (isLoading) return;
            isLoading = true;

            // 🟢 تحديث آخر رسالة مرئية حقيقية
            lastMessageId = $('#messagesContainer .message-bubble').first().closest('[id^="msg-"]').attr('id')?.replace(
                'msg-', '');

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
    <script>
        document.getElementById('toggle-dark-mode').addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
        });

        // عند تحميل الصفحة
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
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
    <script>
        //code of delete conversation
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('.delete-conversation-form');

            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();

                    if (!confirm("{{ __('messenger::text.delete_conversation') }}")) return;

                    const conversationId = form.dataset.id;
                    const url = "{{ url('msg/conversation/delete') }}/" + conversationId;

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
                                // حذف العنصر من الصفحة
                                const conversationElement = form.closest(
                                    '.conversation-item'
                                ); // تأكد أن العنصر الأب يحتوي على class
                                if (conversationElement) conversationElement.remove();

                                alert(data.message);
                            } else {
                                alert(data.error || 'حدث خطأ أثناء الحذف');
                            }
                        })
                        .catch(err => console.error(err));
                });
            });
        });
    </script>
    <script>
        //code of update conversation UI

        function saveConversationOrder() {
            const container = document.getElementById('conversationList');
            if (!container) return;
            const ids = Array.from(container.children).map(el => el.dataset.realId);
            localStorage.setItem('conversationOrder', JSON.stringify(ids));
        }

        function loadConversationOrder() {
            const order = localStorage.getItem('conversationOrder');
            if (!order) return;

            const orderArray = JSON.parse(order);
            const container = document.getElementById('conversationList');
            if (!container) return;

            orderArray.forEach(id => {
                const el = container.querySelector(`a[data-real-id="${id}"]`);
                if (el) {
                    container.appendChild(el);
                }
            });
        }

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
                    previewElem.textContent = message.message.length > 10 ? message.message.substring(0, 10) + '...' :
                        message.message;
                } else if (message.files?.length) {
                    const file = message.files[0];
                    previewElem.innerHTML = `<i class="${file.type}" title="${file.libelle}"></i>`;
                } else {
                    previewElem.innerHTML = `<em>لا توجد رسالة</em>`;
                }
            }

            const timeElem = convElement.querySelector('small.text-muted.dynamic-time');
            if (timeElem) {
                const currentTime = new Date().toISOString(); // استخدام الوقت الحالي
                timeElem.textContent = 'الآن';
                timeElem.setAttribute('data-timestamp', currentTime);
                timeElem.setAttribute('title', currentTime);

                convElement.dataset.lastMessageDate = currentTime;
            }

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

            setTimeout(() => {
                LatestConversations();
            }, 100);
        }

        function LatestConversations() {
            const container = document.getElementById('conversationList');
            if (!container) return;

            const items = Array.from(container.children);

            items.sort((a, b) => {
                const dateA = new Date(a.dataset.lastMessageDate || 0);
                const dateB = new Date(b.dataset.lastMessageDate || 0);
                return dateB - dateA; // ترتيب تنازلي (الأحدث أولاً)
            });

            items.forEach(item => container.appendChild(item));
        }
    </script>



    < @push('scripts') <script>
        //Code js of Users Modal
        document.addEventListener('DOMContentLoaded', function() {
            const defaultUserPhoto = "{{ asset('assets/images/dcs.jfif') }}";
            const storageUrl = "{{ asset('storage') }}/";

            let lastUserId = null;
            let hasMoreUsers = true;
            let loadedUsers = [];

            const usersModal = document.getElementById('usersModal');
            const usersList = document.getElementById('usersList');
            const loadMoreButton = document.getElementById('loadMoreUsers');
            const loadMoreWrapper = document.getElementById('loadMoreUsersWrapper');
            const searchInput = document.getElementById('userSearchInput');

            const translations = {
                loading_users: @json(__('messenger::text.load_users')),
                failed_users: @json(__('messenger::text.failed_users')),
                no_users_found: @json(__('messenger::text.no_users_found')),
                load_more_users: @json(__('messenger::text.load_more_users')),
            };

            function renderUser(user) {
                const photoUrl = user.profile_photo ?
                    storageUrl + user.profile_photo :
                    defaultUserPhoto;

                return `
                <a href="/msg/conversation/start/${user.id}" class="list-group-item list-group-item-action d-flex align-items-center">
                    <img src="${photoUrl}" alt="${user.name}" class="rounded-circle me-3" style="width:40px; height:40px; object-fit:cover;">
                    <div>
                        <div><strong>${user.name}</strong></div>
                        <div class="text-muted small">${user.phone ?? ''}</div>
                    </div>
                </a>
            `;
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

            function filterUsers(query) {
                const filtered = loadedUsers.filter(user =>
                    user.name.toLowerCase().includes(query) ||
                    (user.phone && user.phone.toLowerCase().includes(query))
                );
                renderUserList(filtered);
                loadMoreWrapper.classList.add('d-none');
            }

            function loadUsers(initial = false, search = '') {
                if (!hasMoreUsers && !search) return;

                if (initial) {
                    lastUserId = null;
                    loadedUsers = [];
                    usersList.innerHTML = `<p>${translations.loading_users}</p>`;
                }

                loadMoreButton.disabled = true;
                loadMoreButton.textContent = '...جارٍ التحميل';

                const params = new URLSearchParams();
                if (lastUserId && !search) {
                    params.append('last_id', lastUserId);
                }
                if (search) {
                    params.append('search', search);
                }

                fetch(`/msg/load-more-users?${params.toString()}`)
                    .then(res => res.json())
                    .then(data => {
                        if (initial) {
                            usersList.innerHTML = '';
                        }

                        if (search) {
                            // البحث يعرض فقط النتائج
                            renderUserList(data.users);
                            loadMoreWrapper.classList.add('d-none');
                        } else {
                            // تحميل عادي
                            data.users.forEach(user => {
                                loadedUsers.push(user);
                                usersList.innerHTML += renderUser(user);
                            });
                            if (data.users.length > 0) {
                                lastUserId = data.users[data.users.length - 1].id;
                            }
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


            // عند فتح المودال
            $('#openUserModal').on('click', function() {
                $('#usersModal').modal('show');
                searchInput.value = '';
                hasMoreUsers = true;
                loadUsers(true);
            });

            // عند الضغط على زر تحميل المزيد
            loadMoreButton.addEventListener('click', function() {
                loadUsers();
            });

            searchInput.addEventListener('input', function() {
                const query = this.value.trim().toLowerCase();
                if (query === '') {
                    renderUserList(loadedUsers);
                    loadMoreWrapper.classList.toggle('d-none', !hasMoreUsers);
                } else {
                    loadUsers(true, query); // بحث من السيرفر
                }
            });

        });
    </script>
    @endpush
    @push('scripts')
        <script>
            //Code js of scroll to message
            window.translations = {
                between_messages_alert: @json(__('messenger::text.between_messages_alert')),
                view_messages: @json(__('messenger::text.view_messages'))
            };
            window.messageGapCount = {{ $gapCount ?? 0 }};
            window.crypt_messageId = {{ $messageId ?? null }};

            document.addEventListener('DOMContentLoaded', function() {
                const params = new URLSearchParams(window.location.search);
                const gapCount = window.messageGapCount || 0;
                const crypt_messageId = window.crypt_messageId || null;

                if (crypt_messageId) {
                    const messageElement = document.getElementById(`msg-${crypt_messageId}`);

                    if (messageElement) {
                        // تمرير ناعم إلى الرسالة
                        messageElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });

                        // تمييز بصري مؤقت
                        messageElement.classList.add('bg-warning', 'rounded');

                        // ✅ عرض التنبيه تحت الرسالة إذا كانت هناك فجوة
                        if (gapCount > 0 && !document.getElementById('loadBetweenMessagesAlert')) {
                            const alertDiv = document.createElement('div');
                            alertDiv.id = 'loadBetweenMessagesAlert';
                            alertDiv.className = 'alert alert-info text-center my-2';
                            alertDiv.style.cursor = 'pointer';
                            alertDiv.innerHTML = `
    ${window.translations.between_messages_alert.replace(':count', `<strong>${gapCount}</strong>`)}

`;
                            messageElement.insertAdjacentElement('afterend', alertDiv);
                        }

                        setTimeout(() => {
                            messageElement.classList.remove('bg-warning');
                        }, 3000);
                    }
                }
            });
        </script>
    @endpush
    @push('scripts')
        <script>
            const storageUrl = "{{ asset('storage') }}/";
            const defaultUserPhoto = "{{ asset('assets/images/dcs.jfif') }}";

            const translations = {
                noResults: "{{ trans('messenger::text.no_matching_messages') }}",
                searchError: "{{ trans('messenger::text.search_error') }}"
            };

            const searchInput = document.getElementById('conversationSearchInput');
            const clearBtn = document.getElementById('clearConversationSearch');
            const messageSearchResults = document.getElementById('messageSearchResults');
            const messageResultsList = document.getElementById('messageResultsList');

            let debounceTimeout = null;

            // فلترة المحادثات محلياً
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

            // عرض النتائج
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

                        const link = isMessageSearch ?
                            `/msg/conversation/${item.encrypted_conversation_id}?message_id=${item.encrypted_id}` :
                            `/msg/conversation/${item.encrypted_id}`;

                        const html = `
                    <a href="${link}" class="list-group-item list-group-item-action">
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
                    messageResultsList.innerHTML = `<p class="text-muted p-2">${translations.noResults}</p>`;
                }
                messageSearchResults.classList.remove('d-none');
            }

            // البحث في المحادثات (من الباك‌اند)
            function searchInConversations(query) {
                fetch(`/msg/conversations?search=${encodeURIComponent(query)}`, {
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
                        messageResultsList.innerHTML = `<p class="text-danger p-2">${translations.searchError}</p>`;
                        messageSearchResults.classList.remove('d-none');
                    });
            }

            // البحث العميق في الرسائل
            function searchInMessages(query) {
                fetch(`/msg/messages/search?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(messages => renderResults(messages, true))
                    .catch(() => {
                        messageResultsList.innerHTML = `<p class="text-danger p-2">${translations.searchError}</p>`;
                        messageSearchResults.classList.remove('d-none');
                    });
            }

            // مسح البحث
            function clearSearch() {
                searchInput.value = '';
                filterLocalConversations('');
                messageResultsList.innerHTML = '';
                messageSearchResults.classList.add('d-none');
                clearBtn.classList.add('d-none');
            }

            // مراقبة الكتابة في خانة البحث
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
