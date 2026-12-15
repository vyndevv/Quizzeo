import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { fileURLToPath } from 'node:url';

export default defineConfig({
  plugins: [react()],
  build: {
    rollupOptions: {
      // Deux pages : l'accueil et la connexion.
      input: {
        index: fileURLToPath(new URL('./index.html', import.meta.url)),
        connexion: fileURLToPath(new URL('./connexion.html', import.meta.url))
      }
    }
  }
});
