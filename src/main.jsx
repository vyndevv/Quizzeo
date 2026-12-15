import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import App from './App.jsx';
import Background from './components/Background/Background.jsx';
import './style/style.css';

// Fond du site.
createRoot(document.getElementById('background')).render(
  <StrictMode>
    <Background />
  </StrictMode>
);

// Navbar : bouton lumineux et autres effets.
const navRoot = document.getElementById('root');
if (navRoot) {
  createRoot(navRoot).render(
    <StrictMode>
      <App />
    </StrictMode>
  );
}
