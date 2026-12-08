/* Shared camera and face-api helpers (plain script, no build step). */
window.FaceKit = {
    modelsLoaded: null,

    loadModels(url) {
        if (!window.faceapi) {
            return Promise.reject(new Error('Pustaka pengenalan wajah gagal dimuat. Periksa koneksi internet.'));
        }

        this.modelsLoaded ??= this.prepareBackend().then(() => Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(url),
            faceapi.nets.faceLandmark68TinyNet.loadFromUri(url),
            faceapi.nets.faceRecognitionNet.loadFromUri(url),
        ])).catch((error) => {
            this.modelsLoaded = null;
            throw error;
        });

        return this.modelsLoaded;
    },

    /** Use the GPU when the phone allows it; the default WASM backend needs extra files we do not ship. */
    async prepareBackend() {
        if (!(await faceapi.tf.setBackend('webgl').catch(() => false))) {
            await faceapi.tf.setBackend('cpu');
        }
        await faceapi.tf.ready();
    },

    async startCamera(video, facingMode) {
        if (!navigator.mediaDevices?.getUserMedia) {
            throw new Error('Kamera tidak tersedia. Buka halaman ini lewat HTTPS.');
        }

        this.stopCamera(video);
        video.srcObject = await navigator.mediaDevices.getUserMedia({
            audio: false,
            video: { facingMode, width: { ideal: 640 }, height: { ideal: 480 } },
        });
        await video.play();
    },

    stopCamera(video) {
        video.srcObject?.getTracks().forEach((track) => track.stop());
        video.srcObject = null;
    },

    /** Resolves with the single most prominent face and its 128-value descriptor, or undefined. */
    detect(input, inputSize = 320) {
        return faceapi
            .detectSingleFace(input, new faceapi.TinyFaceDetectorOptions({ inputSize, scoreThreshold: 0.5 }))
            .withFaceLandmarks(true)
            .withFaceDescriptor();
    },

    /**
     * Horizontal head turn from the 68 landmarks: nose tip against both jaw edges, on the raw
     * (unmirrored) frame. About 0 when facing ahead, positive when turned to the person's own left.
     */
    yaw(result) {
        const points = result.landmarks.positions;

        return (points[30].x - points[0].x) / (points[16].x - points[0].x) - 0.5;
    },

    /** JPEG data URL of the current video frame, at most 480px wide. */
    snapshot(video) {
        const scale = Math.min(1, 480 / video.videoWidth);
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

        return canvas.toDataURL('image/jpeg', 0.8);
    },
};
