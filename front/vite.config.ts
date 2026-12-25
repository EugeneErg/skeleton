import { defineConfig } from 'vite';

const back = process.env['BACK'] ?? 'http://127.0.0.1:8000';

export default defineConfig({
  server: {
    // The front and the back are one site for the browser, so there is no need of CORS.
    proxy: Object.fromEntries(['/sync', '/sign-in', '/sign-out'].map((path) => [path, back])),
    fs: { allow: ['..'] },   // sync.schema.json is in the folder above
  },
});
