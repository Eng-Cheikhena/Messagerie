<script>
    $(document).ready(function() {
        $('#replyForm').on('submit', function(e) {
            e.preventDefault();

            $.ajax({
                url: '{{ url('/msg/send') }}',
                type: 'POST',
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(data) {
                    $('#messageInput').val('');
                    $('#chatBox').append(`
                        <div class="d-flex justify-content-end mb-3">
                            <div class="text-end">
                                <div class="message-bubble message-sender">
                                    ${data.message}
                                </div>
                                <div class="message-time">${new Date(data.created_at).toLocaleString()}</div>
                            </div>
                        </div>
                    `);
                    $('#chatBox').scrollTop($('#chatBox')[0].scrollHeight);
                },
                error: function(xhr) {
                    alert('Message failed to send.');
                }
            });
        });
    });
</script>
