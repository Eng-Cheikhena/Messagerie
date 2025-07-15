@extends (config('dcs.messenger.layout'))

@section('module-css')
    <link href="/vendor/dcs/messenger/assets/css/my_style.css" rel="stylesheet">
@endsection


@section('module-js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.15.0/dist/echo.iife.js"></script>
    <script src="/vendor/dcs/messenger/js/app.js"></script>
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
@endsection
