import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import rtlcss from 'rtlcss';

/**
 * Mirrors the Arabic stylesheet (app-rtl.scss) for right-to-left layout.
 */
function rtl() {
    return {
        name: 'clearance-rtl',
        apply: 'build',
        generateBundle(_, bundle) {
            for (const file of Object.values(bundle)) {
                const names = [...(file.originalFileNames ?? []), file.name ?? '', ...(file.names ?? [])].join(' ');
                if (file.type === 'asset' && file.fileName.endsWith('.css') && names.includes('app-rtl')) {
                    file.source = rtlcss.process(String(file.source));
                }
            }
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/scss/app.scss', 'resources/scss/app-rtl.scss', 'resources/js/app.js'],
            refresh: true,
        }),
        rtl(),
    ],
    css: {
        preprocessorOptions: {
            scss: {
                // Bootstrap 5.3 still uses @import and global functions.
                silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function', 'mixed-decls'],
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
