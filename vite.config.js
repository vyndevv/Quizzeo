import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { fileURLToPath } from 'node:url';

export default defineConfig({
  plugins: [react()],
  build: {
    rollupOptions: {
      // Trois pages : l'accueil, la connexion et l'inscription.
      input: {
        index: fileURLToPath(new URL('./index.html', import.meta.url)),
        connexion: fileURLToPath(new URL('./connexion.html', import.meta.url)),
        inscription: fileURLToPath(new URL('./inscription.html', import.meta.url))
      }
    }
  }
});
