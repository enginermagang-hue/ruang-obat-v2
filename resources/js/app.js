import './bootstrap';
import Alpine from 'alpinejs';
import * as FloatingUIDOM from '@floating-ui/dom';
import _ from 'lodash';

// Preline datepicker memakai lodash global (`_`).
window._ = _;

// Preline select dengan `dropdownScope: "window"` membutuhkan Floating UI
// untuk memindahkan dropdown ke <body> dan menghitung posisinya.
window.FloatingUIDOM = FloatingUIDOM;

// Preline v5 — impor per plugin sesuai kebutuhan halaman agar bundle tetap
// ringan (NFR Pustu <500KB).
//
// Catatan: package.json Preline menandai `sideEffects` hanya untuk entry
// tertentu, jadi Vite membuang plugin yang diimpor murni untuk auto-init.
// `vite.config.js` menimpa flag itu lewat plugin `prelineSideEffects`.
import 'preline/plugins/overlay';
import 'preline/plugins/dropdown';
import 'preline/plugins/select';
import 'preline/plugins/datepicker';
import 'preline/plugins/toggle-password';
import 'preline/plugins/strong-password';
import 'preline/plugins/file-upload';
import 'preline/plugins/input-number';
import 'preline/plugins/pin-input';
import 'preline/plugins/combobox';
import 'preline/plugins/tabs';

// Komponen Alpine per halaman.
import './auth/login';
import './components/app-shell';
import './components/combobox';
import './components/confirm-dialog';
import './components/data-table';
import './components/dashboard-chart';
import './components/distribution-form';
import './components/drug-import';
import './components/forecast-detail';
import './components/forecast-form';
import './components/form-async';
import './components/line-items';
import './components/lplpo-detail';
import './components/lplpo-form';
import './components/notification-bell';
import './components/notification-page';
import './components/opname-detail';
import './components/opname-draft-form';
import './components/opname-form';
import './components/pin';
import './components/po-detail';
import './components/po-form';
import './components/preline-bind';
import './components/profile-page';
import './components/receipt-detail';
import './components/receipt-form';
import './components/receive-check';
import './components/request-detail';
import './components/request-form';
import './components/rko-detail';
import './components/rko-form';
import './components/role-editor';
import './components/rupiah';
import './components/settings-page';
import './components/stock-picker';
import './components/stock-lot';
import './components/stock-drug';
import './components/supplier-import';
import './components/toast';
import './components/usage-detail';
import './components/usage-form';

window.Alpine = Alpine;

Alpine.start();
