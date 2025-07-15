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
        <canvas id="pdf-canvas-{{ $file->id }}"></canvas>

        <div class="mt-2">
            <div style="word-break: break-word;">
                <strong>
                    <a href="{{ $fileUrl }}" target="_blank" class="text-decoration-none" style="color: inherit;">
                        {{ $fileName }}
                    </a>
                </strong>
            </div>
            <div class="d-flex justify-content-between text-muted" style="font-size: 0.75rem;">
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
                <img src="{{ $fileUrl }}" alt="{{ $file->file_name }}" class="img-fluid rounded"
                    style="max-width: 200px; max-height: 200px;">
            </a>
        @else
            <div class="d-flex align-items-center gap-2 text-start">
                <i class="fa-solid fa-file fa-lg text-primary"></i>
                <div>
                    <div><strong><a href="{{ $fileUrl }}" target="_blank">{{ $fileName }}</a></strong></div>
                    <small>{{ $displaySize }} • {{ $ext }}</small>
                </div>
            </div>
        @endif
    </div>
@endif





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
                                                    <i class="fa-solid fa-file fa-lg text-primary"></i>
                                                    <div>
                                                        <div><strong><a href="{{ $fileUrl }}"
                                                                    target="_blank">{{ $fileName }}</a></strong></div>
                                                        <small>{{ $displaySize }} • {{ $ext }}</small>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif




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


    .pdf-bubble {
    display: inline-block;
    width: 175px;
    height: 170px;
    padding: 10px;
    border-radius: 20px;
    overflow: hidden;
    word-wrap: break-word;
    margin-bottom: 5px;
    font-size: 0.75rem;
    box-sizing: border-box;
    text-align: center; /* يساعد في التوسيط إن لم يعمل margin auto */
}

.pdf-bubble canvas {
    width: 155px;               /* العرض الثابت الذي تريده */
    height: 120px;
    border-radius: 10px;
    display: block;
    margin: 0 auto 5px auto;    /* لتوسيط canvas داخل الفقاعة */
    object-fit: contain;
}


.pdf-bubble a {
    font-size: 0.75rem;         /* توحيد خط رابط الاسم */
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.pdf-bubble .text-muted {
    font-size: 0.65rem;         /* حجم خط أصغر للمعلومات الإضافية */
}


.pdf-sender {
    background-color: lab(67.35% -62.32 42.06); /* نفس لون المرسل */
    color: #333;
}

.pdf-receiver {
    background-color: #f1f1f1; /* نفس لون المستقبل */
    color: #333;
}
