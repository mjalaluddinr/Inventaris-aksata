const statusClassNames = {
    error: ['text-rose-700'],
    info: ['text-slate-600'],
    success: ['text-emerald-700'],
};

const setStatus = (element, message, type = 'info') => {
    if (!element) {
        return;
    }

    element.textContent = message;
    element.classList.remove(...Object.values(statusClassNames).flat());
    element.classList.add(...(statusClassNames[type] || statusClassNames.info));
};

const readCurrentPosition = () => new Promise((resolve, reject) => {
    if (!navigator.geolocation) {
        reject(new Error('Browser ini tidak mendukung pembacaan lokasi.'));
        return;
    }

    navigator.geolocation.getCurrentPosition(
        resolve,
        (error) => {
            const messages = {
                1: 'Izin lokasi ditolak. Aktifkan izin lokasi untuk melanjutkan.',
                2: 'Lokasi perangkat tidak tersedia. Periksa pengaturan lokasi lalu coba lagi.',
                3: 'Pembacaan lokasi terlalu lama. Coba lagi.',
            };

            reject(new Error(messages[error.code] || 'Lokasi perangkat gagal dibaca.'));
        },
        { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 },
    );
});

const postPosition = async (url, position) => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!csrfToken) {
        throw new Error('Token keamanan tidak tersedia. Muat ulang halaman lalu coba lagi.');
    }

    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
        }),
    });

    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('application/json')) {
        if (response.redirected && new URL(response.url).origin === window.location.origin) {
            window.location.assign(response.url);
            return null;
        }

        throw new Error('Server tidak mengembalikan respons verifikasi lokasi yang valid.');
    }

    const payload = await response.json();

    return { response, payload };
};

const initializeLocationGate = (body) => {
    const button = document.querySelector('[data-location-verify]');
    const status = document.querySelector('[data-location-status]');
    const checkUrl = body.dataset.geoCheckUrl;

    if (!button || !checkUrl) {
        return;
    }

    button.addEventListener('click', async () => {
        button.disabled = true;
        setStatus(status, 'Meminta lokasi perangkat...', 'info');

        try {
            const position = await readCurrentPosition();
            const result = await postPosition(checkUrl, position);
            if (!result) {
                return;
            }

            if (!result.response.ok) {
                setStatus(status, result.payload.message || 'Lokasi tidak dapat diverifikasi.', 'error');
                return;
            }

            setStatus(status, result.payload.message, 'success');

            if (typeof result.payload.redirect_url === 'string') {
                window.location.assign(result.payload.redirect_url);
            }
        } catch (error) {
            console.error('Gagal memverifikasi lokasi perangkat.', error);
            setStatus(status, error.message, 'error');
        } finally {
            button.disabled = false;
        }
    });
};

const initializeLocationHeartbeat = (body) => {
    const checkUrl = body.dataset.geoCheckUrl;
    if (!checkUrl || body.hasAttribute('data-geo-gate-page')) {
        return;
    }

    let checkInProgress = false;
    let warningDisplayed = false;

    const checkLocation = async () => {
        if (checkInProgress || document.visibilityState === 'hidden') {
            return;
        }

        checkInProgress = true;

        try {
            const position = await readCurrentPosition();
            const result = await postPosition(checkUrl, position);

            if (!result) {
                return;
            }

            if (!result.response.ok) {
                if (typeof result.payload.verify_url === 'string') {
                    window.location.assign(result.payload.verify_url);
                    return;
                }

                throw new Error(result.payload.message || 'Lokasi tidak dapat diverifikasi.');
            }

            warningDisplayed = false;
        } catch (error) {
            console.error('Pengecekan lokasi berkala gagal.', error);
            if (!warningDisplayed && typeof window.showToast === 'function') {
                window.showToast('Lokasi belum dapat diverifikasi. Periksa izin lokasi dan koneksi internet.', 'error');
                warningDisplayed = true;
            }
        } finally {
            checkInProgress = false;
        }
    };

    checkLocation();
    window.setInterval(checkLocation, 30000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            checkLocation();
        }
    });
};

const initializeAdminLocationForm = () => {
    const form = document.querySelector('[data-admin-location-form]');
    if (!form) {
        return;
    }

    const status = form.querySelector('[data-location-status]');
    const submitButton = form.querySelector('button[type="submit"]');
    let submittingWithCoordinates = false;
    let readingCoordinates = false;

    form.addEventListener('submit', async (event) => {
        if (submittingWithCoordinates) {
            submittingWithCoordinates = false;
            return;
        }

        event.preventDefault();
        if (readingCoordinates || !submitButton) {
            return;
        }

        readingCoordinates = true;
        submitButton.disabled = true;
        setStatus(status, 'Membaca lokasi perangkat...', 'info');

        try {
            const position = await readCurrentPosition();
            const latitudeInput = form.querySelector('[name="latitude"]');
            const longitudeInput = form.querySelector('[name="longitude"]');

            if (!(latitudeInput instanceof HTMLInputElement) || !(longitudeInput instanceof HTMLInputElement)) {
                throw new Error('Formulir lokasi tidak lengkap. Muat ulang halaman lalu coba lagi.');
            }

            latitudeInput.value = position.coords.latitude.toFixed(8);
            longitudeInput.value = position.coords.longitude.toFixed(8);
            submittingWithCoordinates = true;
            setStatus(status, 'Lokasi terbaca. Menyimpan titik pusat...', 'success');
            submitButton.disabled = false;
            form.requestSubmit(submitButton);
        } catch (error) {
            console.error('Gagal membaca lokasi untuk titik pusat admin.', error);
            setStatus(status, error.message, 'error');
            submitButton.disabled = false;
            readingCoordinates = false;
        }
    });
};

export const initializeGeoLocation = () => {
    const body = document.body;
    if (!body) {
        return;
    }

    if (body.hasAttribute('data-geo-gate-page')) {
        initializeLocationGate(body);
        return;
    }

    initializeAdminLocationForm();
    initializeLocationHeartbeat(body);
};
