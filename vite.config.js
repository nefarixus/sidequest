import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig(({ mode }) => {
    const port = parseInt(process.env.VITE_PORT || '5000');
    const replitDomain = process.env.REPLIT_DEV_DOMAIN;

    const origin = replitDomain
        ? `https://${replitDomain}`
        : `http://localhost:${port}`;

    return {
        plugins: [
            laravel({
                input: ['resources/js/app.js'],
                refresh: ['resources/**'],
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
        server: {
            host: '0.0.0.0',
            port,
            allowedHosts: true,
            cors: true,
            origin,
            hmr: replitDomain ? {
                protocol: 'wss',
                host: replitDomain,
                clientPort: 443,
            } : true,
            watch: {
                ignored: [
                    '**/vendor/**',
                    '**/node_modules/**',
                    '**/storage/**',
                    '**/public/**',
                    '**/.git/**',
                ],
            },
            proxy: {
                '/api': { target: 'http://127.0.0.1:8000', changeOrigin: true, secure: false },
                '/sanctum': { target: 'http://127.0.0.1:8000', changeOrigin: true, secure: false },
                '/storage': { target: 'http://127.0.0.1:8000', changeOrigin: true, secure: false },
                '^/(?!@vite|@fs|resources|node_modules|styles).*': {
                    target: 'http://127.0.0.1:8000',
                    changeOrigin: true,
                    secure: false,
                },
            },
        },
        base: mode === 'production' ? '/build/' : '/',
        build: {
            outDir: 'public/build',
            assetsDir: 'assets',
            rollupOptions: {
                output: {
                    manualChunks: {
                        vendor: ['vue', 'vue-router'],
                    },
                    entryFileNames: 'assets/[name].[hash].js',
                    chunkFileNames: 'assets/[name].[hash].js',
                    assetFileNames: 'assets/[name].[hash].[ext]',
                },
            },
            chunkSizeWarningLimit: 1000,
        },
    };
});
