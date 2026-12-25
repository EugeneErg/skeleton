import { defineConfig } from 'vite';

export default defineConfig({
  server: {
    // The front and the back are one site for the browser, so there is no need of CORS.
    proxy: { '/sync': process.env['BACK'] ?? 'http://127.0.0.1:8000' },
    fs: { allow: ['..'] },   // sync.schema.json is in the folder above
  },
});
