import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

/**
 * Inisialisasi klien WebSocket Laravel Echo untuk Reverb.
 * Sengaja dimuat lazy (dynamic import) dari `notification-bell` agar bundle
 * halaman operasional ringan tetap tidak memuat Pusher/Echo.
 *
 * @param {object} config
 * @param {string} [config.key]
 * @param {string} [config.host]
 * @param {number|string} [config.port]
 * @param {string} [config.scheme]
 * @returns {boolean} `true` bila klien siap.
 */
export function initEcho(config = {}) {
    const key = config.key ?? window.EchoConfig?.key;

    if (!key) {
        return false;
    }

    if (window.Echo) {
        return true;
    }

    window.Pusher = Pusher;

    const scheme = config.scheme ?? 'http';

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: config.host ?? window.location.hostname,
        wsPort: Number(config.port ?? 8080),
        wssPort: Number(config.port ?? 8080),
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });

    return true;
}
