document.addEventListener('DOMContentLoaded', () => {
    const startBtn = document.getElementById('startCameraBtn');
    const switchBtn = document.getElementById('switchCameraBtn');
    const snapBtn = document.getElementById('snapPhotoBtn');
    const video = document.getElementById('checkinVideo');
    const canvas = document.getElementById('checkinCanvas');
    const preview = document.getElementById('checkinPreview');
    const dataInput = document.getElementById('checkinDataUrl');
    const statusText = document.getElementById('cameraStatus');

    if (!startBtn || !video || !canvas || !dataInput) {
        return;
    }

    let currentStream = null;
    let currentFacingMode = 'user';

    const setStatus = (message) => {
        if (statusText) {
            statusText.textContent = message;
        }
    };

    const stopStream = () => {
        if (currentStream) {
            currentStream.getTracks().forEach((track) => track.stop());
            currentStream = null;
        }
    };

    const openCamera = async (facingMode) => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Trình duyệt hoặc thiết bị không hỗ trợ camera trực tiếp. Vui lòng chọn ảnh từ thiết bị.');
            return;
        }

        stopStream();

        try {
            currentStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: facingMode } },
                audio: false,
            });
            video.srcObject = currentStream;
            await video.play();
            video.classList.remove('d-none');
            if (snapBtn) {
                snapBtn.classList.remove('d-none');
            }
            if (switchBtn) {
                switchBtn.classList.remove('d-none');
            }
            const label = facingMode === 'environment' ? 'sau' : 'trước';
            setStatus(`Camera ${label} đã sẵn sàng. Nhấn "Chụp ảnh" để lấy ảnh điểm danh.`);
        } catch (err) {
            const name = err && err.name ? err.name : '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                setStatus('Bạn đã từ chối quyền truy cập camera. Vui lòng cấp quyền trong trình duyệt hoặc chọn ảnh bên dưới.');
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                setStatus('Không tìm thấy camera trên thiết bị. Vui lòng chọn ảnh tải lên bên dưới.');
            } else {
                setStatus('Không thể khởi động camera lúc này. Vui lòng thử lại hoặc chọn ảnh tải lên bên dưới.');
            }
        }
    };

    startBtn.addEventListener('click', () => {
        openCamera(currentFacingMode);
    });

    if (switchBtn) {
        switchBtn.addEventListener('click', () => {
            currentFacingMode = currentFacingMode === 'user' ? 'environment' : 'user';
            openCamera(currentFacingMode);
        });
    }

    if (snapBtn) {
        snapBtn.addEventListener('click', () => {
            if (!video.videoWidth || !video.videoHeight) {
                setStatus('Camera chưa sẵn sàng. Vui lòng chờ một lát rồi thử chụp lại.');
                return;
            }
            const targetWidth = Math.min(video.videoWidth, 960);
            const targetHeight = Math.round(targetWidth * (video.videoHeight / video.videoWidth));
            canvas.width = targetWidth;
            canvas.height = targetHeight;
            const context = canvas.getContext('2d');
            if (!context) {
                setStatus('Không thể xử lý ảnh chụp trên trình duyệt này.');
                return;
            }
            context.drawImage(video, 0, 0, targetWidth, targetHeight);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
            dataInput.value = dataUrl;
            if (preview) {
                preview.src = dataUrl;
                preview.classList.remove('d-none');
            }
            stopStream();
            video.classList.add('d-none');
            snapBtn.classList.add('d-none');
            if (switchBtn) {
                switchBtn.classList.add('d-none');
            }
            setStatus('Đã chụp ảnh thành công. Nhấn "Gửi điểm danh" để hoàn tất.');
        });
    }

    window.addEventListener('beforeunload', stopStream);
});
