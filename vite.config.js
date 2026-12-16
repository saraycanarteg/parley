import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { fontsource } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                // Fuente de la guía de estilo, servida desde la app (paquete @fontsource, solo latín)
                fontsource('M PLUS Rounded 1c', {
                    alias: 'redondeada',
                    weights: [300, 400, 500, 700],
                    subsets: ['latin', 'latin-ext'],
                    preload: [{ weight: 400 }, { weight: 700 }],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    // Vite corre dentro de Docker: escucha en todas las interfaces y el navegador
    // se conecta por localhost. El sondeo hace falta con volúmenes de Windows.
    server: {
        host: '0.0.0.0',
        port: 5173,
        hmr: { host: 'localhost' },
        watch: {
            usePolling: true,
            // vendor y storage no los sirve Vite: sondearlos solo gasta CPU sobre el volumen de Windows
            ignored: ['**/vendor/**', '**/storage/**'],
        },
    },
});
