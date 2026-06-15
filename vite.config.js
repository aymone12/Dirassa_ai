import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.jsx',
            refresh: true,
        }),
        react(),
    ],
    build: {
        // The app intentionally ships heavier 3D/chart libraries; this keeps
        // production builds clean while preserving the current loading behavior.
        chunkSizeWarningLimit: 700,
    },
});
