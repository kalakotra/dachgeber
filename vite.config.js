import { defineConfig } from 'vite';
import { resolve } from 'node:path';

export default defineConfig({
  base: './',
  publicDir: false,
  build: {
    outDir: 'app/client/dist',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: {
        app: resolve(__dirname, 'app/client/src/js/app.js'),
        'app-styles': resolve(__dirname, 'app/client/src/scss/app.scss'),
        editor: resolve(__dirname, 'app/client/src/scss/editor.scss'),
      },
    },
  },
  css: {
    preprocessorOptions: {
      scss: { quietDeps: true },
    },
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    origin: process.env.DDEV_PRIMARY_URL ? `${process.env.DDEV_PRIMARY_URL.replace(/:\d+$/, '')}:5173` : undefined,
    cors: true,
  },
});
