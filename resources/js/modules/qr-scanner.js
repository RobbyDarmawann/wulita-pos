import { Html5Qrcode } from 'html5-qrcode';

// Modul pemindai QR kasir; hanya dimuat lewat @vite di halaman pemindaian (SKILL.md Bagian 2).
function focusManualField(inputId) {
    const element = inputId ? document.getElementById(inputId) : null;
    if (element && typeof element.focus === 'function') {
        element.focus();
    }
}

function mapCameraError(error) {
    const raw = String(error?.name || error?.message || error || '').toLowerCase();
    if (raw.includes('notallowed') || raw.includes('permission') || raw.includes('denied')) {
        return 'Izin kamera ditolak. Izinkan akses kamera di peramban atau ketik kode secara manual.';
    }
    if (raw.includes('notfound') || raw.includes('devicesnotfound') || raw.includes('no device')) {
        return 'Kamera tidak ditemukan pada perangkat ini. Silakan ketik secara manual.';
    }
    if (raw.includes('notreadable') || raw.includes('trackstart') || raw.includes('in use')) {
        return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi lain atau ketik secara manual.';
    }

    return 'Kamera tidak dapat diaktifkan. Silakan ketik secara manual.';
}

async function stopHtml5Scanner(scanner) {
    if (!scanner) {
        return;
    }
    try {
        if (scanner.isScanning) {
            await scanner.stop();
        }
    } catch {
        // Abaikan bila stream kamera sudah berhenti lebih dulu.
    }
    try {
        scanner.clear();
    } catch {
        // Abaikan bila kontainer kamera sudah dilepas saat navigasi.
    }
}

async function startCameraWithFallback(scanner, onDecode) {
    const scanConfig = { fps: 10, qrbox: { width: 180, height: 180 } };
    try {
        await scanner.start({ facingMode: 'environment' }, scanConfig, onDecode, () => {});
    } catch (error) {
        const raw = String(error?.name || error?.message || '').toLowerCase();
        if (!raw.includes('overconstrained')) {
            throw error;
        }
        // Kamera laptop tunggal kerap tidak memiliki mode environment; jatuh ke kamera depan.
        await scanner.start({ facingMode: 'user' }, scanConfig, onDecode, () => {});
    }
}

async function closeScannerFlow(ctx) {
    const active = ctx.scanner;
    ctx.scanner = null;
    ctx.isOpen = false;
    ctx.isStarting = false;
    await stopHtml5Scanner(active);
}

async function handleDecodedFlow(ctx, decodedText) {
    if (ctx.isHandlingScan) {
        return;
    }
    ctx.isHandlingScan = true;
    await closeScannerFlow(ctx);
    await ctx.$wire.call(ctx.actionName, String(decodedText || '').trim());
}

async function bootReaderFlow(ctx) {
    await stopHtml5Scanner(ctx.scanner);
    const scanner = new Html5Qrcode(ctx.readerId);
    ctx.scanner = scanner;
    try {
        await startCameraWithFallback(scanner, (text) => handleDecodedFlow(ctx, text));
        ctx.isStarting = false;
    } catch (error) {
        await closeScannerFlow(ctx);
        ctx.errorMessage = mapCameraError(error);
        focusManualField(ctx.manualInputId);
    }
}

async function openScannerFlow(ctx) {
    ctx.errorMessage = '';
    if (!window.isSecureContext) {
        ctx.errorMessage = 'Kamera hanya bisa dipakai lewat HTTPS. Ketik kode secara manual.';
        focusManualField(ctx.manualInputId);
        return;
    }
    if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
        ctx.errorMessage = 'Peramban ini tidak mendukung akses kamera. Silakan ketik secara manual.';
        focusManualField(ctx.manualInputId);
        return;
    }
    ctx.isOpen = true;
    ctx.isStarting = true;
    ctx.isHandlingScan = false;
    await ctx.$nextTick();
    await bootReaderFlow(ctx);
}

function buildScannerState([actionName, manualInputId, readerId]) {
    return {
        actionName,
        manualInputId,
        readerId,
        isOpen: false,
        isStarting: false,
        isHandlingScan: false,
        errorMessage: '',
        scanner: null,
        toggleScanner() {
            return this.isOpen ? closeScannerFlow(this) : openScannerFlow(this);
        },
        closeScanner() {
            return closeScannerFlow(this);
        },
        destroy() {
            closeScannerFlow(this);
        },
    };
}

function registerQrScanner() {
    if (!window.Alpine || window.__wulitaQrScannerRegistered) {
        return;
    }
    window.__wulitaQrScannerRegistered = true;
    window.Alpine.data('wulitaQrScanner', buildScannerState);
}

document.addEventListener('alpine:init', registerQrScanner);
if (window.Alpine) {
    registerQrScanner();
}
