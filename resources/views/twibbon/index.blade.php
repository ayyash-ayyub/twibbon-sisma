@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ __('Generate Twibbon') }}</div>

                <div class="card-body">
                    <div id="twibbon-alert" class="alert alert-danger d-none" role="alert"></div>

                    <div class="twibbon-stage mx-auto mb-3">
                        <video id="camera" autoplay playsinline muted></video>
                        <canvas id="result" class="d-none"></canvas>
                        <img src="{{ asset('img/twibbon-frame.png') }}" alt="Frame Twibbon" class="twibbon-frame">
                    </div>

                    <div class="mb-3 mx-auto" style="max-width: 447px;">
                        <label for="resolusiInput" class="form-label">{{ __('Resolusi 2027!') }}</label>
                        <input type="text" id="resolusiInput" class="form-control" maxlength="20" placeholder="Tulis resolusimu..." autocomplete="off">
                        <div class="form-text text-end"><span id="resolusiCount">0</span>/20</div>
                    </div>

                    <div class="text-center">
                        <button type="button" id="btnCapture" class="btn btn-primary">
                            {{ __('Capture') }}
                        </button>
                        <button type="button" id="btnRetake" class="btn btn-secondary d-none">
                            {{ __('Ambil Ulang') }}
                        </button>
                        <a href="#" id="btnDownload" download="twibbon-ut.png" class="btn btn-success d-none">
                            {{ __('Download') }}
                        </a>
                        <button type="button" id="btnQrCode" class="btn btn-outline-primary d-none" data-bs-toggle="modal" data-bs-target="#qrCodeModal">
                            {{ __('QR Code') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="resolusiModal" tabindex="-1" aria-labelledby="resolusiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="resolusiModalLabel">{{ __('Resolusi 2027!') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                {{ __('Resolusi harus diisi sebelum capture.') }}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">{{ __('OK') }}</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="qrCodeModal" tabindex="-1" aria-labelledby="qrCodeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center">
            <div class="modal-header">
                <h5 class="modal-title" id="qrCodeModalLabel">{{ __('QR Code Presensi') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">{{ __('Tunjukkan QR ini untuk dipindai saat presensi.') }}</p>
                {!! QrCode::size(240)->generate($presensiUrl) !!}
            </div>
        </div>
    </div>
</div>

<style>
    .twibbon-stage {
        position: relative;
        width: 100%;
        max-width: 447px;
        aspect-ratio: 1 / 1;
        background-color: #000;
        overflow: hidden;
        border-radius: .25rem;
    }

    .twibbon-stage video,
    .twibbon-stage canvas {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .twibbon-frame {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
    }
</style>
@endsection

@push('scripts')
<script>
    (function () {
        const video = document.getElementById('camera');
        const canvas = document.getElementById('result');
        const btnCapture = document.getElementById('btnCapture');
        const btnRetake = document.getElementById('btnRetake');
        const btnDownload = document.getElementById('btnDownload');
        const btnQrCode = document.getElementById('btnQrCode');
        const alertBox = document.getElementById('twibbon-alert');
        const resolusiInput = document.getElementById('resolusiInput');
        const resolusiCount = document.getElementById('resolusiCount');
        const frameUrl = document.querySelector('.twibbon-frame').src;
        const SIZE = 447;

        // Instantiated lazily (not at parse time) because the Bootstrap JS
        // bundle loads as a deferred module and may not be on `window` yet
        // when this inline script first runs.
        let resolusiModal = null;

        function showResolusiModal() {
            if (!resolusiModal) {
                resolusiModal = new bootstrap.Modal(document.getElementById('resolusiModal'));
            }
            resolusiModal.show();
        }

        // Only one result is ever kept alive at a time; the previous object
        // URL is revoked before a new one is created so repeated captures
        // don't pile up blobs in browser memory.
        let capturedUrl = null;

        function revokeCapturedUrl() {
            if (capturedUrl) {
                URL.revokeObjectURL(capturedUrl);
                capturedUrl = null;
            }
        }

        resolusiInput.addEventListener('input', () => {
            resolusiCount.textContent = resolusiInput.value.length;
        });

        function showError(message) {
            alertBox.textContent = message;
            alertBox.classList.remove('d-none');
        }

        let stream = null;

        async function startCamera() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user' },
                    audio: false,
                });
                video.srcObject = stream;
            } catch (err) {
                showError('Tidak dapat mengakses kamera. Pastikan izin kamera diaktifkan.');
            }
        }

        function stopCamera() {
            if (stream) {
                stream.getTracks().forEach((track) => track.stop());
                stream = null;
            }
        }

        function loadFrameImage() {
            return new Promise((resolve, reject) => {
                const img = new Image();
                img.onload = () => resolve(img);
                img.onerror = reject;
                img.src = frameUrl;
            });
        }

        btnCapture.addEventListener('click', async () => {
            const resolusiText = resolusiInput.value.trim();
            if (resolusiText.length === 0) {
                showResolusiModal();
                return;
            }

            canvas.width = SIZE;
            canvas.height = SIZE;
            const ctx = canvas.getContext('2d');

            const vw = video.videoWidth;
            const vh = video.videoHeight;
            const side = Math.min(vw, vh);
            const sx = (vw - side) / 2;
            const sy = (vh - side) / 2;

            ctx.drawImage(video, sx, sy, side, side, 0, 0, SIZE, SIZE);

            const barY = 291;
            const barHeight = 40;
            ctx.fillStyle = 'rgba(0, 0, 0, 0.55)';
            ctx.fillRect(0, barY, SIZE, barHeight);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 22px Nunito, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(resolusiText, SIZE / 2, barY + barHeight / 2);

            try {
                const frameImg = await loadFrameImage();
                ctx.drawImage(frameImg, 0, 0, SIZE, SIZE);
            } catch (e) {
                showError('Gagal memuat frame twibbon.');
                return;
            }

            video.classList.add('d-none');
            canvas.classList.remove('d-none');
            btnCapture.classList.add('d-none');
            btnRetake.classList.remove('d-none');
            btnDownload.classList.remove('d-none');
            btnQrCode.classList.remove('d-none');

            canvas.toBlob((blob) => {
                revokeCapturedUrl();
                capturedUrl = URL.createObjectURL(blob);
                btnDownload.href = capturedUrl;
            }, 'image/png');

            stopCamera();
        });

        btnRetake.addEventListener('click', async () => {
            revokeCapturedUrl();
            canvas.classList.add('d-none');
            video.classList.remove('d-none');
            btnRetake.classList.add('d-none');
            btnDownload.classList.add('d-none');
            btnQrCode.classList.add('d-none');
            btnCapture.classList.remove('d-none');
            await startCamera();
        });

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showError('Browser ini tidak mendukung akses kamera.');
        } else {
            startCamera();
        }

        window.addEventListener('beforeunload', () => {
            stopCamera();
            revokeCapturedUrl();
        });
    })();
</script>
@endpush
