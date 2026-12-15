import { useEffect, useRef } from 'react';
import './Background.css';

// Fond du site : dégradé profond, halos lumineux qui dérivent lentement,
// grain discret et léger parallaxe au pointeur. Purement décoratif.
export default function Background() {
  const rootRef = useRef(null);

  useEffect(() => {
    const root = rootRef.current;
    if (!root) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (reducedMotion.matches) return;

    let frame = 0;

    function handlePointerMove(event) {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        // Valeurs entre -0.5 et 0.5, utilisées par le CSS pour décaler les halos.
        root.style.setProperty('--pointer-x', (event.clientX / window.innerWidth - 0.5).toFixed(3));
        root.style.setProperty('--pointer-y', (event.clientY / window.innerHeight - 0.5).toFixed(3));
      });
    }

    window.addEventListener('pointermove', handlePointerMove, { passive: true });

    return () => {
      window.removeEventListener('pointermove', handlePointerMove);
      cancelAnimationFrame(frame);
    };
  }, []);

  return (
    <div className="site-background" ref={rootRef} aria-hidden="true">
      <div className="bg-glow bg-glow--warm" />
      <div className="bg-glow bg-glow--indigo" />
      <div className="bg-vignette" />
      <div className="bg-grain" />
    </div>
  );
}
