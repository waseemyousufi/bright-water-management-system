import { defineConfig } from 'vite';
import path from 'path';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

const cacheBaseDir = process.env.LOCALAPPDATA || process.env.TEMP || process.cwd();

export default defineConfig({
    cacheDir: path.resolve(cacheBaseDir, 'vite-cache-inventra-erp'),
    plugins: [
        laravel({
            input: ['resources/src/main.js', 'resources/src/login.js'],
            refresh: true,
        }),
        vue({
            template: {
                compilerOptions: {
                    compatConfig: { MODE: 2 },
                },
            },
        }),
    ],
    resolve: {
        dedupe: ['vue'],
        alias: [
            // use the compatibility build so many Vue 2 libraries work under Vue 3
            { find: /^vue$/, replacement: '@vue/compat' },
            { find: /^vue-awesome-swiper$/, replacement: 'vue-awesome-swiper/src/index.js' },
            { find: /^swiper\/dist\/js\/swiper\.js$/, replacement: 'swiper/dist/js/swiper.esm.bundle.js' },
            { find: /^vue-popperjs$/, replacement: path.resolve(process.cwd(), 'resources/src/shims/vue-popperjs.js') },
            { find: /^vue-lazyload$/, replacement: path.resolve(process.cwd(), 'resources/src/shims/vue-lazyload.js') },
            { find: /^lodash$/, replacement: path.resolve(process.cwd(), 'resources/src/shims/lodash-esm.js') },
            { find: /^@johmun\/vue-tags-input$/, replacement: path.resolve(process.cwd(), 'resources/src/shims/vue-tags-input.js') },
        ],
    },
    optimizeDeps: {
        include: ['xlsx'],
        exclude: ['vee-validate', 'vue-flag-icon', 'vue-upload-multiple-image', 'vue-excel-xlsx', 'vue-router'],
    },
    css: {
        preprocessorOptions: {
            scss: {
                // Keep legacy Sass warnings quiet until the styles are migrated to @use/@forward.
                silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function'],
            },
        },
    },
    define: {
        __VUE_OPTIONS_API__: true,
        __VUE_PROD_DEVTOOLS__: false,
    },
    server: {
        watch: {
            // Avoid EBUSY on Windows by waiting for file writes to fully finish
            // before Vite tries to read updated files during HMR.
            awaitWriteFinish: {
                stabilityThreshold: 300,
                pollInterval: 50,
            },
        },
    },
});
