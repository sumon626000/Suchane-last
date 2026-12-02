const start = document.querySelector('[data-start-camera]');
const video = document.querySelector('[data-attendance-camera]');
const error = document.querySelector('[data-camera-error]');
const token = document.querySelector('input[name="token"]');

if (start && 'BarcodeDetector' in window && navigator.mediaDevices?.getUserMedia) {
    const formats = await BarcodeDetector.getSupportedFormats().catch(() => []);
    if (formats.includes('qr_code')) {
        const detector = new BarcodeDetector({formats: ['qr_code']});
        let stream;
        let timer;
        function stop() {
            window.clearTimeout(timer);
            stream?.getTracks().forEach(track => track.stop());
            stream = null;
            video.hidden = true;
            start.disabled = false;
        }
        async function readFrame() {
            if (!stream) return;
            try {
                const result = await detector.detect(video);
                const value = result[0]?.rawValue;
                if (value && (/^[a-f0-9]{32}$/i.test(value) || /^https?:\/\/[^/?#]+\/a\/[a-f0-9]{32}$/i.test(value))) {
                    token.value = value;
                    stop();
                    token.focus();
                    return;
                }
                if (stream) timer = window.setTimeout(readFrame, 220);
            } catch {
                stop();
                error.hidden = false;
            }
        }
        start.hidden = false;
        start.addEventListener('click', async () => {
            start.disabled = true;
            error.hidden = true;
            try {
                stream = await navigator.mediaDevices.getUserMedia({video: {facingMode: {ideal: 'environment'}}});
                video.srcObject = stream;
                video.hidden = false;
                await video.play();
                await readFrame();
            } catch {
                stop();
                error.hidden = false;
            }
        });
        window.addEventListener('pagehide', stop);
    }
}
