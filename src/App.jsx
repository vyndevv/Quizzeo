import { useEffect, useState } from 'react';
import StarBorder from './components/StarBorder/StarBorder';

// Icône de compte dans la navbar.
// Connecté : mène à la page de compte. Sinon : mène à la connexion.
export default function App() {
  const [connecte, setConnecte] = useState(false);

  useEffect(() => {
    fetch('/api/me.php', { credentials: 'same-origin' })
      .then(res => setConnecte(res.ok))
      .catch(() => setConnecte(false));
  }, []);

  return (
    <StarBorder
      as="a"
      href={connecte ? 'compte.html' : 'connexion.html'}
      className="btn-login btn-account"
      aria-label={connecte ? 'Mon compte' : 'Se connecter'}
      title={connecte ? 'Mon compte' : 'Se connecter'}
      color="#f2c230"
      trailColor="#e0a51c"
      duration={5}
      trailLength={0.3}
      thickness={1}
      radius={999}
      glow={0.6}
      hover="lap"
      theme="light"
      backgroundColor="rgba(255, 255, 255, 0.75)"
      textColor="#1c2138"
      borderColor="rgba(235, 180, 35, 0.5)"
    >
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
        <circle cx="12" cy="8" r="3.5" />
        <path d="M5 19.5a7 7 0 0 1 14 0" />
      </svg>
    </StarBorder>
  );
}
