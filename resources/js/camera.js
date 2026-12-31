const camera = document.querySelector('#camera');
if (camera) {
    const open = camera.querySelector('[data-open]');
    const close = camera.querySelector('[data-close]');
    const snap = camera.querySelector('[data-snap]');
    const use = camera.querySelector('[data-use]');
    const video = camera.querySelector('video');
    const preview = camera.querySelector('img');
    const input = camera.querySelector('input');
    const status = camera.querySelector('[role=status]');
    const original = preview.getAttribute('src');
    let url,
        capture,
        generation = 0;
    function stop() {
        generation++;
        video.srcObject?.getTracks().forEach((track) => track.stop());
        video.srcObject = null;
        video.hidden = snap.hidden = close.hidden = use.hidden = true;
        open.disabled = false;
    }
    function display(blob) {
        if (url) URL.revokeObjectURL(url);
        url = blob ? URL.createObjectURL(blob) : original;
        preview.hidden = !url;
        if (url) preview.src = url;
    }
    close.onclick = () => {
        stop();
        display(input.files[0]);
        status.textContent = '';
    };
    input.onchange = close.onclick;
    window.addEventListener('pagehide', stop);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stop();
    });
    open.onclick = async () => {
        stop();
        const request = generation;
        status.textContent = 'Waiting for camera…';
        open.disabled = true;
        close.hidden = false;
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            if (request !== generation) {
                stream.getTracks().forEach((track) => track.stop());
                return;
            }
            video.srcObject = stream;
            preview.hidden = true;
            video.hidden = snap.hidden = false;
            status.textContent = 'Frame your photograph, then capture.';
        } catch {
            stop();
            display(input.files[0]);
            status.textContent = 'Camera unavailable. Choose a photo from your device.';
        }
    };
    snap.onclick = () => {
        if (!video.videoWidth) return;
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        stop();
        const pending = generation;
        canvas.toBlob(
            (blob) => {
                if (!blob || pending !== generation) return;
                capture = blob;
                display(blob);
                open.textContent = 'Retake';
                close.hidden = use.hidden = false;
                status.textContent = 'Confirm this photo before saving.';
            },
            'image/jpeg',
            0.9,
        );
    };
    use.onclick = () => {
        try {
            const data = new DataTransfer();
            data.items.add(new File([capture], 'capture.jpg', { type: 'image/jpeg' }));
            input.files = data.files;
            status.textContent = 'Photo ready. Add a description and save.';
        } catch {
            status.textContent = 'Choose a photo using the file picker instead.';
        }
        stop();
    };
}
