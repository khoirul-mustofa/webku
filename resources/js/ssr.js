import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { rmSync } from 'node:fs';
import { createServer as createHttpServer } from 'node:http';
import { renderToString } from 'vue/server-renderer';
import { createSSRApp, h } from 'vue';

const render = (page) =>
    createInertiaApp({
        page,
        render: renderToString,
        resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
        setup({ App, props, plugin }) {
            return createSSRApp({ render: () => h(App, props) }).use(plugin);
        },
    });

const socket = process.env.INERTIA_SSR_SOCKET;

if (socket) {
    serveOnSocket(socket);
} else {
    // Lokal / server sendiri: server bawaan Inertia (dipakai `inertia:start-ssr` dan `inertia:stop-ssr`).
    createServer(render, {
        host: process.env.INERTIA_SSR_HOST ?? '127.0.0.1',
        port: Number(process.env.INERTIA_SSR_PORT ?? 13714),
    });
}

/**
 * Hosting bersama (RTD-050): dengarkan di Unix socket berizin 600 agar akun lain di server
 * yang sama tidak bisa memanggil, mematikan, atau menyamar sebagai server SSR ini.
 * Endpoint sama dengan server bawaan Inertia (`/render`, `/health`), tanpa `/shutdown`.
 */
function serveOnSocket(path) {
    const maxBodyBytes = 5 * 1024 * 1024;

    const send = (res, status, data) => {
        res.writeHead(status, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify(data));
    };

    const server = createHttpServer(async (req, res) => {
        if (req.method === 'GET' && req.url === '/health') {
            return send(res, 200, { status: 'OK', timestamp: Date.now() });
        }

        if (req.method !== 'POST' || req.url !== '/render') {
            return send(res, 404, { error: 'Not found' });
        }

        try {
            const chunks = [];
            let size = 0;
            for await (const chunk of req) {
                size += chunk.length;
                if (size > maxBodyBytes) {
                    return send(res, 413, { error: 'Payload too large' });
                }
                chunks.push(chunk);
            }

            return send(res, 200, await render(JSON.parse(Buffer.concat(chunks).toString('utf8'))));
        } catch (error) {
            console.error(`[${new Date().toISOString()}] SSR render failed:`, error);

            return send(res, 500, { error: error instanceof Error ? error.message : String(error), timestamp: new Date().toISOString() });
        }
    });

    rmSync(path, { force: true });
    // Socket langsung dibuat berizin 600 (tanpa jeda sebelum chmod). Path maks ~107 karakter.
    process.umask(0o177);
    server.listen(path, () => {
        console.log(`[${new Date().toISOString()}] Inertia SSR server listening on ${path}`);
    });

    const stop = () => server.close(() => process.exit(0));
    process.on('SIGTERM', stop);
    process.on('SIGINT', stop);
}
