import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const basePath = env.VITE_BASE_PATH || '/';
  const outDir = env.VITE_OUT_DIR || 'dist';

  return {
    plugins: [react()],
    base: basePath,
    server: {
      host: '127.0.0.1',
      port: 3001,
      strictPort: true,
      proxy: { '/api': 'http://127.0.0.1:8000', '/media': 'http://127.0.0.1:8000' },
    },
    build: {
      outDir,
      emptyOutDir: true,
    },
  };
});
