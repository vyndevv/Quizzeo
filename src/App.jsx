import StarBorder from './components/StarBorder/StarBorder';

// Ce fichier ne contient que les effets / composants React.
// La mise en page (header, nav, hero) est écrite en HTML dans index.html.
export default function App() {
  return (
    <StarBorder
      as="a"
      href="connexion.html"
      className="btn-login"
      color="#ffcf8a"
      trailColor="#e8a046"
      duration={5}
      trailLength={0.3}
      thickness={1}
      radius={999}
      glow={0.8}
      hover="lap"
      theme="dark"
      backgroundColor="rgba(232, 160, 70, 0.10)"
      textColor="#FAF9F6"
      borderColor="rgba(232, 160, 70, 0.45)"
    >
      Se connecter
    </StarBorder>
  );
}
