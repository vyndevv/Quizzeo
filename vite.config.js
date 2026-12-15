import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { fileURLToPath } from 'node:url';

export default defineConfig({
  plugins: [react()],
  server: {
    // En développement, les appels /api sont transmis au serveur PHP
    // lancé avec : php -S 127.0.0.1:8000 -t .
    proxy: {
      '/api': 'http://127.0.0.1:8000'
    }
  },
  build: {
    rollupOptions: {
      // Trois pages : l'accueil, la connexion et l'inscription.
      input: {
        index: fileURLToPath(new URL('./index.html', import.meta.url)),
        connexion: fileURLToPath(new URL('./connexion.html', import.meta.url)),
        inscription: fileURLToPath(new URL('./inscription.html', import.meta.url)),
        compte: fileURLToPath(new URL('./compte.html', import.meta.url)),
        createquizz: fileURLToPath(new URL('./createquizz.html', import.meta.url)),
        rejoindre: fileURLToPath(new URL('./rejoindre.html', import.meta.url)),
        resultat: fileURLToPath(new URL('./resultat.html', import.meta.url))
      }
    }
  }
});
