import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/public/home.css',
                'resources/css/public/about.css',
                'resources/css/public/contact-mobile.css',
                'resources/css/public/skeleton.css',
                'resources/css/public/rahkaran.css',
                'resources/css/public/site-header.css',
                'resources/css/public/sgkara.css',
                'resources/css/public/brand-utils.css',
                'resources/css/public/page-shell.css',
                'resources/css/public/pricing-hub.css',
                'resources/css/public/marketer-panel.css',
                'resources/css/public/affiliate.css',
                'resources/css/public/app-shell.css',
                'resources/css/public/calculator-mobile.css',
                'resources/css/public/error-pages.css',
                'resources/css/account-panel.css',
                'resources/css/auth-panel.css',
                'resources/js/powergrid.js',
                'resources/js/public/home.js',
                'resources/js/public/shop.js',
                'resources/js/public/skeleton.js',
                'resources/js/public/about-partners-marquee.js',
            ],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            vue: 'vue/dist/vue.esm-bundler.js',
        },
    },
});
