import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    // Opt-in: the public host name under which a tunnel exposes the dev server.
    const tunnelHost = env.VITE_TUNNEL_HOST;
    const appOrigin = new URL(env.APP_URL || 'http://localhost:8000').origin;

    return {
        server: {
            // A tunnel running on this machine reaches the loopback address too.
            host: '127.0.0.1',
            cors: { origin: appOrigin },
            ...(tunnelHost && {
                allowedHosts: [tunnelHost],
                hmr: { host: tunnelHost, protocol: 'wss', clientPort: 443 },
            }),
        },
        plugins: [
            laravel({
                input: 'resources/js/app.js',
                ssr: 'resources/js/ssr.js',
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
    };
});
