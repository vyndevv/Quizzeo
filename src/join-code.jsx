import { StrictMode, useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import CodeSlots from './components/CodeSlots/CodeSlots.jsx';

// Couleurs reprises de celles du site (variables --accent-color, --text-color, rouge d'erreur).
const COLORS = {
  accentColor: '#ebb423',
  inkColor: '#1c2138',
  slotColor: '#ffffff',
  digitColor: '#1c2138',
  dangerColor: '#c8233b'
};

function JoinCode() {
  const [code, setCode] = useState('');
  const [status, setStatus] = useState('idle');
  const [slotSize, setSlotSize] = useState(() => (window.innerWidth < 460 ? 42 : 50));

  // Expose des fonctions simples pour le script de la page rejoindre.html.
  useEffect(() => {
    window.quizCode = {
      setValue: value => {
        setStatus('idle');
        setCode(String(value ?? '').replace(/\D/g, '').slice(0, 6));
      },
      setStatus: next => setStatus(next)
    };
    if (window.__pendingJoinCode) {
      window.quizCode.setValue(window.__pendingJoinCode);
      window.__pendingJoinCode = null;
    }
    const onResize = () => setSlotSize(window.innerWidth < 460 ? 42 : 50);
    window.addEventListener('resize', onResize);
    return () => window.removeEventListener('resize', onResize);
  }, []);

  // Si le script de la page attend des changements de code.
  function handleChange(next) {
    setCode(next);
    if (status === 'error') setStatus('idle');
    if (typeof window.quizCodeChange === 'function') window.quizCodeChange(next);
  }

  return (
    <CodeSlots
      length={6}
      value={code}
      status={status}
      onChange={handleChange}
      ariaLabel="Code à 6 chiffres du quiz"
      autoFocus
      slotSize={slotSize}
      gap={8}
      radius={14}
      {...COLORS}
    />
  );
}

createRoot(document.getElementById('join-code-root')).render(
  <StrictMode>
    <JoinCode />
  </StrictMode>
);
