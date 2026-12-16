import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { fileURLToPath } from 'node:url';

// Réécrit /quiz/5 (ou /quizz/id-5) vers la page de participation.
function quizRoute() {
  const rewrite = (req) => {
    const match = req.url && req.url.match(/^\/(?:quiz|quizz)\/(?:id-)?(\d+)\/?(\?.*)?$/);
    if (match) req.url = '/rejoindre.html?id=' + match[1];
  };
  return {
    name: 'quiz-route',
    configureServer(server) {
      server.middlewares.use((req, _res, next) => {
        rewrite(req);
        next();
      });
    },
    configurePreviewServer(server) {
      server.middlewares.use((req, _res, next) => {
        rewrite(req);
        next();
      });
    }
  };
}

export default defineConfig({
  plugins: [react(), quizRoute()],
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
        resultat: fileURLToPath(new URL('./resultat.html', import.meta.url)),
        admin: fileURLToPath(new URL('./admin.html', import.meta.url)),
        dashboard: fileURLToPath(new URL('./dashboard.html', import.meta.url))
      }
    }
  }
});
