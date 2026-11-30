import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

/**
 * Preline menandai `sideEffects` hanya untuk sebagian entry di package.json.
 * Plugin yang diimpor murni untuk auto-init jadi dianggap bebas efek samping
 * dan dibuang Vite. Plugin ini menandai ulang `preline/plugins/*` agar tetap
 * ikut di bundle, sambil mempertahankan impor per plugin (bukan seluruh library).
 */
function prelineSideEffects() {
    return {
        name: 'preline-plugin-side-effects',
        enforce: 'pre',
        async resolveId(source, importer) {
            if (!source.startsWith('preline/plugins/')) {
                return null;
            }

            const resolved = await this.resolve(source, importer, { skipSelf: true });

            return resolved ? { ...resolved, moduleSideEffects: true } : null;
        },
    };
}

export default defineConfig({
    plugins: [
        prelineSideEffects(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
