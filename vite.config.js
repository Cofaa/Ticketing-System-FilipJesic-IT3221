import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// U Docker kontejneru Vite mora da sluša na svim interfejsima,
// a pregledač se povezuje preko localhost-a.
const inDocker = process.env.VITE_IN_DOCKER === 'true';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: inDocker
        ? {
              host: '0.0.0.0',
              port: 5173,
              hmr: { host: 'localhost' },
              watch: { usePolling: true },
          }
        : undefined,
});
