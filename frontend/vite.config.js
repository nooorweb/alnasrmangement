import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
export default defineConfig({ plugins: [react()], base: '/admin/', server: { host: '127.0.0.1', port: 3001, strictPort: true, proxy: { '/api': 'http://127.0.0.1:8000', '/media': 'http://127.0.0.1:8000' } }, build: { outDir: '../backend/public/admin', emptyOutDir: true } });
