import axios from 'axios';
import Dropzone from 'dropzone';

window.axios = axios;
window.Dropzone = Dropzone;

// Jangan biarkan Dropzone memindai form secara otomatis; hanya elemen
// `data-hs-file-upload` yang diinisialisasi Preline.
Dropzone.autoDiscover = false;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Blade mengirim token lewat meta; header ini pelengkap XSRF-TOKEN cookie
// agar semua request Axios (termasuk POST /login) lolos CSRF.
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

if (csrfToken) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
}
