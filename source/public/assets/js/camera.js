/* Live webcam capture for Event Check-in with fallback file upload */
document.addEventListener('DOMContentLoaded', () => {
    const startBtn = document.getElementById('startCameraBtn');
    const snapBtn = document.getElementById('snapPhotoBtn');
    const video = document.getElementById('checkinVideo');
    const canvas = document.getElementById('checkinCanvas');
    const preview = document.getElementById('checkinPreview');
    const dataInput = document.getElementById('checkinDataUrl');
    const statusText = document.getElementById('cameraStatus');

    if (!startBtn || !video || !canvas || !dataInput) return;
    let stream = null;

    startBtn.addEventListener('click', async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (statusText) statusText.textContent = 'Trình duyệt không hỗ trợ camera trực tiếp. Vui lòng chọn ảnh tải lên bên dưới.';
            return;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            video.srcObject = stream;
            video.classList.remove('d-none');
            snapBtn?.classList.remove('d-none');
            if (statusText) statusText.textContent = 'Camera đã sẵn sàng. Nhấn "Chụp ảnh" để lấy ảnh điểm danh.';
        } catch {
            if (statusText) statusText.textContent = 'Không thể truy cập camera. Vui lòng cấp quyền hoặc chọn ảnh tải lên bên dưới.';
        }
    });

    snapBtn?.addEventListener('click', () => {
        if (!video.videoWidth) return;
        canvas.width = Math.min(video.videoWidth, 960);
        canvas.height = Math.round(canvas.width * (video.videoHeight / video.videoWidth));
        const ctx = canvas.getContext('2d');
        ctx?.drawImage(video, 0, 0, canvas.width, canvas.height);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
        dataInput.value = dataUrl;
        if (preview) {
            preview.src = dataUrl;
            preview.classList.remove('d-none');
        }
        if (stream) {
            stream.getTracks().forEach((t) => t.stop());
            stream = null;
        }
        video.classList.add('d-none');
        snapBtn.classList.add('d-none');
        if (statusText) statusText.textContent = 'Đã chụp ảnh thành công. Nhấn "Gửi điểm danh" để hoàn tất.';
    });
});
